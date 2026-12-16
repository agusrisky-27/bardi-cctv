#!/bin/zsh
# Jalankan agy (tanpa layar) untuk SATU batch label, lalu berhenti. Dipakai Claude: dijalankan di latar,
# Claude diberi tahu saat proses selesai (itu "ping"-nya), lalu Claude mengecek hasil dan menyiapkan batch berikut.
# Pakai: data/label_agy/alat/jalan_agy.sh BATAS FILE_PROMPT [MODEL]
#   BATAS = jumlah frame selesai (total, bukan per batch) saat agy harus berhenti, mis. 50
set -u
R=${0:A:h:h:h:h}; cd "$R" || exit 1
batas=$1; prompt=$2; model=${3:-"Gemini 4 Hydrogen (Medium)"}
log=data/label_agy/log_agy_$(date +%m%d_%H%M).txt
# agy lain dianggap aktif bila agy tanpa layar hidup, atau file label berubah < 10 menit lalu (agy interaktif yang diam tidak dihitung)
if pgrep -f '^agy -p' >/dev/null || [ -n "$(find frame -name 'frame_*.jsonl' -mmin -10 2>/dev/null)" ]; then
  echo "agy lain masih aktif: batal (dua agy sekaligus saling menimpa tmp/v.jpg)"; exit 2; fi
cp frame/frame_*.jsonl ~/Documents/RANCANGAN_RCIS/backup_label/ 2>/dev/null
echo "$batas" > data/label_agy/BATAS.txt
caffeinate -i agy -p "$(cat "$prompt")" --model "$model" --dangerously-skip-permissions > "$log" 2>&1
kode=$?
rm -f data/label_agy/BATAS.txt
echo "agy selesai (kode $kode), log $log"; tail -3 frame/progres_*.txt 2>/dev/null; tail -2 data/label_agy/PROGRES.md
