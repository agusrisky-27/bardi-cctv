# Pembagian tugas (3 orang)

Pembagian kerja RCIS. Diperbarui 24 November 2026. Masing-masing boleh memakai AI agent; agent hanya mengerjakan bagian pemiliknya.

1. **A**: **Risky**
   1. Bagian: **Ruang makan** + fondasi bersama (mesin, database, pengaturan CCTV, dashboard umum) + **model & data makanan** (deteksi piring, termasuk model piring dapur)
2. **B**: **Ryan**
   1. Bagian: **Dapur** (logika & fitur yang tampil di dashboard; sekarang baru hitung orang) + **parkiran**
3. **C**: **Fajar**
   1. Bagian: **Data**: mencari video, foto, dan label. Tidak menulis kode

**Laptop baru / belum bisa menjalankan project:** ikuti `MULAI_DI_LAPTOP_BARU.md` dulu (clone, database, `.env`, model, video uji, demo).

**Bacaan minimal untuk AI agent (hemat token):** `CLAUDE.md` (folder utama) → file ini, hanya bagian 1 dan bagian pemilikmu → `RANCANGAN.md` bagian 6 (kontrak bersama). File lain dibaca hanya kalau dibutuhkan tugasnya.

---

## 1. Aturan kerja dan alur git

1. Semua aturan `CLAUDE.md` berlaku: tidak ada training di Mac (training lewat notebook `colab/` di Colab/Kaggle), privasi, isi `.env` rahasia, logika baru wajib test dulu (TDD), ubah skema di 3 tempat, commit tanpa `Co-Authored-By` dan tanpa `--no-verify`.
2. Repo: GitHub `agusrisky-27/bardi-cctv`.
   1. **A (Risky) bekerja di `main`.** `main` = versi yang sudah diperiksa.
   2. **B (Ryan) bekerja di branch `fitur/dapur-parkiran`**, dibuat dari `main` terbaru (`git switch main && git pull && git switch -c fitur/dapur-parkiran`, atau `git merge main` ke branch sebelum mulai tugas baru).
   3. Jangan push ke `main`, jangan `--force`, jangan push `.env`, video, frame, atau model (`*.pt`).
3. **Alur review (B → A):**
   1. B selesai satu tugas → semua test lulus → commit kecil per tugas → push branch → buka Pull Request ke `main` (atau kabari Risky nama branch-nya).
   2. Di deskripsi PR tulis: tugas apa (kode di bagian 5), file yang diubah, hasil test (angka lulus), dan cara mengujinya (video apa, hasilnya apa).
   3. Agent A memeriksa: sesuai tugas, hanya file milik B, ada test yang gagal dulu lalu lulus, test lama tetap lulus, tidak ada rahasia/data pribadi. **Sesuai → di-merge ke `main`. Tidak sesuai → A menulis daftar perbaikan di PR**, B memperbaiki di branch yang sama.
4. Ubah hanya file milik sendiri (bagian 4 dan 5). Perlu mengubah file orang lain (misalnya `analytics.py`, `storage.py`, skema database)? Tulis permintaannya di PR atau ke pemiliknya; jangan diubah sendiri.
5. Test otomatis tidak boleh memakai database `rcis` asli: pakai `tests/memdb.py` atau MariaDB sementara (`CLAUDE.md` bagian Perintah). Demo/video memakai `rcis_demo` otomatis lewat `bash scripts/uji.sh demo|video`.
6. Data dari C diserahkan lewat Google Drive atau Roboflow workspace tim **RCIS** (project **Baba Bistro**, private), bukan lewat git.
7. Catat hasil harian di `DOKUMENTATION.md` (folder utama).

---

## 2. Sudah selesai (jangan dikerjakan ulang)

Bug di bagian ini dilaporkan ke A, tidak ditulis ulang.

