"""Storage, live status, video server auth, backup and retention."""

from __future__ import annotations


import numpy as np
import supervision as sv
from fastapi.testclient import TestClient

from rcis.analytics import RestaurantAnalytics
from rcis.config.settings import AnalyticsConfig
from memdb import memory_storage
from rcis.storage import Storage, _dt
from rcis.web import LiveState, create_app



def _person(tid: int, x: float = 500, y: float = 700) -> sv.Detections:
    return sv.Detections(xyxy=np.array([[x - 60, y - 300, x + 60, y]], dtype=float), confidence=np.array([0.9]),
                         class_id=np.array([0]), tracker_id=np.array([tid]))


def _analytics(tmp_path) -> RestaurantAnalytics:
    cfg = AnalyticsConfig(visit_timeout_seconds=3)
    return RestaurantAnalytics(cfg, (1000, 1000), [], None, memory_storage())


def test_video_server_auth(tmp_path):
    live = LiveState()
    live.set(b"\xff\xd8jpeg", {"people_now": 2})
    (tmp_path / "a.jpg").write_bytes(b"jpg")
    client = TestClient(create_app(live, password="rahasia", alerts_dir=tmp_path))
    assert client.get("/alert-snapshot/a.jpg").status_code == 401
    assert client.get("/alert-snapshot/a.jpg", auth=("x", "salah")).status_code == 401
    assert client.get("/alert-snapshot/a.jpg", auth=("x", "rahasia")).content == b"jpg"
    assert client.get("/alert-snapshot/..%2Frcis.db", auth=("x", "rahasia")).status_code == 404
    assert client.get("/snapshot.jpg").status_code == 401
    assert client.get("/snapshot.jpg", auth=("x", "rahasia")).content == b"\xff\xd8jpeg"


def test_video_server_without_pipeline(tmp_path):
    client = TestClient(create_app(None, alerts_dir=tmp_path))
    assert client.get("/video").status_code == 404
    assert client.get("/snapshot.jpg").status_code == 404
    assert client.get("/alert-snapshot/none.jpg").status_code == 404


def test_backup_runs_mysqldump_and_keeps_14_days(tmp_path, monkeypatch):
    dest = tmp_path / "backup"
    dest.mkdir()
    for day in range(1, 21):  # 20 old daily backups
        (dest / f"rcis_2026-10-{day:02d}.sql").write_text("old")
    calls = []

    def fake_run(cmd, stdout, env, **kw):
        calls.append((cmd, env.get("MYSQL_PWD")))
        stdout.write(b"INSERT INTO visits VALUES (1);")

    monkeypatch.setattr("rcis.storage.subprocess.run", fake_run)
    s = memory_storage()
    s._settings = {"host": "127.0.0.1", "port": 3306, "user": "u", "password": "rahasia", "database": "rcis"}
    daily = s.backup(dest, keep_days=14)
    cmd, pwd = calls[0]
    assert "rahasia" not in cmd and pwd == "rahasia"  # password via env, never visible in `ps`
    assert "users" not in cmd and "visits" in cmd  # analytics only, no account hashes in backups
    assert "cameras" in cmd  # CCTV settings (location, features) come back with a restore
    assert daily.read_bytes().startswith(b"INSERT") and (dest / "rcis_latest.sql").exists()
    dailies = sorted(dest.glob("rcis_????-??-??.sql"))
    assert len(dailies) == 14 and dailies[-1] == daily


def test_rows_wait_in_memory_while_mysql_is_down(tmp_path):
    s = memory_storage()
    real = s.conn

    class Down:
        def cursor(self):
            raise ConnectionError("mysql off")

        def close(self):
            pass

    s.conn = Down()
    assert s.add_visit(1, 0, 60, "kiri") is None  # kept, not lost
    s._connect, s._retry_at = (lambda: real), 0.0
    s.add_visit(2, 0, 60, "kanan")
    assert real.execute("SELECT COUNT(*) FROM visits").fetchone()[0] == 2


