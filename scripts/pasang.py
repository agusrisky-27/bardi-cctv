"""Pasang RCIS di komputer baru (macOS, Windows, Linux): satu perintah, ditanya seperlunya.

    python scripts/pasang.py

Yang dikerjakan, berurutan (langkah yang sudah beres dilewati, aman dijalankan ulang):
1. cek Python >= 3.10, php, composer;
2. buat .venv + pasang paket Python;
3. isi .env dan dashboard/.env dari contohnya (hanya yang kosong ditanya, rahasia tidak dicetak);
4. composer install + APP_KEY;
5. buat database; database baru = migrate + seed (akun admin). Database lama tidak dimigrasi:
   backup dulu, lalu jalankan migrate sendiri;
6. tawarkan unduh model (scripts/ambil_data.py);
7. cek kamera (alamat dicetak host:port saja).
"""

import getpass
import os
import secrets
import shutil
import subprocess
import sys
from pathlib import Path
from urllib.parse import urlparse

ROOT = Path(__file__).resolve().parents[1]
DASH = ROOT / "dashboard"
WIN = os.name == "nt"
VENV_PY = ROOT / ".venv" / ("Scripts/python.exe" if WIN else "bin/python")
SECRET_KEYS = ("PASSWORD", "TOKEN", "SECRET", "RTSP_URL", "API_KEY")


def read_env_text(text: str) -> dict:
    env = {}
    for line in text.splitlines():
        line = line.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, val = line.split("=", 1)
        key = key.strip().removeprefix("export ").strip()
        val = val.strip()
        if len(val) >= 2 and val[0] == val[-1] and val[0] in "\"'":
            val = val[1:-1]
        env[key] = val
    return env


def _quote(val: str) -> str:
    return f'"{val}"' if any(c in val for c in ' #"\'') else val


def set_env(text: str, updates: dict) -> str:
    """Replace KEY=... lines in place (comments and order kept), append keys that are missing."""
    left = dict(updates)
    out = []
    for line in text.splitlines():
        key = line.split("=", 1)[0].strip().removeprefix("export ").strip() if "=" in line and not line.lstrip().startswith("#") else None
        if key in left:
            line = f"{key}={_quote(left.pop(key))}"
        out.append(line)
    out += [f"{k}={_quote(v)}" for k, v in left.items()]
    return "\n".join(out) + "\n"


def host_port(url: str) -> str:
    if not url:
        return "(KOSONG)"
    u = urlparse(url)
    return f"{u.hostname}:{u.port}" if u.port else str(u.hostname)


def say(msg: str) -> None:
    print(f"\n== {msg}")


def run(cmd: list, cwd: Path = ROOT, check: bool = True) -> int:
    print("   $", " ".join(str(c) for c in cmd))
    return subprocess.run(cmd, cwd=cwd, check=check).returncode


def ask(key: str, hint: str, default: str = "") -> str:
    prompt = f"   {key} ({hint})" + (f" [{default}]" if default else "") + ": "
    secret = any(s in key for s in SECRET_KEYS)
    val = (getpass.getpass(prompt) if secret else input(prompt)).strip()
    return val or default


def fill_env(path: Path, example: Path, wanted: dict, fixed: dict) -> dict:
    """Copy the example if needed, ask only for empty keys in `wanted`, always write `fixed`."""
    if not path.exists():
        shutil.copy(example, path)
        print(f"   dibuat dari {example.name}: {path.relative_to(ROOT)}")
    text = path.read_text(encoding="utf-8")
    env = read_env_text(text)
    updates = {k: v for k, v in fixed.items() if env.get(k) != v}
    for key, (hint, default) in wanted.items():
        if not env.get(key):
            val = ask(key, hint, default)
            if val:
                updates[key] = val
    if updates:
        path.write_text(set_env(text, updates), encoding="utf-8")
    env.update(updates)
    for key in list(wanted) + list(fixed):
        print(f"   {key}: {'(terisi)' if env.get(key) else '(KOSONG)'}")
    return env


