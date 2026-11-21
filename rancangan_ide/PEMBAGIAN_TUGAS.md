# Pembagian tugas (3 orang)

Pembagian kerja RCIS untuk 3 orang. Diperbarui 21 November 2026. Masing-masing boleh memakai AI agent, dan agent hanya mengerjakan bagian pemiliknya.

AI agent: baca `CLAUDE.md` (folder utama) dulu, lalu `PILIH_FITUR_CCTV.md` dan `RANCANGAN.md` bagian 6 (kontrak bersama), lalu bagian pemilikmu di bawah.

1. Orang A (build): **ruang makan**, termasuk fondasi bersama (pengaturan per CCTV, database, mesin, tab web).
2. Orang B (build): **dapur** dan **parkiran**.
3. Orang C (data): **mencari dan menyiapkan data**: video, foto berlabel, dataset. Tidak menulis kode.

Lokasi untuk tim build sementara dibagi dua (A: ruang makan, B: dapur + parkiran). Semua fitur di satu lokasi dikerjakan pemilik lokasi itu, dari logika mesin sampai tampilan web dan Telegram. Pembagian boleh ditukar.

---

## 1. Aturan kerja

1. Semua aturan `CLAUDE.md` (folder utama) berlaku:
    - tidak ada training di Mac (training lewat notebook `colab/`, di Colab atau Kaggle);
    - privasi;
    - isi `.env` rahasia;
    - logika baru wajib punya test (TDD);
    - ubah skema di 3 tempat;
    - commit tanpa `Co-Authored-By` dan tanpa `--no-verify`.
2. Repo: GitHub `agusrisky-27/bardi-cctv`. Satu branch per orang build: `fitur/ruang-makan` (A) dan `fitur/dapur-parkiran` (B). Jangan langsung di `main`. Jangan push `.env`.
3. Ubah hanya file milik sendiri (bagian 5 dan 6). Perlu mengubah file orang lain? Minta ke pemiliknya.
4. Ikuti kontrak di `PILIH_FITUR_CCTV.md` dan `RANCANGAN.md` bagian 6.
5. Test otomatis tidak boleh memakai database `rcis` asli. Pakai `tests/memdb.py` atau MariaDB sementara.
6. Tulis hasil harian di `DOKUMENTATION.md` (folder utama).
7. Data dari C diserahkan lewat Google Drive atau Roboflow (lihat bagian 7), bukan lewat git. Video tidak masuk git.

---

## 2. Sudah selesai (jangan dikerjakan ulang)

Bug di bagian ini dilaporkan ke Orang A, tidak ditulis ulang.

1. Mesin: deteksi orang YOLO11s CoreML, pelacakan BYTETracker, detektor restoran (meja, piring berisi makanan, pelayan), gender.
2. Ruang makan: R1, R2, R4–R10, plus data R11 dan R12.
3. Paket dasar: U1–U8.
4. Dashboard Laravel: Beranda, Laporan, Akun.
5. Bot Telegram: perintah, peringatan makanan telat dan mesin offline, rekap 17:30.
6. Penyimpanan MySQL dengan antrian, backup tiap jam, dan penghapusan data lama.
7. **Fondasi per CCTV (A1, 20–21 Nov):** tabel `cameras`, tab per CCTV di Beranda, form lokasi + centang fitur, `/live?cam=N`, mesin `--camera N` (alamat kamera `RCIS_RTSP_URL_N`, port 8000+N−1, model yang tidak dicentang dimatikan, dapur/parkiran hanya menulis angka live). Detail: `PILIH_FITUR_CCTV.md`.
8. **Dapur D1:** jumlah pegawai di dapur tampil di Beranda.
9. **Parkiran P8:** CCTV parkiran mendeteksi kendaraan (YOLO bawaan atau model kendaraan kita) dan menghitung motor, mobil, bus/truk.
10. Demo satu perintah: `bash scripts/uji.sh demo` (3 CCTV dari video). Diuji 21 Nov: CCTV 1 mengenali 7 meja, CCTV 2 menghitung 2 pegawai, CCTV 3 menghitung 4 motor. Sisa proses: `bash scripts/bersihkan.sh`.
11. Model hasil training: restoran (dipakai), gender 81% (dipakai), status meja (lemah di kamera kita), usia (anak/dewasa bagus, lansia gagal), kendaraan (bagus dari atas). Lihat `DATA_TRAINING.md`.
12. Test: 86 Python + 30 Laravel lulus (21 November 2026).

