"""Demo 4 CCTV from video, for Windows, macOS and Linux: same result as `bash scripts/uji.sh demo` on Risky's Mac.

    python scripts/demo.py            (Windows: .venv\\Scripts\\python scripts\\demo.py)
    python scripts/demo.py --loop     videos repeat (the same people are counted again each round)

Needs: MySQL running (XAMPP), `.env` + `dashboard/.env` filled, models + videos from scripts/ambil_data.py.
Uses database `rcis_demo` (emptied on every start, login accounts copied from `rcis`); the real `rcis` is never touched.
Dashboard http://localhost:8080, logs in data/run/. Ctrl+C stops everything.
Unlike uji.sh it does not pause the CCTVs that are not on screen (Mac-only heat saving): all 3 run.
"""

import json
import os
import subprocess
import sys
import time
from pathlib import Path

import yaml

ROOT = Path(__file__).resolve().parents[1]
RUN = ROOT / "data" / "run"
# Same videos and zones as scripts/uji.sh demo (rancangan_ide/MULAI_DI_LAPTOP_BARU.md, Drive folder 'deteksi')
# 4 CCTVs (user 2026-12-03, clips changed 17 Des): 1 dining Baba Bistro A5 20 Jul 19:47-20:44 (food arrives 20:13/20:15,
# Fajar's log; whole clip, a cut mid-meal counts plates already on the table as new), 2 dining Social Monkey ch03
# "Hubud Kantin" 7 Nov 11:20-12:14 (guests seated, food from ~11:38; cut from ch03_20261107031023, DVR +7 h), 3 kitchen,
# 4 parking. Both dining days were not in the training labels. scripts/uji.sh reads these too.
VIDEOS = [ROOT / "data/videos/bababistro/demo_20jul_a5", ROOT / "data/videos/socialmonkey_ch03_demo",
          ROOT / "data/videos/dapur_demo", ROOT / "data/videos/parkir_demo"]
OPTIONAL = {2}  # demo still starts without the Social Monkey clips
# CCTV 3 + 4 = clips made by scripts/buat_klip_demo.py (simulated hours): kitchen quiet/busy hours (D11), parking 07/12/18 + 22:30 night (P9, P7)
ZONES = [None, None, None, ROOT / "configs/demo_parkiran_mobil.yaml"]  # None = per caller (CCTV 2 ch03: no door drawn)
DINING = ["R1", "R2", "R4", "R6", "R7", "R11", "R14", "R18", "R19", "R28"]
# CCTV 2 = ch03 terrace tables: no R19, waiters are rarely in view there
CAMERAS = ((1, "ruang_makan", DINING), (2, "ruang_makan", [c for c in DINING if c != "R19"]),
           (3, "dapur", ["D1", "D2", "D11", "D12", "D13"]), (4, "parkiran", ["P1", "P2", "P3", "P7", "P8", "P9"]))


def apply_layout(cur, ph: str = "%s") -> None:
    """Demo CCTVs 1-4 get their demo location. Ticks chosen in the web stay while the location is the same;
    a CCTV whose location changed (old 3-CCTV demo: 2 = kitchen) gets the demo ticks of its new location."""
    for cam, loc, feats in CAMERAS:
        cur.execute(f"SELECT location FROM cameras WHERE id = {ph}", (cam,))
        row = cur.fetchone()
        if row is None:
            cur.execute(f"INSERT INTO cameras (id, location, features, updated_at) VALUES ({ph}, {ph}, {ph}, CURRENT_TIMESTAMP)",
                        (cam, loc, json.dumps(feats)))
        elif row[0] != loc:
            cur.execute(f"UPDATE cameras SET location = {ph}, features = {ph} WHERE id = {ph}", (loc, json.dumps(feats), cam))


def zones_without_tables(src: Path, dst: Path) -> Path:
    """Dining zones minus hand-drawn tables: the demo finds tables with the model (like uji.sh)."""
    data = (yaml.safe_load(src.read_text()) if src.exists() else None) or {}
    data.setdefault("coordinate_format", "normalized")
    data["zones"] = [z for z in data.get("zones") or [] if z.get("kind") != "table"]
    dst.write_text(yaml.safe_dump(data, allow_unicode=True, sort_keys=False))
    return dst


def engine_commands(python: str, dining_zones: Path, empty_zones: Path, loop: bool) -> list:
    """CCTV 1+2 dining rooms, 3 kitchen (whole image), 4 parking (gate); --stride 3 = lighter for 2-4."""
    zones = [z or (dining_zones if n == 1 else empty_zones) for n, z in enumerate(ZONES, start=1)]
    cmds = []
    for n, video in enumerate(VIDEOS, start=1):
        if n in OPTIONAL and not video.exists():
            continue
        cmd = [python, "-m", "rcis.cli", "--camera", str(n), "--video", str(video), "--realtime", "--web",
               "--zones", str(zones[n - 1])]
        if n == 1:  # Baba Bistro uniform strengthens the staff model (replay 12 Des: M2 0.872 -> 0.881)
            cmd += ["--staff-marker", "seragam_gelap", "--staff-marker-weight", "2.77"]
        if n == 2 and ((ROOT / "models/staff_socialmonkey.mlpackage").exists() or (ROOT / "models/staff_socialmonkey.pt").exists()):
            cmd += ["--staff-model", "models/staff_socialmonkey.mlpackage", "--staff-imgsz", "224", "--staff-vote-on", "0.55"]
        cmds.append(cmd + (["--stride", "3"] if n > 1 else []) + (["--loop"] if loop else []))
    return cmds