def main() -> None:
    say("1. Cek alat")
    if sys.version_info < (3, 10):
        sys.exit("   Python minimal 3.10. Pasang dari python.org lalu ulangi.")
    missing = [t for t in ("php", "composer") if not shutil.which(t)]
    if missing:
        sys.exit(f"   Belum terpasang: {', '.join(missing)}. Lihat rancangan_ide/MULAI_DI_LAPTOP_BARU.md.")
    print("   python, php, composer: ok")

    say("2. Paket Python (.venv)")
    if not VENV_PY.exists():
        run([sys.executable, "-m", "venv", ROOT / ".venv"])
    run([VENV_PY, "-m", "pip", "install", "-q", "-r", ROOT / "requirements.txt"])

    say("3. Pengaturan mesin (.env)")
    env = fill_env(ROOT / ".env", ROOT / ".env.example", {
        "RCIS_MYSQL_PASSWORD": ("password MySQL, XAMPP biasanya kosong: tekan Enter", ""),
        "RCIS_RTSP_URL": ("alamat RTSP kamera, boleh kosong dulu", ""),
        "TELEGRAM_TOKEN": ("token bot Telegram, boleh kosong", ""),
        "TELEGRAM_CHAT_ID": ("ID chat Telegram, boleh kosong", ""),
    }, {})
    if not env.get("RCIS_WEB_PASSWORD"):  # shared secret engine <-> dashboard, nobody types it
        env.update(fill_env(ROOT / ".env", ROOT / ".env.example", {}, {"RCIS_WEB_PASSWORD": secrets.token_urlsafe(24)}))

    say("4. Pengaturan dashboard (dashboard/.env)")
    denv = fill_env(DASH / ".env", DASH / ".env.example", {
        "ADMIN_NAME": ("nama akun admin", "Admin"),
        "ADMIN_EMAIL": ("email login admin", ""),
        "ADMIN_PASSWORD": ("password login admin", ""),
    }, {
        "DB_HOST": env.get("RCIS_MYSQL_HOST", "127.0.0.1"),
        "DB_PORT": env.get("RCIS_MYSQL_PORT", "3306"),
        "DB_DATABASE": env.get("RCIS_MYSQL_DATABASE", "rcis"),
        "DB_USERNAME": env.get("RCIS_MYSQL_USER", "root"),
        "DB_PASSWORD": env.get("RCIS_MYSQL_PASSWORD", ""),
        "RCIS_ENGINE_SECRET": env["RCIS_WEB_PASSWORD"],
    })
    if not (DASH / "vendor").exists():
        run(["composer", "install", "--no-interaction"], cwd=DASH)
    if not denv.get("APP_KEY"):
        run(["php", "artisan", "key:generate", "--force"], cwd=DASH)

    say("5. Database")
    db = denv["DB_DATABASE"]
    code = (
        "import pymysql,sys;c=pymysql.connect(host=sys.argv[1],port=int(sys.argv[2]),user=sys.argv[3],password=sys.argv[4]);"
        "k=c.cursor();k.execute('SHOW DATABASES LIKE %s',(sys.argv[5],));e=k.fetchone();"
        "k.execute('CREATE DATABASE IF NOT EXISTS `'+sys.argv[5]+'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');print('ada' if e else 'baru')"
    )
    # password lewat argv tidak dicetak: run() hanya dipakai untuk perintah tanpa rahasia
    r = subprocess.run([VENV_PY, "-c", code, denv["DB_HOST"], denv["DB_PORT"], denv["DB_USERNAME"], denv["DB_PASSWORD"], db],
                       capture_output=True, text=True)
    if r.returncode:
        sys.exit(f"   MySQL tidak bisa dihubungi di {denv['DB_HOST']}:{denv['DB_PORT']}. Nyalakan MySQL (XAMPP) lalu ulangi.")
    if r.stdout.strip() == "baru":
        run(["php", "artisan", "migrate", "--force", "--seed"], cwd=DASH)
    else:
        print(f"   database '{db}' sudah ada: TIDAK dimigrasi otomatis (data lama dilindungi).")
        run(["php", "artisan", "migrate:status"], cwd=DASH, check=False)
        print("   Ada 'Pending'? Backup dulu, baru: cd dashboard && php artisan migrate")

    say("6. Model")
    if not any((ROOT / "models").glob("person_detector.*")):
        if input("   Model belum ada. Unduh dari Drive tim sekarang? [y/N] ").strip().lower() == "y":
            run([VENV_PY, ROOT / "scripts" / "ambil_data.py"], check=False)
    else:
        print("   model ada")

    say("7. Kamera")
    url = env.get("RCIS_RTSP_URL", "")
    print(f"   RTSP: {host_port(url)}")
    if url:
        ok = subprocess.run([VENV_PY, "-c", "import cv2,sys;c=cv2.VideoCapture(sys.argv[1]);print(c.read()[0])", url],
                            capture_output=True, text=True).stdout.strip() == "True"
        print("   gambar kamera terbaca" if ok else "   kamera TIDAK terbaca: cek IP, password, dan jaringan")

    say("Selesai. Langkah berikutnya")
    print("   1. bash scripts/run_dashboard.sh   (buka http://<IP>:8080, login pakai ADMIN_EMAIL)")
    print("   2. pilih lokasi tiap CCTV di dashboard, lalu: bash scripts/run_engine.sh")


if __name__ == "__main__":
    main()
