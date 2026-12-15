# Panduan labeling RCIS untuk tim (Risky, Ryan, Atha, Fajar)

Paket ini berisi frame CCTV asli Baba Bistro dan Social Monkey. Tugasmu: menjalankan agen AI (Claude Code atau Antigravity) di laptopmu supaya agen memeriksa label tiap frame. 740 frame dibagi empat, masing-masing 185 frame. Kamu hanya mengerjakan bagianmu sendiri. Hasilnya file kecil di folder `cctv/frame/` yang nanti kamu unggah ke link Drive dari Risky.

## 1. Aturan wajib (baca dulu)

1. Frame berisi wajah tamu. Izin pemilik restoran hanya untuk tim RCIS. Jangan disebar, jangan diunggah ke GitHub, grup chat, media sosial, atau Drive publik.
2. Simpan frame hanya di laptopmu sendiri. Jangan `git add` folder `data/frames` atau `frame/` (keduanya sudah di `.gitignore`). Setelah selesai, hapus frame dan zip.
3. Jangan training model, jangan unggah ke Roboflow. Itu dikerjakan Risky.
4. Satu laptop, satu agen yang jalan. Jangan membuka dua agen bersamaan.

## 2. Persiapan (sekali saja)

1. Buka folder project `cctv` di VS Code, lalu ambil kode terbaru: `git pull`.
2. Unduh zip bagianmu dari Drive (link dari Risky): `paket_ryan.zip`, `paket_atha.zip`, atau `paket_fajar.zip`. Ukurannya sekitar 80 MB.
3. Ekstrak zip itu, lalu salin folder `data` hasil ekstrak ke dalam folder `cctv`. Kalau ditanya "gabungkan / timpa", pilih **ya**. Setelah itu harus ada:
   1. `cctv/data/frames/...` (gambar frame);
   2. `cctv/data/label_cek/...` (kandidat kotak);
   3. `cctv/data/label_agy/bagian_<namamu>.txt`.
4. Pastikan `.venv` project punya OpenCV. Kalau belum ada `.venv`:
   1. Mac/Linux: `python3 -m venv .venv && .venv/bin/pip install opencv-python-headless`
   2. Windows (PowerShell): `python -m venv .venv; .venv\Scripts\pip install opencv-python-headless`
5. Cek alat jalan dan simpan namamu (huruf kecil: `ryan`, `atha`, atau `fajar`):
   1. Mac/Linux: `.venv/bin/python data/label_agy/alat/lanjut.py saya fajar`
   2. Windows: `.venv\Scripts\python data\label_agy\alat\lanjut.py saya fajar`

   Harus muncul `fajar: selesai 0/185` dan nama frame. Bila muncul error, kirim tangkapan layarnya ke Risky.

## 3. Cara menjalankan bagianmu

1. Buka folder `cctv` di Claude Code atau Antigravity, mulai **percakapan baru**, pilih model yang bisa melihat gambar (model menengah cukup).
2. Tempel prompt ini, ganti nama dengan namamu:

```
Saya fajar. Baca data/label_agy/FRAME.md lalu kerjakan bagian saya persis sesuai isinya. Mulai dengan menjalankan .venv/bin/python data/label_agy/alat/lanjut.py saya fajar (di Windows: .venv\Scripts\python data\label_agy\alat\lanjut.py saya fajar). Jangan baca file lain selain yang disebut di FRAME.md. Tulis progres ke data/label_agy/PROGRES.md tiap 25 frame dan sebelum berhenti.
```

3. Biarkan agen bekerja. Hasil tersimpan otomatis tiap satu frame di folder `cctv/frame/` (file `frame_<namamu>.jsonl`). Folder ini tidak ikut git.
4. Agen berhenti sendiri tiap 35 frame (supaya percakapan tidak penuh gambar). Buka percakapan baru dan tempel prompt yang sama. Agen otomatis lanjut dari frame berikutnya.
5. Kena limit? Tunggu limit pulih, lalu ulangi langkah 4. Tidak ada yang hilang.

Saat bagianmu selesai (agen menulis `SEMUA SELESAI`):

1. Kabari di grup: "bagianku selesai 185/185".
2. Risky memberi link Drive untuk hasil. Unggah isi folder `cctv/frame/` (`frame_<namamu>.jsonl` dan `progres_<namamu>.txt`) ke link itu.
3. Hapus folder `data/frames` dan zip bagianmu dari laptop.

## 4. Bila ada masalah

1. Agen bertanya atau bingung soal aturan label: biarkan agen membaca ulang `FRAME.md` bagian 4.
2. Laptop panas atau kipas berisik terus: hentikan agen, istirahat 5 menit.
3. Error alat (`Traceback`): kirim tangkapan layar ke Risky, jangan ubah kodenya.