def test_rows_waiting_for_mysql_survive_a_power_cut(tmp_path):
    """MySQL down, then the engine dies without close() (power cut): the waiting rows are on disk and sent next start."""
    spill = tmp_path / "antrian.jsonl"
    s = memory_storage()
    real = s.conn
    s.spill_path = spill

    class Down:
        def cursor(self):
            raise ConnectionError("mysql off")

        def close(self):
            pass

    s.conn = Down()
    s.add_visit(1, 0, 60, "kiri")   # fails: whole queue written to disk
    s.add_visit(2, 0, 60, "kanan")  # while waiting to retry: appended to disk
    assert len(spill.read_text().splitlines()) == 2
    del s                           # no close(): power cut

    s2 = Storage(lambda: real, placeholder="?")
    s2.spill_path = spill
    s2.add_visit(3, 0, 60, "kiri")  # first write after the restart sends the saved rows first
    assert [r[0] for r in real.execute("SELECT track_id FROM visits ORDER BY id")] == [1, 2, 3]
    assert not spill.exists()       # sent: the file is gone, nothing is sent twice


def test_no_spill_file_while_mysql_is_up(tmp_path):
    s = memory_storage()
    s.spill_path = tmp_path / "antrian.jsonl"
    s.add_visit(1, 0, 60, "kiri")
    assert not s.spill_path.exists()


def test_rejected_row_is_dropped_and_does_not_block_the_queue():
    s = memory_storage()
    assert s._write("INSERT INTO no_such_table (x) VALUES (%s)", (1,)) is None  # e.g. DB not migrated yet
    assert s.add_visit(1, 0, 60, "kiri") is not None
    assert s.conn.execute("SELECT COUNT(*) FROM visits").fetchone()[0] == 1 and not s._pending


def test_table_session_opened_while_mysql_is_down_is_still_closed():
    s = memory_storage()
    real = s.conn

    class Down:
        def cursor(self):
            raise ConnectionError("mysql off")

        def close(self):
            pass

    s.conn = Down()
    t = 1_800_000_000.0
    s.open_table_session("meja_1", t, "ruangan")  # no row id while MySQL is off
    s.set_food_arrived("meja_1", t, t + 90, 90.0)
    s.close_table_session("meja_1", t, t + 600, 2)
    s._connect, s._retry_at = (lambda: real), 0.0
    s._flush()  # MySQL back: queued rows go out in order
    row = real.execute("SELECT wait_seconds, left_at, party_size FROM table_sessions").fetchone()
    assert row == (90.0, _dt(t + 600), 2)


def test_live_count_ignores_people_who_just_left(tmp_path):
    a = _analytics(tmp_path)  # visit_timeout_seconds=3
    t = 1_700_000_000.0
    for i in range(4):
        a.update(_person(1), t + i * 0.5)
    a.update(sv.Detections.empty(), t + 3.0)  # #1 walked out 1.5 s ago: still kept for the visit log
    a.update(_person(2, x=100), t + 3.5)  # someone else walks in far away: a new track, not a relink
    assert 1 in a.tracks and a.live_summary()["people_now"] == 1


def test_signed_link_from_dashboard_opens_video_server(tmp_path):
    import time as _time

    from rcis.web import sign

    (tmp_path / "a.jpg").write_bytes(b"jpg")
    client = TestClient(create_app(None, password="rahasia", alerts_dir=tmp_path))
    exp = int(_time.time()) + 60
    assert client.get(f"/alert-snapshot/a.jpg?exp={exp}&sig={sign('rahasia', exp)}").status_code == 200
    assert client.get(f"/alert-snapshot/a.jpg?exp={exp}&sig={sign('salah', exp)}").status_code == 401
    old = int(_time.time()) - 1
    assert client.get(f"/alert-snapshot/a.jpg?exp={old}&sig={sign('rahasia', old)}").status_code == 401  # expired


def test_live_jpeg_only_while_someone_watches():
    live = LiveState()
    assert not live.watched()
    live.viewed()
    assert live.watched()


def _fill(storage, age_days: float, now: float) -> None:
    t = now - age_days * 86400
    storage.add_visit(1, t, t + 60, None)
    storage.add_zone_event(1, "sisi_kiri", t, t + 60, False)
    storage.add_line_crossing(1, "in", None, t)
    storage.add_alert("restricted", "gudang", t, None)
    storage.open_table_session("meja_1", t, "ruangan")


def _counts(storage) -> dict:
    tables = ("visits", "zone_events", "line_crossings", "alerts", "table_sessions")
    return {name: storage.conn.execute(f"SELECT COUNT(*) FROM {name}").fetchone()[0] for name in tables}


