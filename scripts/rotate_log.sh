#!/bin/bash
# Dipakai (source) oleh run_engine.sh dan run_dashboard.sh:  rotate_log engine|dashboard
# Menjaga ~/Library/Logs/rcis-<nama>.log tidak membengkak: di atas 50 MB dipindah ke .log.1 (menimpa .log.1 lama).
# shortcut: only checked when the program (re)starts, so one run that never restarts can pass 50 MB;
# upgrade to a periodic check (newsyslog) if the Mac stays on for months without a restart.
rotate_log() {
  local log="$HOME/Library/Logs/rcis-$1.log"
  local out
  { out=$(/usr/bin/stat -f%d:%i <&3); } 3>&1  # stat without a file name describes its stdin = our stdout
  # manual run in a Terminal: output is not going to this log, leave it alone
  [ "$out" = "$(/usr/bin/stat -f%d:%i "$log" 2>/dev/null)" ] || return 0
  [ "$(/usr/bin/stat -f%z "$log")" -gt $((50 * 1024 * 1024)) ] || return 0
  mv -f "$log" "$log.1"
  exec >>"$log" 2>&1  # launchd still holds the moved file open: reopen, or new output keeps filling .log.1
}
