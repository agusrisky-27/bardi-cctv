#!/bin/bash
# Satu perintah menyalakan semua: dashboard (port 8080) + bot Telegram + mesin CCTV.
#
#   bash scripts/uji.sh                         kamera (RTSP dari .env), database ASLI `rcis`, semua CCTV aktif
#   bash scripts/uji.sh video FILE.mp4 [--loop] video sekali putar, database `rcis_demo`
#   bash scripts/uji.sh video FOLDER       folder klip DVR (ch16_YYYYMMDDhhmmss.mp4): urut nama, jam dari nama file, `rcis_demo`
#   bash scripts/uji.sh demo [--loop]           4 CCTV dari video contoh (1+2 ruang makan, 3 dapur, 4 parkiran), `rcis_demo`
#   RCIS_DEMO_KEEP=1 bash scripts/uji.sh demo  sama, tapi rcis_demo TIDAK dikosongkan (data hari sebelumnya tetap untuk Laporan 'Kemarin')
#
# Video/demo TIDAK pernah menulis ke `rcis`: `rcis_demo` dikosongkan setiap mulai (akun login disalin dari `rcis`).
# Video diputar sekali (video yang diulang membuat orang yang sama dihitung lagi); --loop = tetap diulang.
# Setelah video habis dashboard tetap jalan untuk melihat Laporan. Ctrl+C: dashboard dan bot ikut mati.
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
  [ -n "${SWITCH_PID:-}" ] && kill "$SWITCH_PID" 2>/dev/null || true
  for p in ${DEMO_PIDS:-} ${CCTV1_PID:-}; do kill -CONT "$p" 2>/dev/null; kill "$p" 2>/dev/null || true; done  # paused engines only die after CONT
}
trap cleanup EXIT

# 1) MySQL XAMPP harus sudah jalan (ping tetap berhasil tanpa password)
if ! "$X/bin/mysqladmin" --no-defaults -h127.0.0.1 -P3306 ping >/dev/null 2>&1; then
  echo "MySQL XAMPP belum jalan. Buka XAMPP lalu Start MySQL, atau jalankan:"
  echo "  sudo $X/xampp startmysql"
  echo "lalu ulangi perintah ini."
  exit 1
fi
LOOP=(); for a in "$@"; do [ "$a" = "--loop" ] && LOOP=(--loop); done
if [ "${1:-}" = "demo" ] || [ "${1:-}" = "video" ]; then
  # Demo data never mixes with the real restaurant: own database, emptied on every start
  export RCIS_MYSQL_DATABASE=rcis_demo DB_DATABASE=rcis_demo RCIS_DEMO=1
  .venv/bin/python - <<'EOF'
import sys; sys.path.insert(0, "src")
from rcis.config.settings import load_dotenv; load_dotenv()
import pymysql
from rcis.storage import mysql_settings
m = mysql_settings(); m.pop("database")
c = pymysql.connect(**m, charset="utf8mb4")
c.cursor().execute("CREATE DATABASE IF NOT EXISTS rcis_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")
c.close()
EOF
fi
(cd dashboard && php artisan migrate --force >/dev/null)  # skema terbaru (hanya menambah kolom/tabel)
if [ -n "${RCIS_DEMO:-}" ] && [ -n "${RCIS_DEMO_KEEP:-}" ]; then
  echo "Database rcis_demo TIDAK dikosongkan (RCIS_DEMO_KEEP): data demo sebelumnya tetap ada untuk Laporan kemarin"
elif [ -n "${RCIS_DEMO:-}" ]; then
  .venv/bin/python - <<'EOF'
import sys; sys.path.insert(0, "src")
from rcis.config.settings import load_dotenv; load_dotenv()
from rcis.storage import ANALYTICS_TABLES, Storage
s = Storage.from_env(); cur = s.conn.cursor()
assert s._settings["database"] == "rcis_demo"  # never empty the real database
for t in ANALYTICS_TABLES:
    cur.execute(f"DELETE FROM {t}")
cur.execute("INSERT IGNORE INTO users SELECT * FROM rcis.users")  # same login as the real dashboard
s.conn.commit(); s.close()
print("Database rcis_demo dikosongkan (data asli di rcis tidak disentuh)")
EOF
fi

