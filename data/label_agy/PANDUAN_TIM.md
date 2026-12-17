# Panduan labeling RCIS untuk tim (Risky, Ryan, Atha, Fajar), tahap 1 (17 Des)

Paket ini berisi frame CCTV asli Baba Bistro dan Social Monkey. Tugasmu: menjalankan agen AI (Claude Code, Antigravity, OpenCode, atau lainnya yang bisa melihat gambar) di laptopmu supaya agen memeriksa label tiap frame. 2.500 frame dibagi empat, masing-masing sekitar 625 frame. Model sudah memberi kotak lebih dulu; agen membetulkan dan melengkapi (pelayan, makanan, minuman). Model tidak perlu diunduh: kotaknya sudah ada di zip. Kamu hanya mengerjakan bagianmu sendiri. Hasilnya file kecil di folder `cctv/frame/` yang nanti kamu unggah ke link Drive dari Risky.

## 1. Aturan wajib (baca dulu)

1. Frame berisi wajah tamu. Izin pemilik restoran hanya untuk tim RCIS. Jangan disebar, jangan diunggah ke GitHub, grup chat, media sosial, atau Drive publik.
2. Simpan frame hanya di laptopmu sendiri. Jangan `git add` folder `data/frames` atau `frame/` (keduanya sudah di `.gitignore`). Setelah selesai, hapus frame dan zip.
3. Jangan training model, jangan unggah ke Roboflow. Itu dikerjakan Risky.
4. Satu laptop, satu agen yang jalan. Jangan membuka dua agen bersamaan.

## 2. Persiapan (sekali saja)

1. Buka folder project `cctv` di VS Code.
2. Unduh zip bagianmu dari Drive (link dari Risky): `tahap1_ryan.zip`, `tahap1_atha.zip`, atau `tahap1_fajar.zip` (BUKAN `paket_...` yang lama). Ukurannya sekitar 240 MB.
3. Ekstrak zip itu, lalu salin folder `data` dan `scripts` hasil ekstrak ke dalam folder `cctv` (isinya alat dan aturan terbaru, tidak perlu `git pull`). Kalau ditanya "gabungkan / timpa", pilih **ya**. Setelah itu harus ada:
   1. `cctv/data/frames/...` (gambar frame);
   2. `cctv/data/label_cek/tahap1/...` (kandidat kotak);
   3. `cctv/data/label_agy/tahap1/bagian_<namamu>.txt`.
4. Pastikan `.venv` project punya OpenCV. Kalau belum ada `.venv`:
   1. Mac/Linux: `python3 -m venv .venv && .venv/bin/pip install opencv-python-headless`
   2. Windows (PowerShell): `python -m venv .venv; .venv\Scripts\pip install opencv-python-headless`
5. Cek alat jalan dan simpan namamu (huruf kecil: `ryan`, `atha`, atau `fajar`):
   1. Mac/Linux: `.venv/bin/python data/label_agy/alat/lanjut.py saya fajar`
   2. Windows: `.venv\Scripts\python data\label_agy\alat\lanjut.py saya fajar`

   Harus muncul `fajar: selesai 0/624` (angka bagianmu) dan nama frame. Bila muncul error, kirim tangkapan layarnya ke Risky.

## 3. Cara menjalankan bagianmu

1. Buka folder `cctv` di agenmu (Claude Code, Antigravity, OpenCode, dll.), mulai **percakapan baru**, pilih model yang bisa melihat gambar (model menengah cukup).
2. Tempel prompt ini, ganti nama dengan namamu:

```
Saya fajar. Baca data/label_agy/FRAME.md lalu kerjakan bagian saya persis sesuai isinya. Mulai dengan menjalankan .venv/bin/python data/label_agy/alat/lanjut.py saya fajar (di Windows: .venv\Scripts\python data\label_agy\alat\lanjut.py saya fajar). Jangan baca file lain selain yang disebut di FRAME.md. Tulis progres ke data/label_agy/PROGRES.md tiap 25 frame dan sebelum berhenti.
```

3. Biarkan agen bekerja. Hasil tersimpan otomatis tiap satu frame di folder `cctv/frame/` (file `tahap1_<namamu>.jsonl`). Folder ini tidak ikut git.
4. Agen berhenti sendiri tiap 35 frame (supaya percakapan tidak penuh gambar). Buka percakapan baru dan tempel prompt yang sama. Agen otomatis lanjut dari frame berikutnya.
5. Kena limit? Tunggu limit pulih, lalu ulangi langkah 4. Tidak ada yang hilang.

Saat bagianmu selesai (agen menulis `SEMUA SELESAI`):

1. Kabari di grup: "bagianku tahap 1 selesai".
2. Risky memberi link Drive untuk hasil. Unggah isi folder `cctv/frame/` (`tahap1_<namamu>.jsonl` dan `progres_tahap1_<namamu>.txt`) ke link itu.
3. Hapus folder `data/frames` dan zip bagianmu dari laptop.

## 4. Bila ada masalah

1. Agen bertanya atau bingung soal aturan label: biarkan agen membaca ulang `FRAME.md` bagian 4.
2. Laptop panas atau kipas berisik terus: hentikan agen, istirahat 5 menit.
3. Error alat (`Traceback`): kirim tangkapan layar ke Risky, jangan ubah kodenya.
