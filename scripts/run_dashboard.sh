#!/bin/bash
# Dashboard Laravel di port 8080, bisa dibuka dari HP/laptop lain di Wi-Fi yang sama (http://<IP-Mac>:8080).
# Dipakai oleh scripts/autostart.sh, atau jalankan manual: bash scripts/run_dashboard.sh
set -euo pipefail
source "$(dirname "$0")/rotate_log.sh"
rotate_log dashboard
export PATH="/opt/homebrew/bin:/usr/local/bin:$PATH"  # launchd starts with a bare PATH; php/composer live here
export PHP_CLI_SERVER_WORKERS=4  # several people can open the dashboard at the same time
cd "$(dirname "$0")/../dashboard"
exec php artisan serve --no-reload --host="${RCIS_DASHBOARD_HOST:-0.0.0.0}" --port="${RCIS_DASHBOARD_PORT:-8080}"
