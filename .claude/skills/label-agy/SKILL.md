---
name: label-agy
description: Jalankan label frame RCIS per batch lewat agy (Antigravity CLI) di latar, lalu periksa tiap batch dan kirim batch berikut dengan koreksi. Pakai saat user minta "label-agy", "lanjut label", "label bagian Ryan/Atha/Fajar", "lengkapi meja A5", atau data label tim baru masuk.
argument-hint: "[bagian NAMA | tambah] [ukuran batch, bawaan 12]"
---

# Label per batch dengan agy

Tujuan: agy (model Gemini 4 Hydrogen Medium) yang melabel, Claude hanya memeriksa dan menulis prompt. Hemat token Claude: jangan memantau, tunggu notifikasi proses selesai ("ping").

Argumen: `$ARGUMENTS` (contoh `bagian ryan 12`, `tambah 12`). Kosong → lihat `frame/progres_*.txt` dan `data/label_agy/tambah_a5.txt`, pilih yang belum selesai, sebut pilihanmu ke user.
Batch maksimal 12 frame: 16 Des agy berhenti di frame 30 dengan `request media exceeds limit 25165824` (gambar menumpuk dalam satu percakapan). Error itu = jalankan batch berikut di percakapan baru, tanpa tanya user. Prompt menyuruh zoom maks. 1 kali per frame. 12 frame ±6 menit.

## 1. Cek sebelum mulai (wajib)

1. Agy lain dianggap AKTIF bila `pgrep -fl '^agy -p'` ada, atau `find frame -name 'frame_*.jsonl' -mmin -4` tidak kosong. Aktif → JANGAN jalankan batch, jangan matikan prosesnya. Tunggu di latar (tanpa polling):
   `caffeinate -i zsh -c 'while pgrep -f "^agy( |$)" >/dev/null && [ -n "$(find frame -name "frame_*.jsonl" -mmin -4)" ]; do sleep 60; done'` dengan `run_in_background: true`. Agy interaktif user yang diam > 4 menit = sudah berhenti (tidak perlu ditutup).
2. Jangan jalankan `lanjut.py`/`tambah.py` tanpa argumen saat agy hidup (menimpa `data/label_agy/tmp/v.jpg`). Hitung progres dari file saja:
   - bagian: `cat frame/progres_NAMA.txt`
   - tambah: hitung baris terakhir per frame di `frame/frame_{risky,fajar}.jsonl` dengan `"oleh": "agy-tambah-a5"`.
3. `pmset -g therm` (Mac tanpa kipas). Ada peringatan → tunda.
4. Bagian NAMA butuh `data/label_agy/bagian_NAMA.txt` + frame + `data/label_cek/` (dari zip `paket_NAMA.zip`). Hilang → bilang ke user.

## 2. Periksa batch sebelumnya (lewati di batch pertama)

1. Buat lembar periksa di scratchpad (berisi foto tamu, jangan di repo):
   - `.venv/bin/python data/label_agy/alat/lembar.py bagian NAMA DARI SAMPAI <scratchpad>/b.jpg`
   - `.venv/bin/python data/label_agy/alat/lembar.py tambah DARI SAMPAI <scratchpad>/b.jpg`
2. Baca lembarnya. Cari pola salah: tamu diberi kotak pelayan, pelayan terlewat, vas/kelapa/botol rak jadi makanan, gelas di meja jauh terlewat, meja jauh tanpa kotak, kotak ganda. Frame ragu: baca `catatan`.
3. Kotak pelayan meragukan → perbesar dengan potongan (pola `wcrop` di sesi 16 Des: potong tiap kotak W dari frame asli).
4. Salah yang jelas → perbaiki langsung dengan menambah satu baris JSON di `frame/frame_NAMA.jsonl` (baris terakhir per frame menang; salin keputusan terakhir, ubah, `"oleh": "claude-review"`, tambah `catatan`). Backup dulu ke `~/Documents/RANCANGAN_RCIS/backup_label/`.
5. Pola salah → tulis sebagai poin pendek untuk `{KOREKSI}` batch berikut (contoh: "Meja lorong jauh 1344,224,1405,296 sering terlewat: cek di setiap frame").

## 3. Jalankan batch

1. Salin `data/label_agy/prompt/lanjut.md` atau `tambah_a5.md` ke scratchpad, isi `{NAMA}` dan `{KOREKSI}` (koreksi kosong → hapus baris itu).
2. BATAS = jumlah selesai sekarang + ukuran batch (total, bukan per batch).
3. Jalankan DI LATAR (`run_in_background: true`):
   `data/label_agy/alat/jalan_agy.sh BATAS <scratchpad>/prompt_batch.md`
   Tiap batch = percakapan agy BARU (`agy -p` tanpa `--continue`/`--conversation`), supaya konteks agy tidak menumpuk. Jangan pernah melanjutkan percakapan agy lama. Runner: tolak bila agy lain hidup, backup jsonl, tulis `BATAS.txt`, `agy -p ... --model "Gemini 4 Hydrogen (Medium)" --dangerously-skip-permissions` (pilihan user), hapus `BATAS.txt`, cetak ringkasan. Log: `data/label_agy/log_agy_*.txt`.
4. Beri tahu user satu baris (batch berapa sampai berapa), lalu SELESAIKAN giliran. Jangan polling, jangan sleep.

## 4. Saat notifikasi selesai datang

1. Baca keluaran runner + `tail` log. Agy berhenti sebelum BATAS (kuota/error) → lanjutkan dari angka terakhir, catat alasannya.
2. Ulangi bagian 2 lalu 3 sampai alat mencetak `SEMUA SELESAI`.
3. Selesai semua: ringkasan ke user (jumlah frame, ragu, yang diperbaiki Claude, pola salah terbanyak). Ingatkan: isi `frame/` diunggah manual ke Drive; jangan commit `frame/` (repo publik).

## Larangan

Tidak training, tidak unggah data tamu, tidak commit `frame/`, `data/label_cek/`, frame, atau lembar periksa. Commit hanya alat/prompt/aturan, push hanya bila user minta. Laporan ke user: Bahasa Indonesia sederhana, angka dihitung ulang dari file.
