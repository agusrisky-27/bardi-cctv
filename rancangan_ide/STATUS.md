# Status dan target RCIS (per 16 Desember 2026)

Satu file untuk posisi project (apa yang sudah jadi, buktinya, apa yang belum) dan target sampai 31 Desember. Gabungan `STATUS_PROJECT.md` dan `TARGET_DESEMBER.md` (16 Des). Untuk tim, mentor, dan AI agent (Claude, agy) yang melanjutkan. Detail harian ada di `DOKUMENTATION.md`; daftar semua kode fitur di `rancangan_ide/FITUR.md`; daftar kerja agen ada di `rancangan_ide/PEKERJAAN.md`.

## 1. Ringkasan

RCIS (*Restaurant CCTV Intelligence System*) mengubah video CCTV restoran menjadi angka dan peringatan untuk pemilik/manajer: orang di dalam, meja kosong/terisi, lama duduk, ukuran rombongan, waktu makanan datang, pelayan ada atau tidak, dapur, dan parkiran. Semua berjalan lokal (mesin Python di MacBook Air M4, dashboard Laravel + MySQL, bot Telegram), tanpa cloud dan tanpa pengenalan wajah.

1. **Repo**: GitHub `agusrisky-27/bardi-cctv`, **public**, branch `main`, 160+ commit, lisensi AGPL-3.0. Tim 4 orang (16 Des): Risky ruang makan + fondasi + model, Ryan dapur (belum pasti) + parkiran bersama Atha, Fajar kumpul data (`rancangan_ide/PEMBAGIAN_TUGAS.md`). PR #11 Ryan di-merge 2 Des
2. **Test**: 220 test Python + 76 test Laravel (496 assertion) lulus (14 Des)
3. **Model terpasang**: Model restoran **v7** (CoreML, cadangan v4), model staf `staff_classifier` (`.pt` + CoreML 128 FP16, 6 Des), YOLO11s orang (CoreML), gender + usia (CoreML), YOLO11n-pose (R15), kendaraan (opsional)
4. **Dataset terbaru**: Roboflow `object-direction-4hzkg` **versi 7** (7.454 gambar), sudah ditraining; dataset v8 sedang disiapkan (menunggu labeling)
5. **Demo**: `bash scripts/uji.sh demo` (Mac) / `python scripts/demo.py` (Windows), database `rcis_demo`; `RCIS_DEMO_KEEP=1` = data demo lama tidak dikosongkan (dipakai saat presentasi 4 Des)
6. **Issue terbuka**: 6 (#1–#5, #8), lihat bagian 7

## 2. Arsitektur singkat

```
CCTV (RTSP) / video demo
   -> mesin Python per CCTV (src/rcis): YOLO orang + ByteTrack -> detektor restoran (meja/piring/pelayan)
      -> analitik (duduk, sesi meja, makanan, staf, dapur, parkiran) -> MySQL (rcis / rcis_demo)
      -> web kecil port 8000+N-1: video live + foto alert (link bertanda HMAC)
   -> dashboard Laravel (port 8080): Beranda, Laporan, Peringatan, Akun
   -> bot Telegram (php artisan rcis:bot): perintah + peringatan otomatis + rekap harian 17:30
```

1. Satu proses mesin per CCTV (`--camera N`). Lokasi (ruang makan/dapur/parkiran) dan fitur dipilih per CCTV di dashboard (tabel `cameras`).
2. Fitur yang belum terbukti 80–100% benar diberi `'ready' => false` di `dashboard/config/rcis.php`: tetap terlihat di form sebagai "Sedang dikembangkan", tidak tampil di Beranda/Laporan/Telegram.
3. Privasi: tanpa face recognition, potongan gambar orang tidak disimpan, foto alert diburamkan. Sejak 20 Nov gender dan kelompok usia boleh ditebak per kunjungan (keputusan Risky + mentor).

## 3. Fitur saat ini (sumber: `dashboard/config/rcis.php`)

### Ruang makan

1. **R1**: Pengunjung hari ini (semua yang masuk, reset 00:00)
   1. Tampil di: Beranda; Laporan kartu "Pengunjung datang"
   2. Status: Siap
   3. Bukti / catatan: Perkiraan dari `visits` karena garis pintu belum digambar (issue #8)
2. **R2**: Orang di dalam sekarang
   1. Tampil di: Beranda
   2. Status: Siap
   3. Bukti / catatan: Dipakai di demo; akurasi belum diukur
3. **R4**: Meja kosong/terisi (denah nyata, jumlah orang per meja)
   1. Tampil di: Beranda
   2. Status: Siap
   3. Bukti / catatan: Model v4 mengenali 8–9 meja di kamera A5 Baba Bistro
4. **R6**: Waktu tunggu makanan + papan tugas
   1. Tampil di: Beranda, Laporan
   2. Status: Siap (dibuka agy 1 Des)
   3. Bukti / catatan: Piring terdeteksi 63/89 (71%) di A5 15 Jul, 35 deteksi salah (issue #1). Deteksi piring di potongan meja yang menunggu makanan (T3.3, `345158d`) sudah ada kodenya, tetapi **mati bawaan** (`models.table_crop_max: 0`) sampai panas Mac dan M4 diukur.
5. **R7**: Lama duduk
   1. Tampil di: Laporan
   2. Status: Siap
   3. Bukti / catatan: Belum dibandingkan dengan hitungan manual
6. **R11**: Ukuran rombongan (sendiri / berdua / rombongan 3+)
   1. Tampil di: Laporan
   2. Status: Siap
   3. Bukti / catatan: Belum dibandingkan dengan catatan pesanan restoran
7. **R18**: Telegram: ruang makan penuh (semua meja terisi ≥ 2 menit, per CCTV, nama CCTV)
   1. Tampil di: Telegram
   2. Status: Siap
   3. Bukti / catatan: Test kode lulus; hanya menghitung meja yang terbaca model
8. **R19**: Telegram: tanpa pelayan ≥ 5 menit saat ada tamu duduk (per CCTV; barista bar tidak dihitung)
   1. Tampil di: Telegram
   2. Status: Siap
   3. Bukti / catatan: Bergantung pengenalan pelayan (issue #3)
9. **R28**: Jenis kelamin + usia (anak/dewasa)
   1. Tampil di: Laporan
   2. Status: Siap (dibuka agy 1 Des)
   3. Bukti / catatan: 150 orang: gender ditebak 36%, benar 84%; usia benar 88%, **anak 0/7** (issue #2). Sejak 6 Des (`a35a571`), dihitung **per sesi meja** (bukan per kunjungan) melalui kolom `table_sessions.composition` (JSON hitungan saat meja paling penuh; staf tidak dihitung; tamu bolak-balik tidak dobel), dan Laporan/PDF/Excel sudah memakai angka ini. Migrasi `2026_12_06_000000_table_session_composition` belum dijalankan di database asli `rcis` (perlu backup + `php artisan migrate`).
10. **R14**: Lama meja dibersihkan
   1. Tampil di: –
   2. Status: Sedang dikembangkan
   3. Bukti / catatan: Menunggu data
11. **R15**: Bersih meja sesuai jadwal + foto bukti
   1. Tampil di: –
   2. Status: Sedang dikembangkan
   3. Bukti / catatan: Belum ada rekaman bersih-bersih asli
12. **R24**: Skor layanan
   1. Tampil di: –
   2. Status: **Dihapus 2 Des**
   3. Bukti / catatan: Diganti kartu "Pengunjung datang" (keputusan Risky)
13. **R13**: Tamu belum disapa
   1. Tampil di: –
   2. Status: **Dihapus 2 Des**
   3. Bukti / catatan: Arti "disapa" ambigu dari kamera (keputusan Risky)

### Dapur

1. **D1**: Pegawai di dapur sekarang
   1. Status: Siap
   2. Bukti: Benar 38/40 cuplikan (95%) di `uji_18`
2. **D2**: Dapur kosong di jam buka
   1. Status: Siap
   2. Bukti: Kosong terdeteksi 2/2
3. **D11**: Jam dapur paling sibuk
   1. Status: Siap (3 Des)
4. **D12**: Orang di dapur di luar jam buka
   1. Status: Siap (6 Des)
   2. Bukti: Test `test_after_hours_people_alert_can_be_switched_off`, `test_kitchen_after_hours_alert_follows_d12`; belum diuji di kamera dapur asli
5. **D13**: Beban dapur per jam (pelanggan duduk ÷ pegawai dapur)
   1. Status: Siap (6 Des)
   2. Bukti: Test `test_kitchen_load_per_hour_counts_seated_guests_of_every_dining_cctv`; bermakna hanya bila ruang makan dan dapur di restoran yang sama

D3/D4/D5 (piring di meja saji) dihapus 6 Des (keputusan Risky): arsip `~/Documents/RANCANGAN_RCIS/FITUR_DIHAPUS.md`.

### Parkiran

1. **P8**: Kendaraan sekarang (motor/mobil/bus-truk)
   1. Status: Siap
   2. Bukti: Hanya demo video YouTube Jepang
2. **P1**: Masuk/keluar per jam lewat garis gerbang
   1. Status: Siap
   2. Bukti: Hanya demo; garis gerbang digambar per kamera
3. **P2**: Slot parkir terisi/kosong
   1. Status: Disembunyikan
   2. Bukti: Kotak slot membingungkan (26 Nov); dengan sudut kamera seperti video demo sangat sulit, dipertimbangkan lagi saat ada kamera parkiran asli (2 Des)
4. **P3**: Peringatan parkir penuh
   1. Status: Disembunyikan
   2. Bukti: Ikut P2

### Umum

1. Laporan: perbandingan dengan periode sebelumnya (U9), grafik pelanggan duduk per jam, log per jam, meja + riwayat, "Yang perlu diketahui".
2. Unduh Excel (CSV, hanya fitur yang dicentang + siap) dan Simpan PDF (dokumen bertabel).
3. Menu **Peringatan**: riwayat alert 30 hari, saring rentang/CCTV/jenis, foto buram dibuka sebagai pop-up.
4. Bot Telegram: `/status /tugas /rekap /meja N /diam N /bersih /bantuan` serta `/status N` dan `/rekap N` per CCTV (`698f100`, 6 Des); mesin offline > 5 menit; rekap harian 22:30.
5. Tombol admin "Kenali ulang meja" (kalibrasi cepat), tambah/ubah CCTV dari dashboard, akun admin/petugas.

## 4. Model dan data

1. **Restoran (meja/piring/pelayan) **v7****: `models/restaurant_detector.mlpackage` (+ `.pt`)
   1. Hasil: Kaggle: P 0,929, R 0,920, mAP50 0,943. Mac, 164 gambar A5 15 Jul: mAP50 0,903 (v4 0,891); piring 0,784 (v4 0,756)
   2. Status: **Terpasang 3 Des**
2. **Restoran v4**: `models/backup/restaurant_detector_kaggle_v4_2026-11-26.*`
   1. Hasil: P 0,944, R 0,906, mAP50 0,944
   2. Status: Cadangan
3. **Orang**: `models/yolo11s.mlpackage`
   1. Hasil: bawaan COCO
   2. Status: Terpasang
4. **Gender / usia**: `gender_classifier.mlpackage`, `age_classifier.mlpackage`
   1. Hasil: lihat R28
   2. Status: Terpasang
5. **Makanan terpisah**: `models/food_detector.pt`
   1. Hasil: mAP50 0,738 vs `plate_food` v4 0,756
   2. Status: **Tidak dipakai** (tidak lebih baik)
6. **Dapur**: `kitchen_detector`
   1. Hasil: –
   2. Status: Notebook siap (`MODEL="dapur"`), belum ada data dapur
7. **Kendaraan**: `vehicle_detector.pt`
   1. Hasil: mAP50 0,969 (validasi); lemah untuk kamera dekat
   2. Status: Opsional, bawaan tetap YOLO COCO
8. **Klasifikasi staf (pelayan vs tamu)**: `models/staff_classifier.pt` + CoreML `models/staff_classifier.mlpackage` (128, FP16)
   1. Hasil: Training awal di Colab (40 epoch): akurasi validasi top-1 0,941. Uji CoreML vs `.pt` di 19 potongan orang A5 12 Jul (di memori): label sama 19/19, selisih P(staf) maks 0,007. Mesin memuat CoreML (opsional: tanpa file = aturan lama persis). Angka per restoran (Baba Bistro / Social Monkey) dan M1/M3 dengan gold set belum diukur.
   2. Status: **Terpasang 6 Des** (siang). Notebook `training/colab/train_staff_classifier.ipynb` dan `training/kaggle/train_staff_classifier_kaggle.ipynb` juga diperbarui untuk potongan per restoran, tamu maksimal 2× staf per restoran, dan validasi kedua Social Monkey (kaos hitam, frame DVR 04:45–05:30 7 Nov dikeluarkan dari training).
9. **Detektor orang khusus CCTV**: `person_detector` (`training/colab/train_person_detector.ipynb` + `_kaggle`)
   1. Hasil: Label guru YOLO11x 1280 + TTA di frame dataset sendiri (tanpa 12 Jul) + kotak `waiter`, murid YOLO11s 960 (`c984b6e`).
   2. Status: **Notebook selesai 6 Des**, menunggu hasil training user.
10. **Alat ukur gold set**: `src/rcis/replay.py`, `scripts/rekam_deteksi.py`, `scripts/lembar_label.py`, `scripts/putar_ulang.py` (`0c52abd`)
   1. Hasil: Uji asap 10–30 frame A5 12 Jul berhasil dengan suhu normal; siap dipakai menghitung skor M1–M7 + Wilson 95%.
   2. Status: **Alat selesai 6 Des**, gold set belum diisi user.

**Dataset restoran (Roboflow, privat):**

1. **v3 (25 Nov)**: 1.424 frame SSD Baba Bistro 4/5/11/15/18 Jul
   1. Catatan: 15 Jul = validasi
2. **v4 (26 Nov)**: v3 + 39 pelayan + 84 piring yang terlewat
   1. Catatan: model terpasang sekarang
3. **v5 (29 Nov)**: v4 + 104 frame 11 Jul dicek manual
   1. Catatan: 4.174 gambar
4. **v6 (2 Des)**: v5 + 1.099 frame Social Monkey
   1. Catatan: **Jangan dipakai**: pelayan ±60%, piring ±35% berlabel
5. **v7 (2 Des)**: v6 dengan label Social Monkey dilengkapi (+163 pelayan, +89 piring)
   1. Catatan: 7.454 gambar (train 7.259, valid 190, test 5); notebook `PIN = 7`

6. **Baba Bistro** (data Fajar, izin pemilik ada): kamera A5 "Floor2-Stair" (ruang bar) dan A16 "Floor2-Back". Rekaman **12 Juli khusus uji/demo**, tidak pernah ditraining.
7. **Social Monkey** (Monkey Forest Ubud, dicari rekan 2 Des): 4 kamera (ch01 bar "Office", ch02 "Floor2", ch03 teras "Ubud Kantin", ch14 "Entrance"), rekaman 7 Nov 2026. Diunggah agy ke `rcis/social-monkey`, dilabel Claude: 6.724 meja (peta per kamera), 595 pelayan (kaos hitam), 498 piring. Jam DVR tertulis 00–07 padahal siang (Dugaan: jam DVR UTC). Izin pemilik belum tercatat.
8. Workspace Roboflow: pribadi `riskynotrisk` (dipakai notebook training, kunci `ROBOFLOW_API_KEY`) dan tim `rcis` (kunci `ROBOFLOW_API_KEY_TIM`). Panduan unggah rekan: `rancangan_ide/DATA.md` bagian 3.

## 5. Keputusan penting (ringkas, terbaru dulu)

1. 2026-12-14: Tim 4 orang, Atha (Unud) memegang parkiran, Ryan dapur saja. Blur video live dibuat (`security.live_blur`) tapi dimatikan selama uji dan demo.
2. 2026-12-12: Gender/usia (R28) turun jadi uji coba; seragam asli hanya penguat model staf, penanda = rompi warna bila restoran setuju; P10 corong depan restoran dibuat (uji coba); LICENSE AGPL-3.0.
1. 2026-12-03: Demo 4 CCTV (1 Baba Bistro, 2 Social Monkey ch14, 3 dapur, 4 parkiran); Laporan per CCTV; D3/D4/P2/P3 tampil sebagai "uji coba"; Laporan dapur D1/D2 dari tabel `kitchen_staff`. Drive tim tidak punya kamera dapur.
2. 2026-12-02: R13 tamu belum disapa dihapus (ambigu); R14/R15 tetap menunggu data; P2/P3 dipertimbangkan ulang sesuai sudut kamera parkiran asli.
3. 2026-12-02: Skor layanan (R24) dihapus; diganti total pengunjung di Laporan. R1 kembali sebagai "Pengunjung hari ini" di Beranda (reset 00:00).
4. 2026-12-02: Label dari tebakan model wajib diaudit sebelum training; v6 dibatalkan karena objek yang tidak ditebak model jadi tanpa label (contoh negatif palsu).
5. 2026-12-02: Video demo/uji Social Monkey lewat Drive `deteksi` (privat), bukan git; data wajah tidak pernah ke repo public.
6. 2026-12-02: Data rekan masuk Roboflow lewat agen (agy) di laptop rekan, bukan lewat Mac (Mac tidak panas, tidak ada salinan ganda).
7. 2026-12-01: Fitur ruang makan diringkas: R18/R19 per CCTV dengan nama CCTV; R13 dan bersih meja ditunda sampai ada data.
8. 2026-12-01: Model makanan terpisah dicoba, tidak dipasang (tidak lebih baik).
9. 2026-11-28: "Pelanggan" = orang yang duduk di meja ≥ 20 dtk dan bukan pelayan; kategori sendiri/berdua/rombongan 3+.
10. 2026-11-27: Dashboard hanya menampilkan fitur yang 80–100% benar.
11. 2026-11-24: Ruang makan hanya memakai rekaman asli restoran (video internet ruang makan dihapus).
12. 2026-11-20: Gender dan usia boleh ditebak per kunjungan; tetap tanpa pengenalan wajah dan tanpa menebak hubungan tamu.
13. 2026-11-16: Project khusus restoran; meja dari model, bukan digambar.

## 6. Cara menjalankan

```bash
cd /Users/agusrisky/Documents/cctv
RCIS_DEMO_KEEP=1 bash scripts/uji.sh demo   # demo 4 CCTV, data rcis_demo dipertahankan (sampai 4 Des)
bash scripts/uji.sh                         # kamera asli, database rcis ASLI
bash scripts/bersihkan.sh                   # matikan sisa proses RCIS (mematikan demo yang sedang jalan!)
PYTHONPATH=src .venv/bin/python -m pytest -p no:cacheprovider -o addopts="" -q
cd dashboard && php artisan test
```

Rekan Windows: `rancangan_ide/MULAI_DI_LAPTOP_BARU.md` (`scripts/ambil_data.py` + `scripts/demo.py`). Dashboard http://localhost:8080. Training hanya lewat notebook `training/` (Kaggle/Colab), tidak pernah di Mac.

## 7. Masalah yang belum beres (issue GitHub)

1. **#1**: Piring/makanan masih lemah dari kamera jauh (R6)
2. **#2**: Akurasi gender/usia belum layak, anak tidak dikenali (R28)
3. **#3**: Tamu bergaun/berbaju gelap masih dikira pelayan (R19 ikut terpengaruh)
4. **#4**: Meja di restoran lain harus dikenali tanpa digambar
5. **#5**: `demo.py` dan `ambil_data.py` belum diuji di Windows
6. **#8**: Garis pintu belum digambar (R1 masih perkiraan)

Ditutup: #6 LICENSE (12 Des), #7 D3/D4 dihapus (6 Des), #9 test kecepatan (6 Des), #10 gender/usia per sesi meja (6 Des).

Lainnya:
1. Laporan dan bot belum memisahkan angka per CCTV di lokasi yang sama (`camera_id` belum difilter di `StatsService`, ekspor, `TelegramBot`).
2. Auto-start belum dipasang; blur video live siap tapi mati selama uji/demo (`security.live_blur`).
3. Label v7 belum sempurna: sebagian piring kecil/tertutup dan staf ch02 di balik kasir masih tanpa label.
4. Rekaman restoran baru dari Fajar (13 Des) belum diterima; uji "sebelum training" menunggu.

## 8. Kekurangan project saat ini

### 8.1 Akurasi belum terbukti

1. Belum ada angka akurasi dari gold set (jawaban manusia). Semua angka sekarang dari validasi training, bukan dari rekaman uji. Alatnya sudah ada (`scripts/rekam_deteksi.py`, `lembar_label.py`, `putar_ulang.py`), labelnya belum.
2. Tamu berbaju gelap/bergaun masih sering dikira pelayan (issue #3). Model staf baru terpasang 6 Des, tetapi belum diukur di rekaman 12 Juli.
3. Tamu di area gelap/jauh sering tidak terdeteksi YOLO bawaan. Model orang khusus CCTV sedang dilatih.
4. Piring dari kamera jauh masih lemah (issue #1); piring yang dibawa pelayan hampir tidak terdeteksi.
5. Jenis kelamin/usia baru tertebak di ±36% orang, anak tidak dikenali (issue #2).
6. Dapur D3/D4 dan parkiran P2/P3 hanya "uji coba": belum ada video meja saji dan parkiran asli restoran (issue #7).
7. Bersih meja R14/R15 belum punya data uji.

### 8.2 Belum siap dipasang di restoran

1. Mini PC belum dipilih. Kode sekarang memakai CoreML (khusus Mac). Mini PC Intel butuh OpenVINO, yang belum ada di kode dan belum diuji kecepatannya.
2. Auto-start belum dipasang (`scripts/autostart.sh` hanya untuk Mac/launchd). Untuk Windows/Linux belum ada.
3. Skrip pasang `scripts/pasang.py` ada sejak 15 Des (database, `.env`, akun admin, cek kamera), belum dicoba di komputer baru.
4. Garis pintu belum pernah digambar di kamera asli, jadi "pengunjung datang" (R1) masih perkiraan (issue #8).
5. Dashboard belum dicoba dari HP (firewall).
6. Belum pernah jalan terus-menerus berhari-hari di restoran sungguhan; uji terlama baru demo dan video.
7. Database asli `rcis` belum dimigrasi ke kolom `composition` (6 Des).
8. `demo.py` dan `ambil_data.py` belum diuji di Windows (issue #5).

### 8.3 Privasi dan hukum

1. Video live: blur kepala sudah ada (`security.live_blur`), tapi dimatikan selama uji dan demo (keputusan Risky 14 Des). Baru dinyalakan saat RCIS dipasarkan. Foto peringatan tetap diburamkan.
2. SELESAI 12 Des: file LICENSE AGPL-3.0. Kalau dijual sebagai kode tertutup, perlu lisensi Enterprise atau ganti YOLO dan tracker.
3. Izin pemilik restoran untuk uji lapangan belum dicatat.

### 8.4 Data dan tim

1. Label dataset v7 belum sempurna (piring kecil/tertutup, staf di balik kasir Social Monkey).
2. Restoran baru yang mejanya tidak dikenali butuh label + training ulang (±1 minggu, cara di `PASANG_DI_RESTORAN.md`).
3. Tim 4 orang sejak 14 Des: Atha memegang parkiran, Ryan dapur saja (`PEMBAGIAN_TUGAS.md`). PR #11 Ryan sudah di-merge 2 Des.
4. Model terbaru (`staff_classifier.pt`, `person_detector.pt`) belum ada di Drive tim.

## 9. Target sampai 31 Desember

Ditulis 6 Des 2026. Tujuan akhir 31 Des: di restoran cukup colok CCTV dan mini PC, mesin menyala sendiri, dashboard dan Telegram jalan. Fitur yang dibuka hanya yang terbukti ≥ 80% benar; sisanya tetap berlabel "uji coba".

Minggu 1 (7–13 Des: angka akurasi dan keputusan) sudah lewat; hasilnya di `DOKUMENTATION.md`.

### Minggu 2 (14–20 Des): siap pasang

1. Kalau mini PC Intel: ekspor model ke OpenVINO, tambah jalurnya di kode (dengan test), ukur kecepatan 2–4 CCTV. Target ≥ 5 FPS per CCTV.
2. Satu skrip pasang: buat database, isi `.env` lewat tanya-jawab, buat akun admin, cek kamera. Sudah: `python scripts/pasang.py` (15 Des).
3. Auto-start saat mini PC hidup + nyala ulang sendiri setelah listrik padam (launchd di Mac, systemd/Task Scheduler di mini PC lain).
4. Dashboard bisa dibuka dari HP di Wi-Fi restoran.
5. Video live diburamkan: kode siap (`security.live_blur: true`), dimatikan sampai RCIS dipasarkan (14 Des).
6. Uji 24 jam tanpa henti, 4 CCTV, di mesin target: catat suhu, RAM, FPS, data masuk.

Selesai jika: mini PC baru dinyalakan → dalam 5 menit dashboard dan Telegram jalan tanpa disentuh.

### Minggu 3 (21–27 Des): uji di restoran asli

1. Pasang di restoran uji (Baba Bistro atau Social Monkey) 3–5 hari.
2. Gambar garis pintu dan zona staf di kamera asli.
3. Cek meja dikenali (≥ 9 dari 10 meja di denah). Kalau tidak: meja gambar sementara (`PASANG_DI_RESTORAN.md` bagian 3).
4. Bandingkan jumlah tamu duduk dengan catatan kasir/pesanan minimal 2 hari.
5. Perbaiki bug yang muncul. Tidak ada fitur baru.
6. Catatan: 25 Des libur Natal, sisakan waktu cadangan.

Selesai jika: sistem jalan ≥ 3 hari berturut-turut tanpa dinyalakan ulang manual, dan selisih tamu duduk vs kasir tercatat.

### Minggu 4 (28–31 Des): kunci dan serah

1. Panduan pasang untuk teknisi (urutan colok, skrip pasang, gambar pintu).
2. Panduan singkat untuk pemilik restoran (Beranda, Laporan, perintah Telegram).
3. File LICENSE sesuai keputusan minggu 1.
4. `STATUS.md` dan `FITUR.md` diperbarui dengan angka akurasi akhir.
5. Semua perubahan di-commit; push bila Risky meminta.

Selesai jika: orang lain bisa memasang dari panduan tanpa bertanya.

## 10. Yang tidak dikejar Desember

Fokus Desember = ruang makan. Dapur dan parkiran TIDAK dihapus: fitur hitung orang/kendaraan tetap jalan apa adanya (dapur D1, D2, D11; parkiran P8, P1, P9, P7) dan cukup dicek sekali di kamera restoran uji bila ada.

1. Parkiran P2/P3, bersih meja R14/R15: tetap "uji coba" sampai ada video asli. Dapur D3/D4 dihapus 6 Des.
2. Jenis kelamin/usia tetap bertanda "perkiraan" kecuali training ulang lulus.
3. Dataset v8 dan training ulang: hanya kalau gold set menunjukkan model sekarang < 80%.
4. POS, HTTPS, akses dari luar restoran.

## 11. Risiko yang bisa menggagalkan target

1. Mini PC Intel terlalu lambat. Cadangan: Mac mini atau laptop untuk restoran pertama.
2. Meja restoran uji tidak dikenali. Cadangan: meja gambar sementara.
3. Izin restoran uji terlambat. Minggu 3 mundur, minggu 4 jadi uji.
4. Model orang/staf tidak lebih baik di gold set. Tetap pakai yang lama, fitur pelayan tetap "uji coba".

## 12. Keputusan 14 Des: dikerjakan saat data baru datang

Data baru = rekaman restoran dari Fajar (1 jam uji dipisah, tidak ikut training). Bagian 12.3 dikerjakan sekarang; yang lain menunggu data itu.

### 12.1 Hitung manual vs sistem

Tujuannya menemukan masalah dari angka, bukan dari dugaan (ID tracker pecah, pelayan dikira tamu, piring terlewat).

1. Pilih potongan rekaman baru 10–15 menit yang ramai: ada tamu datang, duduk, makanan datang, pelayan lewat.
2. Claude menjalankan sistem di potongan itu (`rekam_deteksi.py` sekali, lalu `putar_ulang.py`) dan mencatat per menit: tamu duduk, jumlah orang per meja, jam piring sampai di meja, siapa yang dianggap pelayan.
3. Risky menghitung manual di potongan yang sama, tanpa melihat hasil sistem dulu.
4. Bandingkan per menit. Setiap selisih dicari penyebabnya.
5. Yang diperbaiki hanya penyebab yang terbukti dari perbandingan ini. ReID (BoT-SORT, mengenali ulang orang dari pakaian, tanpa wajah, hanya di memori) baru dicoba kalau ID pecah terbukti membuat angka salah, dan ditanyakan dulu ke Risky karena menyangkut privasi.

### 12.2 Piring

1. Aturan sekarang dipertahankan: piring di meja paling sedikit 3 detik = makanan datang. Piring yang hilang sebentar (sampai 2 detik, misalnya tertutup tangan) tetap dianggap ada.
2. Piring yang dibawa pelayan tidak dikejar, karena waktu makanan dihitung saat piring sampai di meja.
3. Dicek 14 Des dengan rekaman yang ada: gold set 12 Juli tidak punya kejadian makanan, gold set Social Monkey hanya 2 dan keduanya belum tertangkap (0 dari 2). Mengubah toleransi dari 2 ke 5 detik tidak mengubah hasil. Sampelnya terlalu kecil untuk menyetel apa pun, jadi piring diuji ulang di 12.1 (jam piring sampai dicatat manual).

### 12.3 Jenis kelamin dan usia (dikerjakan sekarang)

1. Label uji 28 Nov tidak tersimpan lagi (foto dan label dihapus setelah uji), jadi diukur ulang dengan alat baru.
2. Keputusan Risky 14 Des: label dibuat dari rekaman baru Fajar (bukan 12 Juli), supaya ambang cocok dengan kamera yang dipakai. Rekam 30–40 menit rekaman baru yang ramai dengan `rekam_deteksi.py --demografi`. (Rekaman 12 Juli sudah dibuat, `data/eval/rekaman_12jul_demografi.pkl`, tanpa gambar; boleh dipakai sebagai pembanding.) Yang disimpan hanya peluang gender/usia dan tinggi kotak per orang, tanpa gambar.
3. `lembar_label.py` membuat checklist foto per orang di luar folder project. Risky memilih laki-laki/perempuan dan dewasa/anak per orang, lalu mengunduh YAML-nya. Folder foto dihapus setelah selesai.
4. `uji_gender.py` mencoba 45 kombinasi ambang (tinggi badan minimal, jumlah suara, keyakinan). Dipilih kombinasi yang menebak orang paling banyak dengan tebakan benar paling sedikit 80%, lalu dipasang di `configs/detection.yaml`.
5. Anak (0 dari 7 di uji 28 Nov) tidak bisa diperbaiki dengan ambang. Untuk anak perlu foto anak dari sudut CCTV, lalu training di Colab.

### 12.4 Meja di restoran baru (disetujui 14 Des)

Keputusan lama "meja tidak digambar" diubah sedikit: teknisi memeriksa usulan meja saat pasang. Tiga lapis, dari yang paling cepat:

1. **Saat pasang, sekitar 10 menit per CCTV:** model mencari meja dengan ambang rendah selama beberapa menit. Hasilnya tampil sebagai usulan di editor meja dashboard. Teknisi menghapus yang salah, menarik kotak yang kurang, lalu menyimpan. Tanpa training.
2. **Hari pertama, otomatis:** tempat tamu sering duduk lama dikumpulkan. Kalau di tempat itu belum ada meja, sistem mengusulkan meja baru di editor. Cara ini juga menangkap meja yang dipindah.
3. **Kalau tetap kurang, training cepat:** kamera CCTV diam, jadi kotak meja yang sudah dikonfirmasi bisa langsung menjadi label untuk ratusan frame dari kamera itu. Dataset siap dalam hitungan jam, lalu training sekali di Colab.
4. Diuji di rekaman restoran baru dari Fajar. Target: paling sedikit 9 dari 10 meja benar setelah lapis 1.

### 12.5 PC Windows: yang perlu ditanyakan ke Risky saat PC-nya ada

PC restoran belum dipilih. Untuk Windows, jawaban ini dibutuhkan dulu:

1. Versi Windows (10 atau 11, 64-bit), prosesor (Intel generasi berapa atau AMD), RAM, dan ada kartu grafis NVIDIA atau tidak. Ini menentukan model diubah ke OpenVINO (Intel) atau tetap PyTorch.
2. Boleh memasang Python 3.12, PHP 8.3 atau lebih baru + Composer, dan MySQL (XAMPP Windows) di PC itu.
3. Ada akun administrator, untuk auto-start (Task Scheduler) dan izin firewall.
4. CCTV restoran bisa dijangkau dari PC itu (satu jaringan dengan DVR/NVR, alamat RTSP).
5. Antivirus yang dipakai selain Windows Defender, karena bisa memblokir `python` atau `php`.
6. Ada internet saat pemasangan (unduh model dari Drive, pasang paket).
7. Folder tempat project disimpan, sebaiknya tanpa spasi (misalnya `C:\rcis`).

Setelah itu Claude mengerjakan: ekspor model ke OpenVINO, `run_engine` dan `run_dashboard` versi Windows, auto-start lewat Task Scheduler, lalu uji `demo.py` dan `ambil_data.py` di Windows (issue #5).