---

## 3. Data yang sudah ada (21 November 2026)

1. Ruang makan: `uji_12_jane_restoran.mp4` (10 menit, ramai, 8 meja terbaca), `uji_05_anuj_sample.mp4` (59 detik).
2. Dapur: `uji_13_dapur_restoran.mp4` (2 menit, dapur restoran asli).
3. Parkiran: `uji_15_parkir_motor.mp4` (28 menit, parkiran motor asli).
4. Video YouTube hanya untuk uji internal. Daftar dan sumber: `DATA_TRAINING.md` bagian 3.
5. Belum ada: video dari restoran sungguhan, meja saji dapur dari atas, foto berlabel dapur, foto lansia.

---

## 4. Batas versi pertama

Versi pertama dianggap selesai kalau bagian 5.1 dan 6.1 selesai:

1. Admin memilih lokasi dan fitur per CCTV, dan web hanya menampilkan yang dipilih. ✅
2. Ruang makan punya peringatan disapa, meja kotor, penuh, tanpa pelayan, dan kelompok usia.
3. Dapur menghitung pegawai ✅ dan memberi tanda dapur kosong.
4. Parkiran menghitung kendaraan ✅, kendaraan masuk/keluar per jam, dan slot terisi.

Pekerjaan "menunggu data" dimulai setelah data dari Orang C datang.

---

## 5. Orang A: ruang makan + fondasi

File milik A:

- `src/rcis/analytics.py`, `src/rcis/camera.py`, `src/rcis/cli.py`, `src/rcis/pipeline.py`, `src/rcis/storage.py`, `src/rcis/gender.py`
- `tests/unit/test_tables.py`, `tests/unit/test_restaurant.py`, `tests/unit/test_camera.py`
- migrasi baru, `dashboard/database/rcis.sql`, `tests/memdb.py`
- Beranda (tab ruang makan, form pengaturan CCTV), Laporan, `dashboard/config/rcis.php`

### 5.1 Dikerjakan sekarang (data sudah cukup)

1. A2. Tamu belum disapa (R13)
    - Tamu duduk, lalu dihitung waktu sampai pelayan datang ke meja itu.
    - Lewat 5 menit = masuk papan tugas dan Telegram.
2. A3. Meja belum dibersihkan (R14)
    - Tamu pergi, lalu dihitung waktu sampai staf datang dan piring hilang.
    - Lewat 10 menit = masuk papan tugas dan Telegram.
3. A4. Restoran penuh (R18) dan ruang makan tanpa pelayan (R19)
    - Penuh = semua meja terisi. Tanpa pelayan = ada tamu, tapi tidak ada staf 5 menit atau lebih.
4. A5. Kelompok usia (R28): sambungkan `models/age_classifier.pt` seperti model gender (voting per orang), simpan per kunjungan, tampilkan di Laporan. Sementara hanya anak dan dewasa; lansia menunggu data dari C.
5. A6. Laporan per CCTV: tambah nomor CCTV di tabel kunjungan dan sesi meja, supaya Laporan bisa dipilih per CCTV.
6. A7. Bot Telegram membaca semua CCTV (`/status` per CCTV), bukan hanya CCTV 1.

Setiap aturan wajib punya test dengan deteksi buatan (contoh: `tests/unit/test_tables.py`). Cek di video `uji_12`.

### 5.2 Menunggu data dari C

1. R15 cek pagi: video pagi sebelum buka.
2. R16, R17 antrean dan tamu batal masuk: video saat penuh.
3. R21 antrean kasir: video kasir.
4. Uji R13 dan R14 di video panjang: video ruang makan 1 jam dari restoran sungguhan.
5. Lansia di model usia: foto lansia dari CCTV (C), lalu training ulang.
6. Model status meja yang cocok dengan kamera kita: frame ruang makan berlabel meja kotor/bersih (C), lalu training ulang.

---

## 6. Orang B: dapur + parkiran

File milik B:

- `src/rcis/kitchen.py`, `tests/unit/test_kitchen.py` (baru)
- `src/rcis/parking.py`, `tests/unit/test_parking.py` (baru)
- bagian dapur dan parkiran di Beranda (`dashboard.blade.php`, kode `D*` dan `P*` di `config/rcis.php`)
- `colab/train_kitchen_and_table_state.ipynb` (`MODEL = "dapur"` dan `"parkir"`)

