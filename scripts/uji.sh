#!/bin/bash
# Satu perintah menyalakan semua, dengan DATABASE ASLI `rcis` (MySQL XAMPP):
# dashboard (port 8080) + bot Telegram + mesin CCTV.
#
#   bash scripts/uji.sh                 kamera (RTSP dari .env)
#   bash scripts/uji.sh video FILE.mp4  video, diputar berulang
#   bash scripts/uji.sh demo            3 CCTV dari video contoh: 1 ruang makan, 2 dapur, 3 parkiran
#
# Hentikan dengan Ctrl+C: dashboard dan bot ikut mati. Data tetap di MySQL `rcis` (backup otomatis tiap jam).
# Meja dikenali otomatis (zona meja gambar tangan di configs/zones.yaml tidak dipakai).
set -euo pipefail
cd "$(dirname "$0")/.."
export PATH="/opt/homebrew/bin:/usr/local/bin:$PATH"
X=/Applications/XAMPP/xamppfiles
R="$PWD/data/run"
# .env yang menentukan; nilai lama yang ter-export di Terminal (env asli menang) membuat mesin salah database.
unset RCIS_MYSQL_HOST RCIS_MYSQL_PORT RCIS_MYSQL_USER RCIS_MYSQL_PASSWORD RCIS_MYSQL_DATABASE RCIS_RTSP_URL
mkdir -p "$R"
bash scripts/bersihkan.sh | grep -E "Mematikan|Dipaksa" || true  # sisa uji sebelumnya (terminal ditutup paksa)

cleanup() {
  echo; echo "Mematikan dashboard dan bot Telegram..."
  [ -n "${WEB_PID:-}" ] && kill "$WEB_PID" 2>/dev/null || true
  pkill -f "php -S 0.0.0.0:8080" 2>/dev/null || true  # --no-reload workers outlive artisan serve
  [ -n "${BOT_PID:-}" ] && kill "$BOT_PID" 2>/dev/null || true
  for p in ${DEMO_PIDS:-}; do kill "$p" 2>/dev/null || true; done  # CCTV 2/3 of demo (background jobs ignore Ctrl+C)
}
trap cleanup EXIT

# 1) MySQL XAMPP harus sudah jalan (ping tetap berhasil tanpa password)
if ! "$X/bin/mysqladmin" --no-defaults -h127.0.0.1 -P3306 ping >/dev/null 2>&1; then
  echo "MySQL XAMPP belum jalan. Buka XAMPP lalu Start MySQL, atau jalankan:"
  echo "  sudo $X/xampp startmysql"
  echo "lalu ulangi perintah ini."
  exit 1
fi
(cd dashboard && php artisan migrate --force >/dev/null)  # skema terbaru (hanya menambah kolom/tabel)

# 2) Zona dari configs/zones.yaml (dapur = jenis staff, pintu, dll.) TANPA meja gambar tangan: meja dikenali otomatis.
.venv/bin/python - "$R/zones.yaml" <<'PY'
import sys, pathlib, yaml
src = pathlib.Path("configs/zones.yaml")
data = yaml.safe_load(src.read_text()) if src.exists() else {}
data = data or {}
data.setdefault("coordinate_format", "normalized")
data["zones"] = [z for z in data.get("zones") or [] if z.get("kind") != "table"]
pathlib.Path(sys.argv[1]).write_text(yaml.safe_dump(data, allow_unicode=True, sort_keys=False))
print("Zona dipakai:", ", ".join(f'{z["name"]} ({z["kind"]})' for z in data["zones"]) or "-", "| meja: otomatis")
PY

# 3) Sumber video
DEMO=(data/videos/uji_05_anuj_sample.mp4 data/videos/uji_13_dapur_restoran.mp4 data/videos/uji_15_parkir_motor.mp4)
if [ "${1:-}" = "demo" ]; then
  for v in "${DEMO[@]}"; do [ -f "$v" ] || { echo "Video demo tidak ada: $v (lihat rancangan_ide/DATA_TRAINING.md bagian 3)"; exit 1; }; done
  export RCIS_CAMERAS=3  # dashboard shows 3 tabs
  # Settings only for CCTVs not set yet in the web (INSERT IGNORE): the owner's own choice always wins.
  .venv/bin/python - <<'PY'
