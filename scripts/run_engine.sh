#!/bin/bash
# Mesin analitik untuk SEMUA CCTV aktif (kamera -> MySQL + video live di port 8000 + N - 1).
# Daftar CCTV = tabel `cameras` di dashboard (CCTV 1 + yang ditambah, kecuali yang dimatikan),
# hanya yang alamatnya ada di .env (RCIS_RTSP_URL, RCIS_RTSP_URL_2, ...). Satu proses per CCTV;
# proses yang mati dinyalakan lagi setelah 10 detik. Ctrl+C / launchd stop = semua berhenti.
# Dipakai oleh scripts/autostart.sh, atau jalankan manual: bash scripts/run_engine.sh
# caffeinate -is: Mac tidak tidur selama program jalan (saat dicolok charger). Menutup layar tetap membuat Mac tidur.
set -euo pipefail
source "$(dirname "$0")/rotate_log.sh"
rotate_log engine
cd "$(dirname "$0")/.."
export PYTHONPATH=src
CAMS=$(.venv/bin/python -c "
from rcis.config.settings import load_dotenv; load_dotenv()
from rcis.storage import Storage
from rcis.camera import engine_cameras
s = Storage.from_env(); print(*engine_cameras(s)); s.close()")
[ -n "$CAMS" ] || { echo "Tidak ada CCTV aktif dengan alamat RTSP di .env."; exit 1; }
echo "CCTV dinyalakan: $CAMS"
mkdir -p data/run
trap 'trap - INT TERM; kill 0' INT TERM  # whole process group: the restart loops and their engines
for n in $CAMS; do
  (while true; do
     .venv/bin/python -m rcis.cli --camera "$n" --rtsp --web || true
     echo "CCTV $n berhenti, dinyalakan lagi 10 detik lagi."; sleep 10
   done) >>"data/run/cctv$n.log" 2>&1 &
done
/usr/bin/caffeinate -is -w $$ &
wait