1. Mesin: deteksi orang YOLO11s CoreML, BYTETracker, detektor restoran (meja, piring berisi makanan, pelayan) CoreML, gender, usia.
2. Fondasi: tabel `cameras` (nama, aktif, lokasi, fitur, jadwal bersih), tab per CCTV, tambah CCTV dari dashboard, `camera_id` di semua tabel data, mesin `--camera N`, `run_engine.sh` semua CCTV aktif, database demo terpisah `rcis_demo`.
3. Ruang makan: R1, R2, R4–R10, R11, R12, R14 (meja dibersihkan), R15 (laporan bersih meja per jadwal + Telegram `/bersih`), R28 (usia & jenis kelamin per kunjungan), hitung tamu di garis pintu.
4. Dapur: D1 jumlah pegawai, D2 dapur kosong di jam buka, D3/D4 logika piring di meja saji (`kitchen.py`; deteksi piringnya masih memakai model ruang makan).
5. Parkiran: P1 kendaraan lewat gerbang per jenis, P2 slot terisi, P3 parkir penuh, P8 jumlah kendaraan live (YOLO bawaan: mobil, motor, bus, truk).
6. Dashboard Laravel (Beranda, Laporan, Akun), bot Telegram, MySQL dengan antrian + backup + retensi.
7. Data Baba Bistro (A5 dan A16, 11–12 Juli) + model restoran final 24 Nov (dataset Baba Bistro versi 2: 161 frame, 1288 meja / 243 piring / 87 pelayan; P 0,949, R 0,910, mAP50 0,943).
8. Test: 120 Python + 37 Laravel lulus (23 Nov).

---

## 3. Data yang sudah ada (24 November 2026)

1. **Ruang makan: hanya rekaman asli Baba Bistro** `data/videos/bababistro/` (11 Juli = training, 12 Juli = uji; jangan dicampur). Video ruang makan dari internet sudah dihapus dan tidak dipakai lagi.
2. Dapur: `uji_13_dapur_restoran.mp4`, `dapur_contoh.mp4` (internet, sementara sampai rekaman dapur Baba Bistro A7 ada).
3. Parkiran: `uji_15_parkir_motor.mp4` (internet, sementara).
4. Roboflow tim: workspace **RCIS**, project **Baba Bistro** (private; wajah tamu terlihat, jangan dibagikan ke luar tim).
5. Belum ada: rekaman dapur (A7), depan (A14), parkiran Baba Bistro, data 15 Juli (hari kerja).

---

## 4. A (Risky): ruang makan + fondasi + model makanan

File milik A:

1. `src/rcis/analytics.py`, `camera.py`, `cli.py`, `pipeline.py`, `storage.py`, `gender.py`, `restaurant.py`, `cleaning.py`, `video/`
2. `configs/detection.yaml` (bagian umum dan ruang makan)
3. `tests/unit/` selain `test_kitchen.py` dan `test_parking.py`; `tests/memdb.py`
4. migrasi baru, `dashboard/database/rcis.sql`, Beranda bagian ruang makan, Laporan, `dashboard/config/rcis.php` (kode `R*` dan `U*`)
5. `colab/train_restaurant_detector*.ipynb`, model makanan dapur (`MODEL = "dapur"` di `colab/train_kitchen_and_table_state*.ipynb`)
6. `scripts/` (kecuali yang khusus dapur/parkiran)

### 4.1 Dikerjakan sekarang

1. **A8. Pelayan dibedakan dari tamu.** Sebagian selesai 26 Nov: aturan dilonggarkan (3 hit), kotak waiter satu orang, tamu duduk tidak jadi staf, zona staf bar di demo A5 (bukti `BUKTI/`). Sisa: pelayan berpolo putih kerah biru belum dikenali model → perlu label polo di data berikutnya (C2).
2. **A9. Orang hilang di balik lampu gantung/tanaman.** Perpanjang ingatan tracker, bawa status (pelayan, meja) saat ID tersambung ulang. Ukur di klip 12 Juli.
3. ✅ **A10. Training ulang model restoran 960 px** (dataset v3): terpasang 26 Nov sebagai CoreML. Piring di meja makan terdeteksi; kotak bento dapur belum (model dapur terpisah menunggu rekaman A7).
4. **A11. Detektor orang khusus Baba Bistro** (`MODEL = "orang"`), hanya jika A9 belum cukup.
5. ✅ A2. Tamu belum disapa (R13), A4. restoran penuh (R18) dan tanpa pelayan (R19): selesai 2026-11-25 (papan tugas + Telegram + `/tugas`). Belum diuji di klip Baba Bistro panjang.

### 4.2 Menunggu data dari C

