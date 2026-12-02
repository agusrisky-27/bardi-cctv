---
name: rcis-uji-akurasi
description: >-
  Use this skill when measuring how accurate an RCIS feature or model is: comparing a new model with the installed
  one, checking people counts, tables, plates, waiters, gender/age, kitchen or parking numbers against ground truth,
  or deciding whether a feature may be marked ready (80–100%) in dashboard/config/rcis.php.
---

# Uji akurasi RCIS

## Aturan
- Data uji tidak pernah dipakai training (Baba Bistro 12 Juli; validasi model A5 15 Juli).
- Ground truth dibuat TANPA melihat tebakan mesin (label buta), lalu dibandingkan.
- Hitung ulang semua angka dari hasil akhir; sebut jumlah sampel. Sampel kecil -> beri rentang (interval Wilson 95%).

## Cara
1. Pilih cuplikan yang mewakili (jam ramai + sepi, siang + malam).
2. Ground truth: user/manusia menghitung (orang, meja terisi, piring, pelayan) atau catatan restoran (jumlah orang per pesanan).
3. Bandingkan: precision (tebakan benar / semua tebakan), recall (objek ketemu / semua objek), dan untuk hitungan: selisih rata-rata.
4. Model baru vs lama: frame dan batas keyakinan yang sama (`food_conf` 0,20, `waiter_conf` 0,5, `restaurant_conf` 0,35). Lebih baik di satu class tapi lebih buruk di class lain = laporkan keduanya, user yang memutuskan.
5. Tanpa menjalankan model berulang: rekam deteksi sekali lalu putar ulang aturan (replay), supaya Mac tidak panas.

## Angka acuan (per 2 Des 2026)
- Model restoran v4: P 0,944, R 0,906, mAP50 0,944 (validasi A5 15 Jul). Piring: 63/89 terdeteksi di A5 15 Jul (35 salah) pada `food_conf` 0,20.
- Gender (150 orang 12 Jul): ditebak 36%, benar 84%. Usia benar 88%, anak 0/7.
- Dapur D1: 38/40 cuplikan (95%).

## Keputusan "siap"
Fitur boleh dibuka (`'ready'` dihapus dari `dashboard/config/rcis.php`) hanya kalau terbukti ±80–100% benar di data uji; tulis buktinya (perintah, jumlah sampel, angka) di `DOKUMENTATION.md` dan `rancangan_ide/STATUS_PROJECT.md`.
