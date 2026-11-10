#!/bin/bash
# Mesin analitik (kamera -> MySQL + video live di port 8000).
# Dipakai oleh scripts/autostart.sh, atau jalankan manual: bash scripts/run_engine.sh
# caffeinate -is: Mac tidak tidur selama program jalan (saat dicolok charger). Menutup layar tetap membuat Mac tidur.
set -euo pipefail
source "$(dirname "$0")/rotate_log.sh"
rotate_log engine
cd "$(dirname "$0")/.."
export PYTHONPATH=src
exec /usr/bin/caffeinate -is .venv/bin/python -m rcis.cli --rtsp --web
