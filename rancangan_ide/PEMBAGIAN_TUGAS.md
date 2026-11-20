# Pembagian tugas (2 orang)

Pembagian kerja RCIS untuk 2 orang, dibagi per lokasi. Diperbarui 20 November 2026. Masing-masing boleh memakai AI agent, dan agent hanya mengerjakan lokasi pemiliknya.

AI agent: baca `CLAUDE.md` (folder utama) dulu, lalu `RANCANGAN.md` bagian 6 (kontrak bersama), lalu bagian pemilikmu di bawah.

1. Orang A memegang **ruang makan**, termasuk fondasi bersama (pilih fitur, banyak lokasi, database).
2. Orang B memegang **dapur** dan **parkiran**.

Semua fitur di satu lokasi dikerjakan oleh pemilik lokasi itu, dari logika mesin sampai tampilan web dan Telegram. Pembagian boleh ditukar.

---

## 1. Aturan kerja berdua

1. Semua aturan `CLAUDE.md` (folder utama) berlaku:
    - tidak ada training di Mac;
    - privasi;
    - isi `.env` rahasia;
    - logika baru wajib punya test (TDD);
    - ubah skema di 3 tempat;
    - commit tanpa `Co-Authored-By` dan tanpa `--no-verify`.
2. Satu branch per orang: `fitur/ruang-makan` (A) dan `fitur/dapur-parkiran` (B). Jangan langsung di `main`.
3. Ubah hanya file milik sendiri (bagian 4 dan 5). Perlu mengubah file orang lain? Minta ke pemiliknya.
4. Ikuti kontrak bersama di `RANCANGAN.md` bagian 6.
5. Test otomatis tidak boleh memakai database `rcis` asli. Pakai `tests/memdb.py` atau MariaDB sementara.
6. Tulis hasil harian di `DOKUMENTATION.md` (folder utama).
7. Repo belum ada di remote. Orang A memilih remote (misalnya GitHub privat). Jangan push `.env`.

---

## 2. Sudah selesai (jangan dikerjakan ulang)

Bug di bagian ini dilaporkan ke Orang A, tidak ditulis ulang.

1. Mesin: deteksi orang YOLO11s CoreML, pelacakan BYTETracker, detektor restoran (meja, piring berisi makanan, pelayan).
2. Ruang makan: R1, R2, R4–R10, plus data R11 dan R12 (disembunyikan).
3. Paket dasar: U1–U8.
4. Dashboard Laravel: Beranda (papan tugas, angka, tab CCTV 1/2, denah), Laporan, Akun.
5. Bot Telegram: perintah, peringatan makanan telat dan mesin offline, rekap 17:30.
6. Penyimpanan MySQL dengan antrian, backup tiap jam, dan penghapusan data lama.
7. Demo satu perintah: `bash scripts/uji.sh` (kamera) atau `bash scripts/uji.sh video FILE.mp4` (video).
8. Test: 77 Python + 25 Laravel lulus (20 November 2026).

---

## 3. Data yang sudah ada (20 November 2026)

Semua video di `data/videos/` pendek, jadi hanya cukup untuk uji coba singkat. Putaran tamu penuh (30–60 menit) belum bisa diuji.

1. `uji_05_anuj_sample.mp4`: CCTV asli ruang makan, 848×480, 59 detik. Untuk ruang makan.
2. `uji_04_cafetwin_real_cctv.mp4`: CCTV asli counter kafe, 1280×720, 49 detik. Untuk dapur (pegawai di zona).
3. Parkiran: belum ada video.
4. Foto berlabel dapur: belum ada.

Video lengkap dicari rekan sesuai `NOTULEN.md`.

---

## 4. Orang A: ruang makan

File milik A:

- `src/rcis/analytics.py`, `tests/unit/test_tables.py`, `tests/unit/test_restaurant.py`
- `src/rcis/cli.py`, `src/rcis/pipeline.py`, `src/rcis/storage.py`
- migrasi baru, `dashboard/database/rcis.sql`, `tests/memdb.py`
- halaman Pilih Fitur, Beranda, dan Laporan di dashboard

### 4.1 Dikerjakan sekarang (data sudah cukup)

1. A1. Fondasi banyak lokasi (sedang, paling awal)
    - Tambah `--location`, `live_status` per lokasi, dan tabel `features`, `kitchen_plates`, `vehicle_events` sesuai kontrak.
    - Halaman "Pilih Fitur" untuk admin: centang kode fitur per lokasi.
    - Tab web tampil sesuai lokasi yang aktif.
    - Selesai jika semua test lulus dan `bash scripts/uji.sh video data/videos/uji_05_anuj_sample.mp4` masih jalan seperti sekarang.
    - Orang B memakai hasil A1 untuk menyambungkan dapur dan parkiran.
2. A2. Tamu belum disapa (R13)
    - Tamu duduk, lalu dihitung waktu sampai pelayan datang ke meja itu.
    - Lewat 5 menit = masuk papan tugas dan Telegram.
3. A3. Meja belum dibersihkan (R14)
    - Tamu pergi, lalu dihitung waktu sampai staf datang dan piring hilang.
    - Lewat 10 menit = masuk papan tugas dan Telegram.
