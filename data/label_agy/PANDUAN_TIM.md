# Panduan labeling RCIS untuk tim (Fajar, Ryan, Atha)

Paket ini berisi frame CCTV asli Baba Bistro dan Social Monkey. Tugasmu: menjalankan agen AI (Claude Code atau Antigravity) di laptopmu supaya agen memeriksa label tiap frame. Hasilnya satu file kecil yang kamu kirim balik ke Risky.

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
4. Tulis namamu (huruf kecil: `fajar`, `ryan`, atau `atha`) ke file penanda:
   1. Mac/Linux: `echo fajar > data/label_agy/SAYA.txt`
   2. Windows: `Set-Content data\label_agy\SAYA.txt fajar`
5. Cek alat jalan: Mac/Linux `.venv/bin/python data/label_agy/alat/lanjut.py`, Windows `.venv\Scripts\python data\label_agy\alat\lanjut.py`. Harus muncul `selesai 0/...` dan nama frame. Bila muncul error, kirim tangkapan layarnya ke Risky.

## 3. Cara estafet (satu orang jalan dalam satu waktu)

Semua orang mengerjakan daftar yang sama (740 frame). Alat menghitung frame yang sudah selesai dari hasil semua orang, jadi agenmu otomatis lanjut dari frame setelah orang sebelumnya. Contoh: Risky berhenti di `selesai 150/740`, agenmu mulai dari frame ke-151.

Saat giliranmu mulai:

1. Pastikan orang sebelumnya sudah berhenti dan sudah mengunggah hasilnya (dia memberi kabar).
2. Unduh **semua** file di folder `hasil` di Drive tim, lalu taruh di `data/label_agy/masuk/` (buat foldernya bila belum ada; menimpa file lama di situ tidak apa-apa). Jangan taruh di `data/label_agy/` langsung.
3. Jalankan cek: Mac/Linux `.venv/bin/python data/label_agy/alat/lanjut.py`, Windows `.venv\Scripts\python data\label_agy\alat\lanjut.py`. Angka `selesai X/740` harus sama dengan angka terakhir yang dikabarkan orang sebelumnya. Kalau lebih kecil, ada file hasil yang belum terunduh.
4. Buka folder `rcis_label` di Claude Code atau Antigravity, mulai **percakapan baru**, pilih model yang bisa melihat gambar (model menengah cukup), lalu tempel prompt ini:

```
Baca data/label_agy/TUGAS.md lalu kerjakan persis sesuai isinya. Mulai dengan menjalankan .venv/bin/python data/label_agy/alat/lanjut.py (di Windows: .venv\Scripts\python data\label_agy\alat\lanjut.py). Jangan baca file lain selain yang disebut di TUGAS.md. Tulis progres ke data/label_agy/PROGRES.md tiap 25 frame dan sebelum berhenti.
```

5. Biarkan agen bekerja. Progres tersimpan otomatis tiap satu frame. Percakapan sudah panjang (sekitar 50 frame)? Buka percakapan baru dengan prompt yang sama.

Saat giliranmu selesai (kena limit atau harus berhenti):

1. Hentikan agen.
2. Unggah file `data/label_agy/keputusan_<namamu>.jsonl` (contoh `keputusan_fajar.jsonl`) ke folder `hasil` di Drive. Kalau sudah ada versi lama di sana, timpa dengan yang baru. Jangan unggah frame atau folder lain.
3. Kabari orang berikutnya di grup: "giliranku selesai di X/740, file sudah diunggah".

Jangan pernah menjalankan agen bersamaan dengan orang lain. Kalau terjadi, frame yang sama bisa dikerjakan dua kali (tidak merusak, hanya buang kuota).

## 4. Bila ada masalah

1. Agen bertanya atau bingung soal aturan label: biarkan agen membaca ulang `TUGAS.md` bagian 4.
2. Laptop panas atau kipas berisik terus: hentikan agen, istirahat 5 menit.
3. Error alat (`Traceback`): kirim tangkapan layar ke Risky, jangan ubah kodenya.