def _prepare_database() -> None:
    sys.path.insert(0, str(ROOT / "src"))
    import pymysql
    from rcis.storage import ANALYTICS_TABLES, mysql_settings
    m = mysql_settings()
    m.pop("database")
    try:
        c = pymysql.connect(**m, charset="utf8mb4")
    except pymysql.err.OperationalError as e:
        sys.exit(f"MySQL belum jalan atau akun di .env salah ({e.args[0]}). Buka XAMPP, Start MySQL, lalu ulangi.")
    cur = c.cursor()
    cur.execute("CREATE DATABASE IF NOT EXISTS rcis_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")
    subprocess.run(["php", "artisan", "migrate", "--force"], cwd=ROOT / "dashboard", check=True, stdout=subprocess.DEVNULL)
    cur.execute("USE rcis_demo")  # never empty the real database
    if os.environ.get("RCIS_DEMO_KEEP") != "1":
        for t in ANALYTICS_TABLES:
            cur.execute(f"DELETE FROM {t}")
    cur.execute("INSERT IGNORE INTO users SELECT * FROM rcis.users")  # same login as your own dashboard
    apply_layout(cur)
    c.commit()
    c.close()
    print("Database rcis_demo siap (data asli di rcis tidak disentuh)")


def main() -> int:
    os.chdir(ROOT)
    loop = "--loop" in sys.argv
    missing = [str(v.relative_to(ROOT)) for n, v in enumerate(VIDEOS, 1) if not v.exists() and n not in OPTIONAL]
    if missing:
        print("Video demo belum ada:", ", ".join(missing),
              "\nJalankan dulu: python scripts/ambil_data.py, lalu python scripts/buat_klip_demo.py")
        return 1
    # demo database for everything started from here; real env vars win over .env in both Python and Laravel
    os.environ.update(RCIS_MYSQL_DATABASE="rcis_demo", DB_DATABASE="rcis_demo", RCIS_DEMO="1", RCIS_CAMERAS="4",
                      PYTHONPATH=str(ROOT / "src"))
    sys.path.insert(0, str(ROOT / "src"))
    from rcis.config.settings import load_dotenv
    load_dotenv()  # TELEGRAM_* etc. from the main .env, passed on to the bot
    RUN.mkdir(parents=True, exist_ok=True)
    _prepare_database()

    dining = zones_without_tables(ROOT / "configs/demo_ruang_makan_a5.yaml", RUN / "zones.yaml")
    empty = RUN / "zones_kosong.yaml"
    empty.write_text("coordinate_format: normalized\nzones: []\n")
    procs = []

    def start(cmd, log, cwd=ROOT):
        procs.append(subprocess.Popen(cmd, cwd=cwd, stdout=open(RUN / log, "w"), stderr=subprocess.STDOUT))
        return procs[-1]

    start(["php", "artisan", "serve", "--no-reload", "--host=0.0.0.0", "--port=8080"], "dashboard.log", ROOT / "dashboard")
    start(["php", "artisan", "rcis:bot"], "bot.log", ROOT / "dashboard")
    if not VIDEOS[1].exists():
        print(f"CCTV 2 (Social Monkey) dilewati: folder {VIDEOS[1].relative_to(ROOT)} belum ada (unduh klip ch14 dari Drive tim)")
    engines = [start(cmd, f"cctv{cmd[cmd.index('--camera') + 1]}.log") for cmd in engine_commands(sys.executable, dining, empty, loop)]
    print("=" * 60)
    print(" Dashboard : http://localhost:8080 (login = akun admin di dashboard/.env)")
    print(" Log       : data/run/ (dashboard.log, bot.log, cctv1.log … cctv4.log)")
    print(" Berhenti  : Ctrl+C")
    print("=" * 60)
    try:
        engines[0].wait()
        print("Video CCTV 1 selesai. Dashboard tetap jalan untuk melihat Laporan. Ctrl+C untuk berhenti.")
        while True:
            time.sleep(1)
    except KeyboardInterrupt:
        print("\nMematikan dashboard, bot, dan mesin...")
    finally:
        for p in procs:
            p.terminate()
        for p in procs:
            try:
                p.wait(timeout=10)
            except subprocess.TimeoutExpired:
                p.kill()
    return 0


if __name__ == "__main__":
    sys.exit(main())