import json, sys; sys.path.insert(0, "src")
from rcis.config.settings import load_dotenv; load_dotenv()
from rcis.storage import Storage
s = Storage.from_env(); cur = s.conn.cursor()
for cam, loc, feats in ((1, "ruang_makan", ["R1", "R2", "R4", "R6", "R7", "R11", "R14", "R28"]), (2, "dapur", ["D1", "D2", "D3", "D4"]), (3, "parkiran", ["P1", "P2", "P3", "P8"])):
    cur.execute("INSERT IGNORE INTO cameras (id, location, features, updated_at) VALUES (%s, %s, %s, NOW())", (cam, loc, json.dumps(feats)))
s.conn.commit(); s.close()
print("Demo: CCTV 1 ruang makan, 2 dapur, 3 parkiran (pengaturan yang sudah ada di web tidak diubah)")
PY
  SRC=(--video "${DEMO[0]}" --loop --realtime)
elif [ "${1:-}" = "video" ]; then
  [ -f "${2:-}" ] || { echo "File video tidak ada: ${2:-}"; exit 1; }
  SRC=(--video "$2" --loop --realtime)  # diputar seperti kamera sungguhan
else
  HOSTPORT=$(.venv/bin/python -c "
import sys; sys.path.insert(0, 'src')
from rcis.config.settings import load_dotenv; load_dotenv()
import os, urllib.parse as u; p = u.urlparse(os.environ.get('RCIS_RTSP_URL', ''))
print(f'{p.hostname}:{p.port or 554}')")
  if ! nc -z -w3 "${HOSTPORT%:*}" "${HOSTPORT#*:}" 2>/dev/null; then
    echo "Kamera $HOSTPORT tidak terjangkau. Cek Wi-Fi Mac sama dengan kamera, lalu IP kamera di app BARDI"
    echo "(ganti hanya bagian IP di RCIS_RTSP_URL pada .env)."
    exit 1
  fi
  SRC=(--rtsp)
fi

# 4) Dashboard + bot Telegram (latar belakang), mesin (depan)
(cd dashboard && exec env PHP_CLI_SERVER_WORKERS=4 php artisan serve --no-reload --host=0.0.0.0 --port=8080 >"$R/dashboard.log" 2>&1) &
WEB_PID=$!
env_val() { grep -E "^$1=" "$PWD/.env" | tail -1 | cut -d= -f2- | sed 's/^"//;s/"$//'; }  # .env utama; token tidak dicetak
TG_TOKEN=$(env_val TELEGRAM_TOKEN); TG_CHAT=$(env_val TELEGRAM_CHAT_ID)
(cd dashboard && exec env TELEGRAM_TOKEN="$TG_TOKEN" TELEGRAM_CHAT_ID="$TG_CHAT" php artisan rcis:bot >"$R/bot.log" 2>&1) &
BOT_PID=$!
if [ "${1:-}" = "demo" ]; then  # CCTV 2 and 3 in the background, CCTV 1 in front; --stride 3 = lighter for the fanless Mac
  printf 'coordinate_format: normalized\nzones: []\n' >"$R/zones_kosong.yaml"  # no restaurant doors/zones there
  DEMO_ZONES=("" "$R/zones_kosong.yaml" configs/demo_parkiran.yaml)  # kitchen: whole image; parking: slots + gate of uji_15
  for n in 2 3; do
    PYTHONPATH=src .venv/bin/python -m rcis.cli --camera "$n" --video "${DEMO[$((n - 1))]}" --loop --realtime --stride 3 --web \
      --zones "${DEMO_ZONES[$((n - 1))]}" >"$R/cctv$n.log" 2>&1 &
    DEMO_PIDS="${DEMO_PIDS:-} $!"
  done
  echo " Log CCTV 2/3 : data/run/cctv2.log, data/run/cctv3.log"
fi
IP=$(ipconfig getifaddr en0 2>/dev/null || echo "IP-Mac")
echo "============================================================"
echo " Dashboard : http://localhost:8080   (HP: http://$IP:8080)"
echo " Login     : cat data/run/login.txt"
echo " Telegram  : kirim /bantuan ke bot (log: data/run/bot.log)"
echo " Berhenti  : Ctrl+C"
echo "============================================================"
PYTHONPATH=src .venv/bin/python -m rcis.cli "${SRC[@]}" --web --zones "$R/zones.yaml"
