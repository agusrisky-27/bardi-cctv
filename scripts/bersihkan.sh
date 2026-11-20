#!/bin/bash
# Mematikan sisa proses RCIS yang masih jalan (mesin, dashboard port 8080, bot Telegram),
# misalnya setelah terminal/VS Code ditutup paksa. MySQL XAMPP dan data TIDAK disentuh.
#
#   bash scripts/bersihkan.sh
#
# Dipanggil otomatis di awal scripts/uji.sh, jadi menjalankan uji berkali-kali tidak menumpuk proses.
cd "$(dirname "$0")/.."
PATTERNS=("rcis.cli" "artisan serve --no-reload --host=0.0.0.0 --port=8080" "php -S 0.0.0.0:8080" "artisan rcis:bot")

pids=()
for p in "${PATTERNS[@]}"; do
  for pid in $(pgrep -f -- "$p"); do pids+=("$pid"); done
done

if [ ${#pids[@]} -eq 0 ]; then
  echo "Tidak ada sisa proses RCIS."
else
  for pid in "${pids[@]}"; do
    echo "Mematikan $pid: $(ps -o command= -p "$pid" | cut -c1-90)"
    kill -INT "$pid" 2>/dev/null  # INT = seperti Ctrl+C: mesin sempat menyimpan antrian data dan backup
  done
  sleep 3  # beri waktu mesin menyimpan data ke MySQL sebelum dipaksa
  for pid in "${pids[@]}"; do kill -9 "$pid" 2>/dev/null && echo "Dipaksa mati: $pid"; done
fi

echo "RAM bebas: $(memory_pressure | awk '/free percentage/ {print $NF}') | swap: $(sysctl -n vm.swapusage | awk '{print $6}')"
echo "Ukuran data: $(du -sh data 2>/dev/null | cut -f1) (video uji: $(du -sh data/videos 2>/dev/null | cut -f1))"
