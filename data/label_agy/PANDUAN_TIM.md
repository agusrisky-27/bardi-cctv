# Panduan labeling RCIS untuk tim (Risky, Ryan, Atha, Fajar)

Paket ini berisi frame CCTV asli Baba Bistro dan Social Monkey. Tugasmu: menjalankan agen AI (Claude Code atau Antigravity) di laptopmu supaya agen memeriksa label tiap frame. 740 frame dibagi empat, masing-masing 185 frame. Kamu hanya mengerjakan bagianmu sendiri. Hasilnya file kecil di folder `frame` yang kamu seret ke Drive tim.

## 1. Aturan wajib (baca dulu)

1. Frame berisi wajah tamu. Izin pemilik restoran hanya untuk tim RCIS. Jangan disebar, jangan diunggah ke GitHub, grup chat, media sosial, atau Drive publik.
2. Simpan paket hanya di laptopmu sendiri. Setelah selesai dan hasilnya sudah dikirim, hapus folder paket.
3. Jangan training model, jangan unggah ke Roboflow. Itu dikerjakan Risky.
4. Satu laptop, satu agen yang jalan. Jangan membuka dua agen bersamaan.

## 2. Persiapan (sekali saja)

1. Unduh `paket_label_rcis.zip` dari folder Drive tim, lalu ekstrak. Hasilnya folder `rcis_label`.
2. Pastikan Python 3.10 atau lebih baru sudah terpasang (`python3 --version`, di Windows `python --version`).
3. Buka terminal di dalam folder `rcis_label`, lalu buat lingkungan Python:
   1. Mac/Linux: `python3 -m venv .venv && .venv/bin/pip install opencv-python-headless`
   2. Windows (PowerShell): `python -m venv .venv; .venv\Scripts\pip install opencv-python-headless`
4. Cek alat jalan dan simpan namamu (huruf kecil: `ryan`, `atha`, atau `fajar`):
   1. Mac/Linux: `.venv/bin/python data/label_agy/alat/lanjut.py saya fajar`
   2. Windows: `.venv\Scripts\python data\label_agy\alat\lanjut.py saya fajar`

   Harus muncul `fajar: selesai 0/185` dan nama frame. Bila muncul error, kirim tangkapan layarnya ke Risky.

Kode di GitHub tidak perlu di-pull untuk labeling. Semua yang dibutuhkan ada di zip, karena gambar frame memang tidak ada di GitHub.

## 3. Cara menjalankan bagianmu

1. Buka folder `rcis_label` di Claude Code atau Antigravity, mulai **percakapan baru**, pilih model yang bisa melihat gambar (model menengah cukup).
2. Tempel prompt ini, ganti nama dengan namamu:

```
Saya fajar. Baca data/label_agy/FRAME.md lalu kerjakan bagian saya persis sesuai isinya. Mulai dengan menjalankan .venv/bin/python data/label_agy/alat/lanjut.py saya fajar (di Windows: .venv\Scripts\python data\label_agy\alat\lanjut.py saya fajar). Jangan baca file lain selain yang disebut di FRAME.md. Tulis progres ke data/label_agy/PROGRES.md tiap 25 frame dan sebelum berhenti.
```

3. Biarkan agen bekerja. Hasil tersimpan otomatis tiap satu frame di `data/label_agy/frame/frame_<namamu>.jsonl`.
4. Agen berhenti sendiri tiap 35 frame (supaya percakapan tidak penuh gambar). Buka percakapan baru dan tempel prompt yang sama. Agen otomatis lanjut dari frame berikutnya.
5. Kena limit? Tunggu limit pulih, lalu ulangi langkah 4. Tidak ada yang hilang.

Saat bagianmu selesai (agen menulis `SEMUA SELESAI`):

1. Buka folder Drive tim `label_tim_rcis_15des`, lalu masuk ke folder `frame`.
2. Seret dua file dari `data/label_agy/frame/` di laptopmu ke sana: `frame_<namamu>.jsonl` dan `progres_<namamu>.txt`. Kalau Drive bertanya, pilih **Ganti**.
3. Kabari di grup: "bagianku selesai 185/185, file sudah di Drive".

Risky bisa minta kamu mengunggah lebih awal untuk melihat progres. Caranya sama.

## 4. Bila ada masalah

1. Agen bertanya atau bingung soal aturan label: biarkan agen membaca ulang `FRAME.md` bagian 4.
2. Laptop panas atau kipas berisik terus: hentikan agen, istirahat 5 menit.
3. Error alat (`Traceback`): kirim tangkapan layar ke Risky, jangan ubah kodenya.
