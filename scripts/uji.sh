#!/bin/bash
# Uji coba dengan DATABASE SEMENTARA (data uji tidak masuk database asli `rcis`).
# Satu perintah menyalakan: MariaDB sementara (port 3307) + dashboard (port 8080) + engine CCTV.
#
#   bash scripts/uji.sh                 kamera (RTSP dari .env)
#   bash scripts/uji.sh video FILE.mp4  video, diputar berulang
#
# Hentikan dengan Ctrl+C: dashboard dan database sementara ikut mati. Data uji tetap di data/uji/
# (hapus folder itu untuk mulai dari nol). Meja dikenali otomatis (zona meja gambar tangan tidak dipakai).
set -euo pipefail
cd "$(dirname "$0")/.."
export PATH="/opt/homebrew/bin:/usr/local/bin:$PATH"
X=/Applications/XAMPP/xamppfiles
U="$PWD/data/uji"
mkdir -p "$U/exports" "$U/alerts" "$U/backups"

db() { "$X/bin/mysql" --no-defaults -h127.0.0.1 -P3307 -uroot "$@"; }
LARAVEL_DB=(DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3307 DB_USERNAME=root DB_PASSWORD= DB_DATABASE=rcis)

cleanup() {
  echo; echo "Mematikan dashboard dan database sementara..."
  [ -n "${WEB_PID:-}" ] && kill "$WEB_PID" 2>/dev/null || true
  "$X/bin/mysqladmin" --no-defaults -h127.0.0.1 -P3307 -uroot shutdown 2>/dev/null || true
}
trap cleanup EXIT

# 1) Database sementara
FIRST=0
if [ ! -d "$U/data/mysql" ]; then
  FIRST=1
  echo "Membuat database sementara di data/uji/ (sekali saja)..."
  "$X/bin/mysql_install_db" --no-defaults --basedir="$X" --datadir="$U/data" --auth-root-authentication-method=normal >/dev/null
fi
if ! "$X/bin/mysqladmin" --no-defaults -h127.0.0.1 -P3307 -uroot ping >/dev/null 2>&1; then
  (cd "$U" && "$X/sbin/mysqld" --no-defaults --basedir="$X" --datadir="$U/data" --port=3307 --bind-address=127.0.0.1 \
     --socket=mysql.sock --pid-file="$U/mysqld.pid" >"$U/mysqld.log" 2>&1 &)
  for _ in $(seq 1 30); do "$X/bin/mysqladmin" --no-defaults -h127.0.0.1 -P3307 -uroot ping >/dev/null 2>&1 && break; sleep 1; done
fi
if [ "$FIRST" = 1 ]; then
  db < dashboard/database/rcis.sql
  PW=$(openssl rand -hex 6)
  (cd dashboard && env "${LARAVEL_DB[@]}" ADMIN_NAME="Uji" ADMIN_EMAIL=uji@lokal.test ADMIN_PASSWORD="$PW" php artisan db:seed --force >/dev/null)
  printf 'email: uji@lokal.test\npassword: %s\n' "$PW" > "$U/login.txt"; chmod 600 "$U/login.txt"
fi
(cd dashboard && env "${LARAVEL_DB[@]}" php artisan migrate --force >/dev/null)  # skema terbaru

# 2) Config engine: hasil heatmap/foto alert ke data/uji, bukan data/exports & data/alerts
sed -e "s#^\(  exports_dir:\).*#\1 \"$U/exports\"#" -e "s#^\(  alerts_dir:\).*#\1 \"$U/alerts\"#" \
    configs/detection.yaml > "$U/detection.yaml"
printf 'coordinate_format: "normalized"\nzones: []\n' > "$U/zones.yaml"

# 3) Sumber video
if [ "${1:-}" = "video" ]; then
  [ -f "${2:-}" ] || { echo "File video tidak ada: ${2:-}"; exit 1; }
  SRC=(--video "$2" --loop)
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

# 4) Dashboard (latar belakang) + engine (depan)
(cd dashboard && exec env "${LARAVEL_DB[@]}" PHP_CLI_SERVER_WORKERS=4 php artisan serve --host=0.0.0.0 --port=8080 \
   >"$U/dashboard.log" 2>&1) &
WEB_PID=$!
IP=$(ipconfig getifaddr en0 2>/dev/null || echo "IP-Mac")
echo "============================================================"
echo " Dashboard : http://localhost:8080   (HP: http://$IP:8080)"
echo " Login     : lihat data/uji/login.txt"
echo " Berhenti  : Ctrl+C"
echo "============================================================"
env RCIS_MYSQL_HOST=127.0.0.1 RCIS_MYSQL_PORT=3307 RCIS_MYSQL_USER=root RCIS_MYSQL_PASSWORD= RCIS_MYSQL_DATABASE=rcis \
    RCIS_BACKUP_DIR="$U/backups" TELEGRAM_TOKEN= TELEGRAM_CHAT_ID= PYTHONPATH=src \
    .venv/bin/python -m rcis.cli "${SRC[@]}" --web --zones "$U/zones.yaml" --detection-config "$U/detection.yaml"
