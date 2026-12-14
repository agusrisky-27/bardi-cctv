"""
MySQL storage for anonymous, aggregated analytics (database `rcis`, shared with the Laravel dashboard).

The tables are created by dashboard/database/rcis.sql (phpMyAdmin import) or `php artisan migrate`.
Privacy: only temporary track IDs, timestamps, zone names, durations and the voted gender label are
stored. No images, crops, embeddings or identities.
"""

from __future__ import annotations

from collections import deque
from datetime import datetime
import json
import logging
import os
from pathlib import Path
import shutil
import subprocess
import time
from typing import Any, Callable, Optional

logger = logging.getLogger("rcis.storage")

ANALYTICS_TABLES = ("visits", "zone_events", "table_sessions", "alerts", "line_crossings", "live_status",
                    "kitchen_staff", "vehicle_crossings", "cleaning_events", "passersby")
# kitchen / parking CCTV: own counters and alerts only, never restaurant visits, zones or tables
LIVE_ONLY_WRITES = ("REPLACE INTO live_status", "INSERT INTO alerts", "INSERT INTO kitchen_staff",
                    "INSERT INTO vehicle_crossings", "INSERT INTO passersby",
                    "DELETE FROM")  # retention: CCTV 1 runs it for every CCTV, also when CCTV 1 is dapur / parkiran
SPILL_DIR = Path(__file__).resolve().parents[2] / "data" / "run"  # gitignored
RETRY_SECONDS = 30  # after MySQL drops out, so a dead server does not stall every frame with connect timeouts
PENDING_MAX = 50_000  # rows kept in memory while MySQL is down (~hours of restaurant traffic)
# can't connect / server gone / connection lost: retry later. Any other error = MySQL rejects that row.
CONNECTION_ERRNOS = {2003, 2006, 2013, 2055}
DEMO_DATABASE = "rcis_demo"  # scripts/uji.sh demo|video, emptied on every start
XAMPP_MYSQLDUMP = "/Applications/XAMPP/xamppfiles/bin/mysqldump"
# table -> time column used for the retention limit (README.md, Prinsip privasi)
EVENT_TABLES = {"zone_events": "enter_at", "line_crossings": "crossed_at", "alerts": "created_at",
                "table_sessions": "seated_at", "kitchen_staff": "minute_at", "vehicle_crossings": "crossed_at",
                "cleaning_events": "started_at", "passersby": "passed_at"}
VISIT_TABLES = {"visits": "entered_at"}


def _dt(ts: Optional[float]) -> Optional[str]:
    return None if ts is None else datetime.fromtimestamp(ts).strftime("%Y-%m-%d %H:%M:%S")


def _connection_lost(e: Exception) -> bool:
    code = e.args[0] if e.args and isinstance(e.args[0], int) else None
    return isinstance(e, OSError) or type(e).__name__ == "InterfaceError" or code in CONNECTION_ERRNOS


def mysql_settings() -> dict:
    """Connection settings from .env (RCIS_MYSQL_HOST / _PORT / _USER / _PASSWORD / _DATABASE)."""
    return dict(
        host=os.environ.get("RCIS_MYSQL_HOST") or "127.0.0.1",
        port=int(os.environ.get("RCIS_MYSQL_PORT") or 3306),
        user=os.environ.get("RCIS_MYSQL_USER") or "root",
        password=os.environ.get("RCIS_MYSQL_PASSWORD") or "",
        database=os.environ.get("RCIS_MYSQL_DATABASE") or "rcis",
    )


