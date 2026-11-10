#!/bin/bash
# Nyalakan mesin analitik + dashboard otomatis saat login, dan nyalakan ulang jika crash (macOS launchd).
#   bash scripts/autostart.sh install     pasang dan jalankan sekarang
#   bash scripts/autostart.sh uninstall   hentikan dan hapus
#   bash scripts/autostart.sh status      cek jalan atau tidak
# Log: ~/Library/Logs/rcis-engine.log dan ~/Library/Logs/rcis-dashboard.log
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
AGENTS="${RCIS_LAUNCH_AGENTS_DIR:-$HOME/Library/LaunchAgents}"
DOMAIN="gui/$(id -u)"
NAMES=(engine dashboard)

plist() {  # $1 = engine | dashboard
  cat <<PLIST
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0">
<dict>
  <key>Label</key><string>com.rcis.$1</string>
  <key>ProgramArguments</key>
  <array><string>/bin/bash</string><string>$ROOT/scripts/run_$1.sh</string></array>
  <key>WorkingDirectory</key><string>$ROOT</string>
  <key>RunAtLoad</key><true/>
  <key>KeepAlive</key><true/>
  <key>ThrottleInterval</key><integer>15</integer>
  <key>StandardOutPath</key><string>$HOME/Library/Logs/rcis-$1.log</string>
  <key>StandardErrorPath</key><string>$HOME/Library/Logs/rcis-$1.log</string>
</dict>
</plist>
PLIST
}

case "${1:-}" in
  install)
    mkdir -p "$AGENTS"
    for n in "${NAMES[@]}"; do
      plist "$n" > "$AGENTS/com.rcis.$n.plist"
      plutil -lint "$AGENTS/com.rcis.$n.plist" >/dev/null
      [ -n "${RCIS_LAUNCH_AGENTS_DIR:-}" ] && continue  # dry run into another folder: do not load
      launchctl bootout "$DOMAIN/com.rcis.$n" 2>/dev/null || true
      launchctl bootstrap "$DOMAIN" "$AGENTS/com.rcis.$n.plist"
      echo "com.rcis.$n terpasang dan berjalan."
    done
    echo "Nyalakan MySQL di XAMPP. Selama MySQL mati, mesin analitik mencoba lagi tiap 15 detik."
    ;;
  uninstall)
    for n in "${NAMES[@]}"; do
      launchctl bootout "$DOMAIN/com.rcis.$n" 2>/dev/null || true
      rm -f "$AGENTS/com.rcis.$n.plist"
      echo "com.rcis.$n dihapus."
    done
    ;;
  status)
    for n in "${NAMES[@]}"; do
      if launchctl print "$DOMAIN/com.rcis.$n" >/dev/null 2>&1; then
        state=$(launchctl print "$DOMAIN/com.rcis.$n" | awk -F'= ' '/^\tstate/ {print $2; exit}')
        echo "com.rcis.$n: ${state:-terpasang}"
      else
        echo "com.rcis.$n: tidak terpasang"
      fi
    done
    ;;
  *)
    echo "Pakai: bash scripts/autostart.sh install | uninstall | status" >&2
    exit 1
    ;;
esac