# 2) Zona dari configs/zones.yaml (dapur = jenis staff, pintu, dll.) TANPA meja gambar tangan: meja dikenali otomatis.
#    Demo: ruang bar Baba Bistro A5 punya zonanya sendiri (area belakang bar = staf), bukan zona kamera asli.
ZONES_SRC=configs/zones.yaml; [ "${1:-}" = "demo" ] && ZONES_SRC=configs/demo_ruang_makan_a5.yaml
.venv/bin/python - "$R/zones.yaml" "$ZONES_SRC" <<'PY'
import sys, pathlib, yaml
src = pathlib.Path(sys.argv[2])
data = yaml.safe_load(src.read_text()) if src.exists() else {}
data = data or {}
data.setdefault("coordinate_format", "normalized")
data["zones"] = [z for z in data.get("zones") or [] if z.get("kind") != "table"]
pathlib.Path(sys.argv[1]).write_text(yaml.safe_dump(data, allow_unicode=True, sort_keys=False))
print("Zona dipakai:", ", ".join(f'{z["name"]} ({z["kind"]})' for z in data["zones"]) or "-", "| meja: otomatis")
PY

# 3) Sumber video
# Dining room = only the real Baba Bistro DVR clips (user, 2026-11-24: no internet dining videos), TEST day 12 Jul
# (no 12 Jul frame is in the training set). Camera A5 "Floor2-Stair" = the big room with the bar and tables around it
# (user, 2026-11-26). Kitchen/parking: no Baba Bistro footage yet; real live CCTV recorded from YouTube 2026-11-26
# (roadside-station car park Japan), see rancangan_ide/MULAI_DI_LAPTOP_BARU.md 7.2. Kitchen (29 Nov): real CCTV above the
# wok line of a big Guangzhou kitchen (YouTube 2rCNT-8i0S0, 16.7 min, same camera, some time jumps); the bento shop
# broadcast was dropped (half the picture is broadcast banners, no kitchen work). No pass counter in view: D1 + D2 only.
# 4 CCTVs since 2026-12-03 (user): 1 + 2 dining rooms (Baba Bistro, Social Monkey ch14 7 Nov), 3 kitchen, 4 parking.
# Same list as VIDEOS in scripts/demo.py. CCTV 2 is skipped until its clips are downloaded from the team Drive.
DEMO=(data/videos/bababistro/Floor_utama_A5_12 data/videos/socialmonkey_ch14 data/videos/dapur_demo data/videos/parkir_demo)
if [ "${1:-}" = "demo" ]; then
  for i in 0 2 3; do v=${DEMO[$i]}; [ -e "$v" ] || { echo "Video demo tidak ada: $v (lihat rancangan_ide/MULAI_DI_LAPTOP_BARU.md langkah 7.2; dapur_demo/parkir_demo: .venv/bin/python scripts/buat_klip_demo.py)"; exit 1; }; done
  [ -e "${DEMO[1]}" ] || echo "CCTV 2 (Social Monkey) dilewati: folder ${DEMO[1]} belum ada (unduh klip ch14 dari Drive tim)"
  export RCIS_CAMERAS=4  # dashboard shows 4 tabs
  # Demo location per CCTV (scripts/demo.py apply_layout): ticks chosen in the web stay while the location is the same.
  .venv/bin/python - <<'PY'
import sys; sys.path[:0] = ["src", "scripts"]
from rcis.config.settings import load_dotenv; load_dotenv()
from rcis.storage import Storage
from demo import apply_layout
s = Storage.from_env(); cur = s.conn.cursor()
assert s._settings["database"] == "rcis_demo"
apply_layout(cur)
s.conn.commit(); s.close()
print("Demo: CCTV 1 dan 2 ruang makan, 3 dapur, 4 parkiran")
PY
  SRC=(--video "${DEMO[0]}" ${LOOP[@]+"${LOOP[@]}"} --realtime)