class Storage:
    """Writes analytics rows. If MySQL drops out mid-run, rows wait in memory and are sent when it is back."""

    def __init__(self, connect: Callable[[], Any], placeholder: str = "%s", settings: Optional[dict] = None) -> None:
        self._connect = connect
        self._placeholder = placeholder  # "%s" for PyMySQL; tests pass "?" with an in-memory stand-in
        self._settings = settings or {}
        self._pending: deque = deque(maxlen=PENDING_MAX)
        self._retry_at = 0.0
        self.camera_id = 1  # live_status row = CCTV number (dashboard tab)
        self.live_only = False  # kitchen / parking CCTV: only live counts, never restaurant visits or tables
        # rows waiting for MySQL are mirrored here, so a power cut while MySQL is down loses nothing (None = memory only)
        self.spill_path: Optional[Path] = None
        self._spill_loaded = False
        self.conn = connect()  # fail fast: the pipeline must not start while MySQL is off

    @classmethod
    def from_env(cls) -> "Storage":
        import pymysql

        settings = mysql_settings()
        try:
            s = cls(lambda: pymysql.connect(**settings, charset="utf8mb4", connect_timeout=3), settings=settings)
        except pymysql.MySQLError as e:
            raise SystemExit(
                f"MySQL tidak bisa dihubungi di {settings['host']}:{settings['port']} ({e}). "
                "Nyalakan MySQL di XAMPP dan cek RCIS_MYSQL_* di .env."
            ) from None
        s.spill_path = SPILL_DIR / f"antrian_{settings['database']}_cctv{{cam}}.jsonl"  # per database: demo rows never reach rcis
        return s

    # ------------------------------------------------------------------ writing
    def _write(self, sql: str, params: tuple) -> Optional[int]:
        """Queue one statement and send everything waiting. Returns the new row id, or None if MySQL is down."""
        if self.live_only and not sql.startswith(LIVE_ONLY_WRITES):
            return None  # staff in the kitchen must not be counted as restaurant guests
        if self._placeholder != "%s":
            sql = sql.replace("%s", self._placeholder)
        self._pending.append((sql, params))
        if self._spill() is not None and time.time() < self._retry_at:  # MySQL down: this row goes to disk too
            with self._spill().open("a") as f:
                f.write(json.dumps([sql, list(params)]) + "\n")
        return self._flush()

    def _spill(self) -> Optional[Path]:
        """This CCTV's spill file (camera_id is set after __init__). On first use, rows a dead run left are queued first."""
        if self.spill_path is None:
            return None
        path = Path(str(self.spill_path).replace("{cam}", str(self.camera_id)))
        if not self._spill_loaded:
            self._spill_loaded = True
            if path.exists():
                old = [tuple(json.loads(line)) for line in path.read_text().splitlines() if line.strip()]
                self._pending.extendleft(reversed(old))
                logger.info("%d baris tertunda dari run sebelumnya dibaca dari %s.", len(old), path)
        return path

    def _flush(self) -> Optional[int]:
        if not self._pending or time.time() < self._retry_at:
            return None
        last_id = None
        try:
            if self.conn is None:
                self.conn = self._connect()
                logger.info("MySQL tersambung lagi, mengirim %d baris yang tertunda.", len(self._pending))
            cur = self.conn.cursor()
            while self._pending:
                try:
                    cur.execute(*self._pending[0])
                    self.conn.commit()
                except Exception as e:
                    if _connection_lost(e):
                        raise
                    # e.g. unknown column after an update without `php artisan migrate`: retrying never helps
                    sql = self._pending.popleft()[0]
                    logger.error("MySQL menolak baris, dibuang (%s): %s", e, sql[:120])
                    last_id = None
                    continue
                self._pending.popleft()
                last_id = cur.lastrowid
            # shortcut: a crash in the middle of this loop sends the rows already done twice on the next start; rare
            if (path := self._spill()) is not None:
                path.unlink(missing_ok=True)
            return int(last_id) if last_id else None
        except Exception as e:  # MySQL stopped, network, timeout: keep analysing, retry later
            if len(self._pending) == PENDING_MAX:
                logger.error("Antrian MySQL penuh (%d baris): data tertua mulai terbuang.", PENDING_MAX)
            logger.warning("MySQL gagal (%s); %d baris ditahan, coba lagi %d dtk.", e, len(self._pending), RETRY_SECONDS)
            if (path := self._spill()) is not None:  # the whole queue to disk (bounded by PENDING_MAX)
                path.parent.mkdir(parents=True, exist_ok=True)
                path.write_text("".join(json.dumps([q, list(p)]) + "\n" for q, p in self._pending))
            self._disconnect()
            self._retry_at = time.time() + RETRY_SECONDS
            return None

    def _disconnect(self) -> None:
        try:
            if self.conn is not None:
                self.conn.close()
        except Exception:
            pass
        self.conn = None

    def add_visit(
        self,
        track_id: int,
        entered_at: float,
        exited_at: float,
        entry_side: Optional[str],
        gender_est: Optional[str] = None,
        gender_conf: Optional[float] = None,
        role: str = "customer",
        age_est: Optional[str] = None,
        age_conf: Optional[float] = None,
    ) -> Optional[int]:
        return self._write(
            "INSERT INTO visits (camera_id, track_id, entered_at, exited_at, entry_side, gender_est, gender_conf, total_seconds, role,"
            " age_est, age_conf) VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s)",
            (self.camera_id, track_id, _dt(entered_at), _dt(exited_at), entry_side, gender_est, gender_conf,
             round(exited_at - entered_at, 2), role, age_est, age_conf),
        )

    def add_kitchen_staff(self, minute_at: float, people_avg: float, people_max: int) -> Optional[int]:
        """People in the kitchen during one minute (D1 per hour, D2 minutes empty)."""
        return self._write("INSERT INTO kitchen_staff (camera_id, minute_at, people_avg, people_max) VALUES (%s, %s, %s, %s)",
                           (self.camera_id, _dt(minute_at), round(people_avg, 2), people_max))

    def add_vehicle_crossing(self, vehicle: str, direction: str, gate: str, crossed_at: float) -> Optional[int]:
        """One vehicle over a parking gate line (P1)."""
        return self._write("INSERT INTO vehicle_crossings (camera_id, vehicle, direction, gate, crossed_at) VALUES (%s, %s, %s, %s, %s)",
                           (self.camera_id, vehicle, direction, gate, _dt(crossed_at)))

    def add_passerby(self, kind: str, passed_at: float, glanced: bool, slowed: bool, glance_known: bool) -> Optional[int]:
        """One passer-by over the street line in front of the restaurant (P10)."""
        return self._write("INSERT INTO passersby (camera_id, kind, passed_at, glanced, slowed, glance_known)"
                           " VALUES (%s, %s, %s, %s, %s, %s)",
                           (self.camera_id, kind, _dt(passed_at), int(glanced), int(slowed), int(glance_known)))

    def add_zone_event(self, track_id: int, zone_name: str, enter_at: float, exit_at: float, is_sitting: bool) -> Optional[int]:
        return self._write(
            "INSERT INTO zone_events (camera_id, track_id, zone_name, enter_at, exit_at, seconds, is_sitting)"
            " VALUES (%s, %s, %s, %s, %s, %s, %s)",
            (self.camera_id, track_id, zone_name, _dt(enter_at), _dt(exit_at), round(exit_at - enter_at, 2), int(is_sitting)),
        )

    def add_line_crossing(self, track_id: int, direction: str, entry_side: Optional[str], crossed_at: float,
                          door: Optional[str] = None) -> Optional[int]:
        return self._write(
            "INSERT INTO line_crossings (camera_id, track_id, direction, entry_side, crossed_at, door) VALUES (%s, %s, %s, %s, %s, %s)",
            (self.camera_id, track_id, direction, entry_side, _dt(crossed_at), door),
        )

    def add_cleaning_event(self, schedule: str, table_zone: str, started_at: float, ended_at: float,
                           snapshot: Optional[str]) -> Optional[int]:
        """R15: one table seen wiped inside a cleaning window (src/rcis/cleaning.py)."""
        return self._write(
            "INSERT INTO cleaning_events (camera_id, schedule, table_zone, started_at, ended_at, snapshot_path)"
            " VALUES (%s, %s, %s, %s, %s, %s)", (self.camera_id, schedule, table_zone, _dt(started_at), _dt(ended_at), snapshot))

    def mark_crossings_staff(self, crossings: list) -> None:
        """Door crossings [(tracker id, time)] of someone who turned out to be staff: not counted as guests."""
        for tid, at in crossings:
            self._write("UPDATE line_crossings SET role = 'staff' WHERE camera_id = %s AND track_id = %s AND crossed_at = %s",
                        (self.camera_id, tid, _dt(at)))

    def add_alert(self, alert_type: str, zone_name: Optional[str], created_at: float, snapshot: Optional[str]) -> Optional[int]:
        return self._write(
            "INSERT INTO alerts (camera_id, type, zone_name, created_at, snapshot_path_blurred) VALUES (%s, %s, %s, %s, %s)",
            (self.camera_id, alert_type, zone_name, _dt(created_at), snapshot),
        )

    def open_table_session(self, table_zone: str, seated_at: float, area: str) -> Optional[int]:
        return self._write("INSERT INTO table_sessions (camera_id, table_zone, seated_at, area) VALUES (%s, %s, %s, %s)",
                           (self.camera_id, table_zone, _dt(seated_at), area))

    # A session is found by (table, seated_at), not by row id: an INSERT queued while MySQL was down has no id
    # yet, but the queue keeps the order, so these UPDATEs still reach it.
    def close_table_session(self, table_zone: str, seated_at: float, left_at: float, party_size: int) -> None:
        self._write("UPDATE table_sessions SET left_at = %s, party_size = %s WHERE camera_id = %s AND table_zone = %s"
                    " AND seated_at = %s", (_dt(left_at), party_size, self.camera_id, table_zone, _dt(seated_at)))

    def set_party_size(self, table_zone: str, seated_at: float, party_size: int) -> None:
        """Party size while the table is still taken: 'pelanggan hari ini' counts seated people right away."""
        self._write("UPDATE table_sessions SET party_size = %s WHERE camera_id = %s AND table_zone = %s AND seated_at = %s",
                    (party_size, self.camera_id, table_zone, _dt(seated_at)))

    def set_composition(self, table_zone: str, seated_at: float, composition: str) -> None:
        """Gender / age counts of the guests at the fullest moment (JSON, issue #10). Own statement: a database
        without the column (migration not run yet) loses only this, not the session close."""
        self._write("UPDATE table_sessions SET composition = %s WHERE camera_id = %s AND table_zone = %s AND seated_at = %s",
                    (composition, self.camera_id, table_zone, _dt(seated_at)))

    def set_food_arrived(self, table_zone: str, seated_at: float, arrived_at: float, wait_seconds: float) -> None:
        """Used by the food detector (restaurant stage). Only the first arrival counts."""
        self._write(
            "UPDATE table_sessions SET food_arrived_at = %s, wait_seconds = %s"
            " WHERE camera_id = %s AND table_zone = %s AND seated_at = %s AND food_arrived_at IS NULL",
            (_dt(arrived_at), round(wait_seconds, 2), self.camera_id, table_zone, _dt(seated_at)),
        )

    def set_table_cleaned(self, table_zone: str, seated_at: float, cleaned_at: float, clean_seconds: float) -> None:
        """R14: leftover plates gone after the guests left."""
        self._write("UPDATE table_sessions SET cleaned_at = %s, clean_seconds = %s WHERE camera_id = %s AND table_zone = %s"
                    " AND seated_at = %s", (_dt(cleaned_at), round(clean_seconds, 2), self.camera_id, table_zone, _dt(seated_at)))

    def set_live(self, stats: dict) -> None:
        """Current counters for this CCTV's dashboard tab (row id = camera number). stats["counts"] = kitchen /
        parking numbers (vehicles per type, slots, plates waiting) -> counts_json."""
        self._write(
            "REPLACE INTO live_status (id, people_now, tables_occupied, tables_waiting_food, count_in, count_out, fps,"
            " tables_json, counts_json, updated_at) VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s)",
            (self.camera_id, stats.get("people_now", 0), stats.get("tables_occupied", 0), stats.get("tables_waiting_food", 0),
             stats.get("count_in", 0), stats.get("count_out", 0), stats.get("fps"),
             json.dumps(stats.get("tables", [])),
             json.dumps(stats["counts"]) if "counts" in stats else None, _dt(time.time())),
        )

    def camera_settings(self, camera: int) -> Optional[tuple[str, set[str]]]:
        """(location, ticked feature codes) saved in the dashboard for this CCTV; None = not set up yet."""
        sql = "SELECT location, features FROM cameras WHERE id = %s".replace("%s", self._placeholder)
        try:
            cur = self.conn.cursor()
            cur.execute(sql, (camera,))
            row = cur.fetchone()
        except Exception as e:  # database from before the dashboard had the cameras table
            logger.warning("Pengaturan CCTV tidak terbaca (%s): semua fitur aktif.", e)
            return None
        return (row[0], set(json.loads(row[1] or "[]"))) if row else None

    def cleaning_windows(self, camera: int) -> list[dict]:
        """R15 cleaning windows saved in the dashboard for this CCTV ([] = none)."""
        sql = "SELECT cleaning FROM cameras WHERE id = %s".replace("%s", self._placeholder)
        try:
            cur = self.conn.cursor()
            cur.execute(sql, (camera,))
            row = cur.fetchone()
        except Exception as e:  # database without the cleaning column yet
            logger.warning("Jadwal bersih meja tidak terbaca (%s).", e)
            return []
        return json.loads(row[0] or "[]") if row else []

    # ------------------------------------------------------------------ retention
    def purge_old(self, event_days: int, visit_days: int, now: Optional[float] = None) -> None:
        """Delete rows older than the retention limits. 0 days = keep that group forever."""
        now = time.time() if now is None else now
        for days, tables in ((event_days, EVENT_TABLES), (visit_days, VISIT_TABLES)):
            if days <= 0:
                continue
            cutoff = _dt(now - days * 86400)  # computed here, not with SQL INTERVAL, so tests can run on SQLite
            for table, column in tables.items():
                self._write(f"DELETE FROM {table} WHERE {column} < %s", (cutoff,))

    # ------------------------------------------------------------------ backup
    def backup(self, dest_dir: str | Path, keep_days: int = 14) -> Optional[Path]:
        """mysqldump of the analytics tables (not user accounts): one .sql per day + rcis_latest.sql; old dailies deleted.
        None for the demo database (scripts/uji.sh demo|video): it would overwrite the real restaurant's backup."""
        s = self._settings
        if s.get("database") == DEMO_DATABASE:
            return None
        dump = os.environ.get("RCIS_MYSQLDUMP") or shutil.which("mysqldump") or XAMPP_MYSQLDUMP
        dest = Path(dest_dir).expanduser()
        dest.mkdir(parents=True, exist_ok=True)
        daily = dest / f"rcis_{datetime.now():%Y-%m-%d}.sql"
        tmp = daily.with_suffix(".tmp")  # a failed dump must not overwrite today's earlier good backup
        try:
            with open(tmp, "wb") as out:
                subprocess.run(
                    # cameras: CCTV settings, not in ANALYTICS_TABLES because uji.sh / demo.py empty those
                    [dump, "-h", s["host"], "-P", str(s["port"]), "-u", s["user"], "--single-transaction",
                     "--skip-comments", s["database"], *ANALYTICS_TABLES, "cameras"],
                    stdout=out, stderr=subprocess.PIPE, check=True, timeout=120,
                    env={**os.environ, "MYSQL_PWD": s["password"]},  # not on the command line, so `ps` cannot show it
                )
            tmp.replace(daily)
        finally:
            tmp.unlink(missing_ok=True)
        shutil.copy2(daily, dest / "rcis_latest.sql")
        for old in sorted(dest.glob("rcis_????-??-??.sql"))[:-keep_days]:  # names sort by date
            old.unlink()
        return daily

    def close(self) -> None:
        self._retry_at = 0.0
        self._flush()
        if self._pending:
            logger.error("%d baris belum terkirim ke MySQL%s.", len(self._pending),
                         f", disimpan di {self._spill()} dan dikirim saat mesin menyala lagi" if self.spill_path else
                         " dan hilang saat program berhenti")
        self._disconnect()