Titik awal yang sudah ada: CCTV dapur/parkiran sudah jalan lewat `--camera N`, menulis `live_status` baris N, dan tabnya sudah ada. Model kendaraan: `models/vehicle_detector.pt` (pakai lewat `parking_model_path` untuk kamera tinggi).

### 6.1 Dikerjakan sekarang (data sudah cukup)

1. B1. Dapur kosong di jam buka (D2): tidak ada orang di CCTV dapur 5 menit atau lebih di jam buka = peringatan Telegram dan tanda di tab dapur. Uji di `uji_13`.
2. B2. Parkiran P1: kendaraan melintasi garis masuk/keluar, dicatat dengan jenisnya per jam. Tabel baru `vehicle_events` (kontrak `RANCANGAN.md` bagian 6). Uji di `uji_15`.
3. B3. Parkiran P2 + P3: slot digambar sekali; slot terisi kalau kendaraan diam di slot 30 detik atau lebih. Semua slot terisi = Telegram "parkir penuh".
4. B4. Parkiran P4 lama parkir dan P6 kendaraan menghalangi jalan (diam di zona larangan 2 menit atau lebih).
5. Plat nomor tidak dibaca.

### 6.2 Menunggu data dari C

1. D3–D5 piring di meja saji: video meja saji dari atas, lalu foto berlabel (C) dan training di Colab.
    - Aturan: piring di zona 3 detik atau lebih = siap; hilang 3 detik atau kurang = tertutup badan pegawai, bukan diambil.
2. D6 piring kotor dan D9 asap: video dan training.
3. D7 dan D8 tablet dapur: perlu keputusan restoran memakai tablet.
4. P7 parkiran malam: video malam.
5. Model kendaraan untuk kamera gerbang dekat: foto motor dari sudut gerbang (C).

---

## 7. Orang C: data

Panduan lengkap apa yang dicari ada di `NOTULEN.md`. Dataset yang sudah dicek ada di `DATA_TRAINING.md`. Urutan prioritas:

1. C1. Video dari restoran sungguhan (paling penting): ruang makan 1 jam, dapur 30 menit, parkiran 1 jam (kalau ada). Syarat video dan izin: `NOTULEN.md` bagian 2–3.
2. C2. Video meja saji dapur dari atas (untuk D3–D5), lalu beri label piring di Roboflow project `rcis-dapur`.
3. C3. Foto lansia dari sudut CCTV (minimal 500 potongan orang), untuk memperbaiki model usia.
4. C4. Label meja di dataset "AI Smart Restaurant Surveillance" (fork di Roboflow, `DATA_TRAINING.md` bagian 2.1), supaya bisa digabung ke model restoran.
5. C5. Frame ruang makan berlabel meja kotor/bersih/terisi dari video restoran sungguhan, untuk model status meja.

Cara menyerahkan:

1. Video: Google Drive folder bersama, nama file `lokasi_restoran_tanggal.mp4`, catat sumber dan izinnya.
2. Foto berlabel: Roboflow workspace tim, beri tahu A atau B nama project dan versinya.
3. Tulis yang sudah dikirim di `DOKUMENTATION.md` (atau kirim ke A untuk dicatat).

---

## 8. Urutan kerja

1. Sekarang: A mengerjakan 5.1, B mengerjakan 6.1, C mengerjakan C1–C3. Ketiganya berjalan bersamaan.
2. Data C datang: A dan B mengerjakan 5.2 dan 6.2, training di Colab/Kaggle.
3. Uji gabungan: `bash scripts/uji.sh demo` lalu video restoran sungguhan.

---

## 9. Tugas build dianggap selesai jika

1. Test baru ditulis dulu dan sempat gagal, lalu lulus.
2. Semua test lama tetap lulus:
    - `PYTHONPATH=src .venv/bin/python -m pytest -p no:cacheprovider -o addopts="" -q`
    - `cd dashboard && php artisan test`
3. Diuji dengan video yang ada, dan hasilnya dicocokkan dengan isi video.
4. Status fitur di `FITUR.md` diperbarui, dan hasilnya dicatat di `DOKUMENTATION.md` (folder utama).