def test_purge_old_deletes_rows_past_the_retention_limit():
    storage, now = memory_storage(), 1_800_000_000.0
    for age in (400, 40, 1):  # days old
        _fill(storage, age, now)

    storage.purge_old(0, 0, now)  # 0 = keep forever
    assert set(_counts(storage).values()) == {3}

    storage.purge_old(30, 365, now)
    counts = _counts(storage)
    assert counts.pop("visits") == 2  # only the 400-day-old visit is past 365 days
    assert set(counts.values()) == {1}  # events: only the 1-day-old row is within 30 days
    assert storage.conn.execute("SELECT COUNT(*) FROM visits WHERE entered_at < ?",
                                (_dt(now - 365 * 86400),)).fetchone()[0] == 0


def test_table_session_stores_area_and_party_size():
    storage = memory_storage()
    storage.open_table_session("meja_1", 1_800_000_000.0, "depan-kiri")
    storage.close_table_session("meja_1", 1_800_000_000.0, 1_800_001_800.0, 3)
    assert storage.conn.execute("SELECT area, party_size FROM table_sessions").fetchone() == ("depan-kiri", 3)


def test_line_crossing_stores_door_name():
    storage = memory_storage()
    storage.add_line_crossing(1, "in", "kiri", 1_800_000_000.0, "pintu_depan")
    assert storage.conn.execute("SELECT door FROM line_crossings").fetchone()[0] == "pintu_depan"


def test_live_status_has_table_counters():
    storage = memory_storage()
    storage.set_live({"people_now": 4, "tables_occupied": 2, "tables_waiting_food": 1, "fps": 9.5})
    row = storage.conn.execute("SELECT people_now, tables_occupied, tables_waiting_food, fps FROM live_status").fetchone()
    assert row == (4, 2, 1, 9.5)


def test_rows_carry_the_cctv_number_and_sessions_close_only_on_their_own_cctv():
    a = memory_storage()
    b = Storage(lambda: a.conn, placeholder="?")  # second CCTV writing to the same database
    b.camera_id = 2
    t = 1_800_000_000.0
    a.open_table_session("meja_1", t, "ruangan")
    b.open_table_session("meja_1", t, "ruangan")  # same auto name and second on the other CCTV
    b.close_table_session("meja_1", t, t + 600, 3)
    a.add_visit(1, t, t + 60, None)
    b.add_alert("restricted", "gudang", t, None)
    rows = a.conn.execute("SELECT camera_id, party_size FROM table_sessions ORDER BY camera_id").fetchall()
    assert rows == [(1, None), (2, 3)]
    assert a.conn.execute("SELECT camera_id FROM visits").fetchone()[0] == 1
    assert a.conn.execute("SELECT camera_id FROM alerts").fetchone()[0] == 2


def test_demo_database_is_never_backed_up_over_the_real_backup(tmp_path, monkeypatch):
    monkeypatch.setattr("rcis.storage.subprocess.run", lambda *a, **k: (_ for _ in ()).throw(AssertionError("mysqldump ran")))
    s = memory_storage()
    s._settings = {"host": "127.0.0.1", "port": 3306, "user": "u", "password": "", "database": "rcis_demo"}
    assert s.backup(tmp_path) is None and not list(tmp_path.iterdir())


def test_kitchen_or_parking_cctv_1_still_purges_old_rows():
    storage, now = memory_storage(), 1_800_000_000.0
    _fill(storage, 40, now)
    storage.live_only = True  # CCTV 1 set to dapur / parkiran: it alone runs the retention cleanup
    storage.purge_old(30, 365, now)
    assert storage.conn.execute("SELECT COUNT(*) FROM zone_events").fetchone()[0] == 0


def test_failed_backup_keeps_the_earlier_backup_of_today(tmp_path, monkeypatch):
    import subprocess
    from datetime import datetime
    daily = tmp_path / f"rcis_{datetime.now():%Y-%m-%d}.sql"
    daily.write_text("backup 13:00")

    def fail(cmd, stdout, **kw):
        stdout.write(b"half a dump")
        raise subprocess.CalledProcessError(2, cmd)

    monkeypatch.setattr("rcis.storage.subprocess.run", fail)
    s = memory_storage()
    s._settings = {"host": "127.0.0.1", "port": 3306, "user": "u", "password": "", "database": "rcis"}
    try:
        s.backup(tmp_path)
    except subprocess.CalledProcessError:
        pass
    assert daily.read_text() == "backup 13:00" and not list(tmp_path.glob("*.tmp"))