4. A4. Restoran penuh (R18) dan ruang makan tanpa pelayan (R19)
    - Penuh = semua meja terisi. Tanpa pelayan = ada tamu, tapi tidak ada staf 5 menit atau lebih.

Setiap aturan wajib punya test dengan deteksi buatan (contoh: `tests/unit/test_tables.py`). Video `uji_05` hanya untuk cek singkat.

### 4.2 Menunggu data

1. R15 cek pagi: perlu video pagi sebelum buka.
2. R16, R17 antrean dan tamu batal masuk: perlu video saat penuh.
3. R21 antrean kasir: perlu video kasir.
4. Uji R13 dan R14 di video panjang: perlu video ruang makan 1 jam.
5. R20 dan R22–R27: nanti, sebagian butuh data beberapa minggu.
6. R28–R30 usia dan jenis kelamin per kunjungan: perlu model usia (training di Colab) dan uji model jenis kelamin di kamera. R31 perlu data kasir/POS.

---

## 5. Orang B: dapur dan parkiran

File milik B:

- `src/rcis/kitchen.py`, `tests/unit/test_kitchen.py`
- `src/rcis/parking.py`, `tests/unit/test_parking.py`
- tab dapur dan tab parkiran di dashboard
- `colab/train_kitchen_detector.ipynb`

### 5.1 Dikerjakan sekarang (data sudah cukup)

1. B1. Dapur tanpa training: D1 dan D2
    - Modul `src/rcis/kitchen.py`: hitung orang di zona dapur.
    - Dapur kosong di jam buka = peringatan Telegram.
    - Uji dengan deteksi buatan di test, lalu dengan `uji_04_cafetwin_real_cctv.mp4`.
2. B2. Logika parkiran: P1, P2, P4, P6
    - Modul `src/rcis/parking.py`. Kendaraan dideteksi dengan YOLO yang sudah ada: `target_classes` `[2, 3, 5, 7]`.
    - P1: kendaraan melintasi garis masuk/keluar, dicatat dengan jenisnya.
    - P2: slot terisi kalau kendaraan diam di zona slot 30 detik atau lebih.
    - P4: lama parkir, dari slot terisi sampai kosong.
    - P6: kendaraan diam di zona larangan 2 menit atau lebih.
    - Uji hanya dengan deteksi buatan di test, karena video parkiran belum ada. Plat nomor tidak dibaca.
3. B3. Sambungkan ke mesin (setelah A1)
    - `--location dapur` dan `--location parkiran`.
    - Hasil ditulis ke `kitchen_plates`, `vehicle_events`, dan `live_status`.
4. B4. Tab dapur dan tab parkiran di web
    - Dapur: jumlah pegawai sekarang, tanda dapur kosong.
    - Parkiran: slot kosong sekarang, kendaraan per jam, rata-rata lama parkir.
    - P3 parkir penuh dan P5 tamu baru tiba = pesan Telegram.

### 5.2 Menunggu data

1. D3–D5 piring di meja saji: perlu video meja saji dari atas, lalu foto berlabel dan training di Colab (user yang menjalankan).
    - Aturan: piring di zona 3 detik atau lebih = siap; hilang 3 detik atau kurang = tertutup badan pegawai, bukan diambil.
2. D6 piring kotor dan D9 asap: perlu video dan training.
3. D7 dan D8 tablet dapur: perlu keputusan restoran memakai tablet.
4. Uji parkiran di video: perlu video parkiran 1 jam.
5. P7 parkiran malam: perlu video malam.

---

## 6. Batas versi pertama

Versi pertama dianggap selesai kalau bagian 4.1 dan 5.1 selesai:

1. Admin bisa memilih fitur per lokasi, dan web hanya menampilkan yang dipilih.
2. Ruang makan punya peringatan disapa, meja kotor, penuh, dan tanpa pelayan.
3. Dapur menghitung pegawai dan memberi tanda dapur kosong.
4. Parkiran menghitung kendaraan dan slot, tapi baru diuji dengan test (belum ada video).

Pekerjaan di 4.2 dan 5.2 dimulai setelah video dari `NOTULEN.md` datang.

---

## 7. Urutan kerja

1. Tahap 0, berdua: pilih fitur dari `FITUR.md`, kirim `NOTULEN.md` ke pengumpul video, setujui kontrak, siapkan remote dan branch.
2. A1 (A) bersamaan dengan B1 dan B2 (B).
3. A2–A4 (A) bersamaan dengan B3 dan B4 (B).
4. Uji gabungan: tiga lokasi berjalan bersama.
5. Video datang: kerjakan 4.2 dan 5.2.

---

## 8. Tugas dianggap selesai jika

1. Test baru ditulis dulu dan sempat gagal, lalu lulus.
2. Semua test lama tetap lulus:
    - `PYTHONPATH=src .venv/bin/python -m pytest -p no:cacheprovider -o addopts="" -q`
    - `cd dashboard && php artisan test`
3. Diuji dengan video yang ada, dan hasilnya dicocokkan dengan isi video.
4. Status fitur di `FITUR.md` diperbarui, dan hasilnya dicatat di `DOKUMENTATION.md` (folder utama).