elif [ "${1:-}" = "video" ]; then
  [ -e "${2:-}" ] || { echo "File/folder video tidak ada: ${2:-}"; exit 1; }  # folder = klip DVR
  SRC=(--video "$2" ${LOOP[@]+"${LOOP[@]}"} --realtime)  # diputar seperti kamera sungguhan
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
CAMS_OTHER=""
if [ -z "${RCIS_DEMO:-}" ]; then  # camera: the other switched-on CCTVs with an address in .env, in the background
  CAMS_OTHER=$(PYTHONPATH=src .venv/bin/python -c "
from rcis.config.settings import load_dotenv; load_dotenv()
from rcis.storage import Storage
from rcis.camera import engine_cameras
s = Storage.from_env(); print(*[n for n in engine_cameras(s) if n != 1]); s.close()")
fi

# 4) Dashboard + bot Telegram (latar belakang), mesin (depan)
(cd dashboard && exec env PHP_CLI_SERVER_WORKERS=4 php artisan serve --no-reload --host=0.0.0.0 --port=8080 >"$R/dashboard.log" 2>&1) &
WEB_PID=$!
env_val() { grep -E "^$1=" "$PWD/.env" | tail -1 | cut -d= -f2- | sed 's/^"//;s/"$//'; }  # .env utama; token tidak dicetak
TG_TOKEN=$(env_val TELEGRAM_TOKEN); TG_CHAT=$(env_val TELEGRAM_CHAT_ID)
(cd dashboard && exec env TELEGRAM_TOKEN="$TG_TOKEN" TELEGRAM_CHAT_ID="$TG_CHAT" php artisan rcis:bot >"$R/bot.log" 2>&1) &
BOT_PID=$!
if [ "${1:-}" = "demo" ]; then  # CCTV 2-4 in the background, CCTV 1 in front; --stride 3 = lighter for the fanless Mac
  printf 'coordinate_format: normalized\nzones: []\n' >"$R/zones_kosong.yaml"  # no restaurant doors/zones there
  # dining 2: tables found by the model; kitchen: whole image; parking: slots + gate of uji_16
  DEMO_ZONES=("" configs/demo_ruang_makan_sm.yaml "$R/zones_kosong.yaml" configs/demo_parkiran_mobil.yaml)  # = ZONES in scripts/demo.py
  for n in 2 3 4; do
    [ -e "${DEMO[$((n - 1))]}" ] || continue
    STAFF_ARGS=()
    if [ "$n" = "2" ] && { [ -e models/staff_socialmonkey.mlpackage ] || [ -e models/staff_socialmonkey.pt ]; }; then
      STAFF_ARGS=(--staff-model models/staff_socialmonkey.mlpackage --staff-imgsz 224 --staff-vote-on 0.55)
    fi
    PYTHONPATH=src .venv/bin/python -m rcis.cli --camera "$n" --video "${DEMO[$((n - 1))]}" ${LOOP[@]+"${LOOP[@]}"} --realtime --stride 3 --web \
      --zones "${DEMO_ZONES[$((n - 1))]}" ${STAFF_ARGS[@]+"${STAFF_ARGS[@]}"} >"$R/cctv$n.log" 2>&1 &
    DEMO_PIDS="${DEMO_PIDS:-} $!"; CAM_PID[$n]=$!
  done
  echo " Log CCTV 2-4 : data/run/cctv2.log … data/run/cctv4.log"
fi
for n in $CAMS_OTHER; do
  PYTHONPATH=src .venv/bin/python -m rcis.cli --camera "$n" --rtsp --web >"$R/cctv$n.log" 2>&1 &
  DEMO_PIDS="${DEMO_PIDS:-} $!"
  echo " CCTV $n      : log data/run/cctv$n.log"
done
IP=$(ipconfig getifaddr en0 2>/dev/null || echo "IP-Mac")
echo "============================================================"
echo " Dashboard : http://localhost:8080   (HP: http://$IP:8080)"
echo " Login     : cat data/run/login.txt"
echo " Telegram  : kirim /bantuan ke bot (log: data/run/bot.log)"
echo " Berhenti  : Ctrl+C"
echo "============================================================"
if [ "${1:-}" = "demo" ]; then
  # Only the CCTV on screen runs; the dashboard writes data/run/demo_active when a CCTV tab (Beranda) or a location
  # tab (Laporan) is clicked. Paused engines use no CPU and resume where they stopped (fanless Mac, user 2026-11-26).
  # Baba Bistro uniform (dark apron/trousers) strengthens the staff model: replay 12 Des M2 0.872 -> 0.881, M1/M3 same
  PYTHONPATH=src .venv/bin/python -m rcis.cli "${SRC[@]}" --web --zones "$R/zones.yaml" \
    --staff-marker seragam_gelap --staff-marker-weight 2.77 &
  CCTV1_PID=$!; CAM_PID[1]=$CCTV1_PID
  echo 1 >"$R/demo_active"
  ( last=""
    while sleep 1; do
      a=$(cat "$R/demo_active" 2>/dev/null || echo 1)
      [ "$a" = "$last" ] && continue
      last=$a
      for n in 1 2 3 4; do
        [ -n "${CAM_PID[$n]:-}" ] || continue
        if [ "$n" = "$a" ]; then kill -CONT "${CAM_PID[$n]}" 2>/dev/null; else kill -STOP "${CAM_PID[$n]}" 2>/dev/null; fi
      done
      echo " Demo: CCTV $a jalan, CCTV lain dijeda (hemat panas)"
    done ) &
  SWITCH_PID=$!
  wait "$CCTV1_PID" || true
else
  PYTHONPATH=src .venv/bin/python -m rcis.cli "${SRC[@]}" --web --zones "$R/zones.yaml"
fi
if [ -n "${RCIS_DEMO:-}" ]; then  # video finished: keep the dashboard to read the Laporan
  echo "Video CCTV 1 selesai. Dashboard tetap jalan di http://localhost:8080 (Laporan = hasil satu kali putar). Ctrl+C untuk berhenti."
  wait "$WEB_PID"
fi