1. Model piring dapur dari atas (untuk D3–D5 milik B): rekaman dapur A7, lalu label di Roboflow tim.
2. Uji hari kerja: data 15 Juli.
3. Lansia di model usia: foto lansia dari CCTV.

---

## 5. B (Ryan): dapur + parkiran

File milik B:

1. `src/rcis/kitchen.py`, `tests/unit/test_kitchen.py`
2. `src/rcis/parking.py`, `tests/unit/test_parking.py`, `configs/demo_parkiran_mobil.yaml`
3. bagian dapur dan parkiran di Beranda (`dashboard.blade.php`) dan kode `D*` / `P*` di `dashboard/config/rcis.php`
4. `colab/train_kitchen_and_table_state*.ipynb` bagian `MODEL = "parkir"`

Titik awal: CCTV dapur/parkiran jalan lewat `--camera N` dan menulis `live_status` baris N. Demo: `bash scripts/uji.sh demo` (CCTV 2 dapur, CCTV 3 parkiran). Model kendaraan sendiri: `models/vehicle_detector.pt` (motor, mobil, truk), aktif lewat `parking_model_path` di `configs/detection.yaml` (sekarang kosong = YOLO bawaan).

### 5.1 Dikerjakan sekarang

1. **B1. Fitur dapur di dashboard:** tentukan dan tampilkan angka dapur yang berguna untuk manajer (selain jumlah orang): lama dapur kosong, jam sibuk dapur, piring keluar per jam (D4, logika sudah ada di `kitchen.py`).
2. **B2. Bandingkan model parkiran:** YOLO bawaan (4 kelas) vs `vehicle_detector.pt` (3 kelas) di `uji_15`; pilih yang lebih tepat dan catat hasil ukurnya.
3. **B3. Parkiran P4 lama parkir dan P6 kendaraan menghalangi jalan** (diam di zona larangan ≥ 2 menit).
4. Plat nomor tidak dibaca.

### 5.2 Menunggu data dari C

1. D3–D5 diuji ulang dengan rekaman dapur Baba Bistro (A7) dan model piring dapur dari A.
2. D6 piring kotor, D9 asap; P7 parkiran malam: video dulu.
3. Parkiran Baba Bistro: menunggu rekaman.

---

## 6. C (Fajar): data

1. **C1. Rekaman Baba Bistro yang belum ada (prioritas):** dapur A7, depan A14, parkiran (kalau ada), hari kerja 15 Juli. Format sama seperti `CCTV_BabaBistro` (klip DVR, nama file berisi jam).
2. C2. Label di Roboflow workspace **RCIS** project **Baba Bistro**: meja, piring (`plate_food`), pelayan (`waiter`). Pelayan Baba Bistro: kaos putih kerah biru muda + celana gelap + apron hijau tua, atau polo biru kerah putih.
3. C3. Kalau rekaman asli dapur/parkiran tidak didapat: video YouTube boleh, **hanya untuk dapur dan parkiran**. Ruang makan wajib rekaman Baba Bistro.
4. C4. Foto lansia dari sudut CCTV (untuk model usia).

Cara menyerahkan: video lewat Google Drive (catat sumber dan izin), label lewat Roboflow tim; kabari A nama project dan versinya.

---

## 7. Urutan kerja

1. Sekarang: A mengerjakan A8–A9, B mengerjakan B1–B3 di branch, C mengerjakan C1–C2. Berjalan bersamaan.
2. B selesai satu tugas → PR → A memeriksa → merge atau daftar perbaikan (bagian 1 nomor 3).
3. Data C datang → satu kali training gabungan (A10 + A11, model dapur) → uji di klip Baba Bistro.

---

## 8. Tugas dianggap selesai jika

1. Test baru ditulis dulu dan sempat gagal, lalu lulus.
2. Semua test lama tetap lulus:
   1. `PYTHONPATH=src .venv/bin/python -m pytest -p no:cacheprovider -o addopts="" -q`
   2. `cd dashboard && php artisan test`
3. Diuji dengan video yang ada, dan hasilnya dicocokkan dengan isi video (tulis angkanya di PR).
4. Status fitur di `FITUR.md` diperbarui, dan hasilnya dicatat di `DOKUMENTATION.md`.
