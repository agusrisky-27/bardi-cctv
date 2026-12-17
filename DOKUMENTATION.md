# Dokumentasi Pengerjaan Project RCIS

Catatan harian pengerjaan project CCTV analitik, dari awal sampai akhir. Setiap minggu diawali ringkasan, lalu catatan per hari.

Format setiap hari: **apa yang dikerjakan**, **hasil**, dan **kendala** (jika ada).

Catatan lama menyebut file dokumen yang sejak 16 November digabung ke empat file: `README.md`, `CLAUDE.md`, `FABLE.md`, dan file ini.

---

## Minggu 1 — 2 s.d. 8 November 2026

> **Ringkasan minggu:** kerangka pipeline (video, YOLO, ByteTrack, GPU Mac), kamera BARDI tersambung lewat RTSP/ONVIF, analitik dasar (pintu, zona, heatmap, lama tinggal), notebook Colab, model gender dilatih (akurasi 81%), dashboard web pertama, backup otomatis, dan alert Telegram dengan blur kepala. Diputuskan mulai dari kasus kantor.

### Senin, 2 November – Kamis, 5 November

Tidak ada catatan di repo. Project mulai dikerjakan hari Jumat.

### Jumat, 6 November 2026

**Dikerjakan:**
1. Menyusun kerangka awal pipeline: pembaca video (file, webcam, RTSP), deteksi orang YOLO11n, tracking ByteTrack, dukungan GPU Apple (`mps`) — commit `b4a938e`.
2. Menyiapkan tools pengembangan (plugin dan skill Claude Code).
3. Menetapkan keputusan project:
   1. melanjutkan kode di `src/rcis`;
   2. semua berjalan lokal di Mac, tanpa hosting;
   3. training model **dilarang** di Mac, hanya lewat notebook Google Colab;
   4. aturan privasi: tanpa face recognition, crop tidak disimpan, database hanya data agregat, foto alert wajib diburamkan.
4. Menulis analitik Fase 1: garis pintu (hitung masuk/keluar + sisi datang), zona, heatmap, dwell time, dan database SQLite.
5. Mencoba koneksi kamera BARDI PTZ 360 lewat RTSP.

**Hasil:**
1. Pipeline dasar jalan di Mac dengan file video dan webcam.

**Kendala:**
1. Hook plugin `context-mode` gagal karena versi Node terlalu lama. Plugin dimatikan untuk project ini.

### Sabtu, 7 November 2026

**Dikerjakan:**
1. Commit analitik Fase 1 + pembaca RTSP live (`819324b`).
2. Kamera BARDI tersambung: ONVIF diaktifkan di app BARDI, URL `rtsp://admin:***@<IP>:8554/Streaming/Channels/102` (640x360, ~24 FPS). Password hanya disimpan di `.env`.
3. Membuat notebook Colab:
   1. `training/colab/train_restaurant_detector.ipynb` (class `waiter`, `plate_food`, dataset Roboflow);
   2. `training/colab/train_gender_classifier.ipynb` (dataset PA-100K dari mirror 4TU).
4. Menulis fitur Fase 3: waktu tunggu makanan, pelayan vs pelanggan, estimasi gender (voting per orang).
5. Menambah fitur durasi pakai laptop (class COCO `laptop`, tanpa training).
6. Membuat dashboard web FastAPI + Chart.js (menggantikan rencana Streamlit): video live, statistik, rentang hari ini/kemarin/7 hari/30 hari, password opsional untuk dibuka dari HP.
7. Menambah backup database otomatis setiap jam dan saat program berhenti (`data/backups/`, disimpan 14 hari).
8. Commit `a7749b5`.
9. Membuat alert keamanan (`src/rcis/security.py`): zona terlarang, loitering, di luar jam kerja; foto alert dengan area kepala diburamkan; kirim ke Telegram.
10. Membuat bot Telegram dan menguji pengiriman pesan (`scripts/telegram_test.py`) — commit `621012b`.
11. Menambah rotasi gambar untuk kamera yang dipasang terbalik (`RCIS_CAMERA_ROTATE`) dan program tetap jalan walau belum ada `zones.yaml` — commit `2427b34`.
12. Uji langsung dengan kamera di rumah.
13. Memutuskan fokus ke **kasus kantor** dulu; fitur restoran dimatikan lewat config (`restaurant_path: ""`, `staff_min_tables: 0`).
14. Memperbaiki jumlah orang live yang sempat terhitung 2 saat orang yang sama masuk lagi (`live_recent_seconds`) — belum di-commit.
15. Menulis `docs/CHECKLIST_SENIN.md` untuk uji di kantor.
16. Menyusun ulang `README.md` dan membuat file dokumentasi ini.
17. Training model gender di Google Colab (`training/colab/train_gender_classifier.ipynb`, YOLO11n-cls, imgsz 96). Hasil `models/gender_classifier.pt`: akurasi validasi 81%.
18. Uji model gender di pipeline dengan `data/videos/sample.mp4`: model termuat dan berjalan (~126 FPS). Orang di video contoh terlalu kecil (6–21% tinggi gambar, batas 25%), jadi tercatat `unknown` sesuai aturan. Uji asli menunggu kamera.

**Hasil:**
1. Orang terdeteksi di 99% frame uji (confidence rata-rata 0.76).
2. Dashboard, backup, dan alert Telegram jalan.
3. 40 test otomatis lulus.

**Kendala:**
1. IP kamera berubah setelah restart; ditemukan lagi lewat alamat MAC kamera.
2. Chat id Telegram awalnya salah; diperbaiki lewat `getUpdates`.
3. Laptop dan posisi duduk belum terdeteksi: zona belum digambar dan kamera berada di belakang orang sehingga laptop tertutup.
4. Gambar kurang tajam di sub-stream 640x360.
5. Database uji `data/rcis.db` sempat terhapus saat testing; data aman karena ada backup otomatis. Sejak itu testing memakai database terpisah.
6. Dataset Roboflow belum bisa dicek lisensinya (403) dan Figshare sempat error 504 (diganti mirror 4TU).

### Minggu, 8 November 2026

Belum ada catatan.

---

## Minggu 2 — 9 s.d. 15 November 2026

> **Ringkasan minggu:** uji kamera di kantor (stream utama 101, orang 100% terdeteksi), perbaikan ID berganti, dashboard pindah ke Laravel + MySQL multi-akun (SQLite dihapus), model CoreML di Neural Engine, video live hanya saat ditonton, unduh CSV, auto-start, retensi data, mode produksi dashboard, dan alert jam kerja. Akhir minggu: user memutuskan pindah ke kasus restoran.

### Senin, 9 November 2026

**Rencana:**
1. Pairing ulang kamera ke Wi-Fi kantor dan catat IP baru.
2. Pasang kamera serong dari samping-atas meja; bersihkan lensa.
3. Gambar zona dan garis pintu.
4. Jalankan `docs/CHECKLIST_SENIN.md`.

**Dikerjakan:**
1. Kamera dipasang di kantor. IP baru `192.168.88.244`, ditemukan lewat alamat MAC kamera.
2. ONVIF dinyalakan lagi di app BARDI; password ONVIF berubah setelah pairing ulang, `.env` diperbarui.
3. Membandingkan stream `/102` (640x360) dan `/101` (1920x1080), masing-masing 20 detik, dengan `input_size` 640 dan 960.
4. Uji pipeline penuh ±85 detik di `/101` + `input_size 960` (DB sementara, bukan `data/rcis.db`).
5. `.env` dipindah ke `/101`; `configs/detection.yaml` `input_size: 960`.

**Hasil:**

1. **102**: 640
   1. Orang terdeteksi: 88% (conf 0.73)
   2. Laptop terdeteksi: 44% (conf 0.50)
2. **101**: 640
   1. Orang terdeteksi: 99% (conf 0.86)
   2. Laptop terdeteksi: 14% (conf 0.34)
3. **102**: 960
   1. Orang terdeteksi: 100% (conf 0.85)
   2. Laptop terdeteksi: 2% (conf 0.35)
4. **101**: 960
   1. Orang terdeteksi: 100% (conf 0.87)
   2. Laptop terdeteksi: 89% (conf 0.43)

5. Pipeline `/101` + 960: 26 FPS (kamera 20 FPS), inference 33.6 ms, RAM ~1.1 GB.
6. Pemakaian laptop tercatat: 4 sesi, total 93 detik.
7. Gender: 4 track `male`, 16 `unknown`.

**Kendala:**
1. Port RTSP 8554 sempat tertutup: ONVIF mati setelah pairing ulang.
2. Login RTSP ditolak (`406 Not Acceptable`) karena password ONVIF berubah.
3. Pengukuran stream dilakukan bergantian, jadi posisi orang di tiap pengukuran berbeda; angka perbandingan masih kasar.
4. 20 track dalam 85 detik: perlu dicek apakah sesuai jumlah orang atau ID tracker sering berganti.
5. Zona dan garis pintu belum digambar, jadi duduk/arah datang belum bisa diuji.
6. Uji dashboard live dengan 3–4 orang: orang dan laptop yang dipakai terdeteksi, tetapi ID orang sering berganti (30 kunjungan tercatat, tidak ada yang ≥ 60 detik). Uji A/B `lost_track_buffer_frames` 30 vs 100 belum memberi hasil yang jelas karena isi ruangan berubah.
7. Orang yang duduk di balik meja: bagian bawah kotak berhenti di permukaan meja, jadi zona meja harus digambar di area meja tepat di depan orang, bukan di lantai.

**Perbaikan (sore):**
1. Mode satu ruangan: tanpa `configs/zones.yaml`, "duduk" = diam ≥ 10 detik di mana saja dalam gambar. Zona tidak wajib digambar.
2. Penyambungan ID (`relink_max_distance: 0.2`): jika tracker memberi ID baru di dekat posisi terakhir ID yang baru hilang (≤ 5 detik), keduanya dianggap orang yang sama. Waktu masuk, arah datang, timer duduk, dan gender ikut tersambung.
3. `lost_track_buffer_frames` 30 → 50 (~5 detik).
4. Alert loitering tidak lagi terkirim ulang saat ID berganti.
5. 3 test baru; total 43 test lulus.
6. Analisa ruangan dari foto: meja panjang, 2 pintu (pintu kaca ke luar, pintu dalam dekat lemari), jendela besar penyebab silau. Saran: kamera tinggi di pojok ujung jendela, menghadap lemari.
7. Model deteksi diganti `yolo11n` → `yolo11s` (lebih akurat untuk orang jauh/tertutup dan laptop; inferensi ~26 ms di 960, pipeline 38 FPS di video contoh).
8. Tampilan live: jejak garis dimatikan; label tiap orang menampilkan lama di ruangan (`N mnt`) selain `duduk`/`laptop`.
9. Dashboard: tile baru "Maks. orang bersamaan" (dari tabel `visits`). Keputusan: orang yang keluar lalu masuk lagi dihitung sebagai kunjungan baru, karena sistem tidak mengenali identitas.
10. Status "duduk" dihapus dari kasus kantor (terlalu sulit dibedakan dari berdiri diam); yang diukur hanya pemakaian laptop. Logika duduk di zona meja tetap ada untuk tahap restoran (waktu tunggu makanan).
11. Alert loitering dimatikan di kantor (`loiter_seconds: 0`) karena tanpa status duduk semua orang di ruang rapat akan memicu alert.
12. Uji live ±150 detik setelah perbaikan: 3 kunjungan (1 orang 158 detik terbaca `male`, 2 deteksi singkat 3–4 detik), sebelumnya 20 kunjungan dalam 85 detik. Jumlah orang di ruangan saat kedua uji tidak sama, jadi perbandingan ini masih kasar.

**Dashboard multi-user (malam):**
1. Keputusan: dashboard pindah ke Laravel + MySQL (XAMPP, phpMyAdmin) supaya bisa dipakai banyak akun (admin/bos dan petugas). Python tetap mesin analitik.
2. Folder baru `dashboard/` (Laravel 13): login, role admin/petugas, kelola akun, halaman statistik (sama dengan dashboard lama), status live dari tabel `live_status`, video live dan heatmap dari mesin Python (`RCIS_ENGINE_URL`).
3. `dashboard/database/rcis.sql` untuk diimpor lewat phpMyAdmin; dibuat dari migration Laravel dan sudah diuji impor di MariaDB 10.4 (sama dengan XAMPP).
4. Python: `src/rcis/mysql_sync.py` menyalin baris baru dari SQLite ke MySQL setiap 5 detik (`RCIS_MYSQL_*` di `.env`). SQLite tetap jadi sumber utama dan backup.
5. Uji ujung ke ujung dengan MariaDB sementara: video contoh, data masuk MySQL, login Laravel, statistik dan live terbaca. Test: 45 Python + 8 Laravel lulus.

**Perbaikan laptop:**
1. Deteksi pakai laptop sering putus-putus. Dua penyebab: keyakinan deteksi laptop rendah (rata-rata 0.43, sering di bawah batas 0.35) dan syarat "orang diam" gagal saat orang mengetik/menggerakkan tangan.
2. Batas keyakinan khusus laptop jadi 0.25 (`laptop_min_confidence`), orang tetap 0.35. Syarat "diam" dihapus; orang lewat tetap tersaring oleh syarat ≥ 5 detik.
3. Kamera ternyata punya slot microSD (di bawah lensa); lensa terlihat kotor/berkabut.
4. README: ditambah bagian "Cara sistem menilai" dan "Mengisi area kiri dan kanan meja".

**Penyederhanaan (malam):**
1. Dashboard HTML lama (FastAPI) dihapus. Python hanya menyediakan video live, heatmap, dan foto alert untuk dashboard Laravel.
2. SQLite dihapus: Python menulis langsung ke MySQL. Jika MySQL mati di tengah jalan, data ditahan di memori lalu dikirim saat MySQL hidup lagi; program menolak jalan jika MySQL mati saat mulai.
3. Data lama (36 kunjungan, 5 sesi laptop) dipindah ke MySQL dan dicocokkan, baru `data/rcis.db` dan `data/backups/*.db` dihapus.
4. Backup jadi `mysqldump` tabel analitik (.sql) per jam ke `data/backups/` (akun/password tidak ikut).
5. Ditemukan: integration test sebelumnya menulis backup ke `data/backups` milik user. Sekarang test memakai database tiruan di memori dan folder sementara.
6. Uji ujung ke ujung dengan MariaDB sementara: data, status live, dan backup .sql berhasil. 41 test Python lulus.

**Neural Engine (malam):**
1. `yolo11s.pt` dikonversi ke Apple CoreML (`models/yolo11s.mlpackage`, 960 px, FP16) supaya berjalan di Neural Engine. File `.pt` tetap ada sebagai cadangan; jika `.mlpackage` dihapus, program otomatis memakai `.pt`.
2. Konversi gagal di venv project (torch 2.15 terlalu baru untuk coremltools 9.0); berhasil di venv sementara dengan torch 2.7 + numpy < 2.
3. Hasil di video contoh: GPU ~92% → ~16%, CPU ~25% → ~53% satu inti, 25.2 → 33.6 ms/gambar, deteksi orang sama. Pipeline 26.9 FPS (cukup; kamera 20 FPS, dianalisis tiap gambar kedua).

**Stabil dan multi-perangkat (malam):**
1. Video live hanya dibuat saat ada yang membuka dashboard (sebelum ada penonton: 0 JPEG; setelah dibuka langsung mengalir), dan diperkecil ke lebar 1280 supaya ringan di HP.
2. Video dari HP tanpa password kedua: Laravel membuat link bertanda tangan (HMAC, berlaku 1 jam) dengan `RCIS_ENGINE_SECRET` = `RCIS_WEB_PASSWORD` Python. Alamat 127.0.0.1 otomatis diganti alamat Mac saat dibuka dari perangkat lain.
3. Tombol "Unduh rekap (CSV)" per rentang waktu (ringkasan, per jam/hari, sisi kiri/kanan, laptop, daftar kunjungan).
4. `scripts/run_engine.sh`, `scripts/run_dashboard.sh`, dan `scripts/autostart.sh` (launchd: menyala saat login, nyala ulang jika crash, Mac tidak tidur via caffeinate). Belum dipasang; plist sudah divalidasi.
5. Firewall macOS aktif: akses dari HP perlu klik "Izinkan" untuk php dan python saat pertama kali.
6. Test: 44 Python + 10 Laravel lulus. Nomor 10 (setel ulang dari hasil uji) menunggu uji kamera.

### Selasa, 10 November 2026

**Dikerjakan:**
1. Dashboard diubah ke mode produksi (`APP_ENV=production`, `APP_DEBUG=false`), karena dashboard dibuka ke seluruh Wi-Fi kantor.
2. Batas umur data (retensi): event zona/garis/laptop, alert, dan foto alert dihapus setelah 30 hari; kunjungan setelah 365 hari. Diatur di `configs/detection.yaml` (`retention_event_days`, `retention_visit_days`, 0 = tidak dihapus). Dijalankan saat mesin analitik mulai, lalu sekali sehari.
3. Log auto-start (`~/Library/Logs/rcis-engine.log`, `rcis-dashboard.log`): di atas 50 MB dipindah ke `.log.1` saat program dinyalakan (`scripts/rotate_log.sh`).
4. Dokumen `docs/` disesuaikan dengan kondisi sekarang: `ARCHITECTURE`, `ROADMAP`, `PRIVACY`, `TECH_STACK`, `DECISIONS`, `CHECKLIST_SENIN`.

**Hasil:**
1. Halaman error dashboard sekarang hanya "Server Error" (HTTP 500), tanpa detail server. Dicek dengan server sementara yang sengaja diarahkan ke port database yang salah.
2. Retensi diuji di MariaDB sementara (port 3307, bukan database asli): dari 3 baris per tabel berumur 400, 40, dan 1 hari, tersisa 2 kunjungan dan 1 baris di tiap tabel event. Nilai 0 tidak menghapus apa pun.
3. Rotasi log diuji di folder sementara: log 51 MB pindah ke `.log.1` dan tulisan baru masuk ke log baru; log kecil dan program yang dijalankan manual di Terminal tidak disentuh.
4. Test: 46 Python + 10 Laravel lulus.

**Kendala:**
1. Di macOS, perintah bash `-ef` pada `/dev/fd/1` tidak mengenali file log yang sama. Diganti dengan `stat` pada file descriptor.
2. `docs/TECH_STACK.md` salah menulis lisensi tracker. Tracker yang dipakai adalah milik Ultralytics (AGPL-3.0), bukan `supervision` (MIT). Artinya jika sistem ini dijual, detector dan tracker sama-sama butuh lisensi Enterprise Ultralytics atau harus diganti.
3. `docs/PRIVACY.md` masih menulis "tidak mengklasifikasi gender", padahal sistem membuat estimasi gender. Sudah diperbaiki supaya dokumen jujur.
4. Rotasi log hanya dicek saat program dinyalakan. Jika Mac menyala berbulan-bulan tanpa restart, log bisa melewati 50 MB.
5. Uji kamera (hitungan orang, laptop, gender, suhu Mac dengan CoreML) belum dilakukan hari ini.

### Rabu, 11 November 2026

**Dikerjakan:**
1. Alert di luar jam kerja dinyalakan: `open_hour: 8`, `close_hour: 17` di `configs/detection.yaml`.
2. Hak akses akun MySQL yang dipakai aplikasi dicek (hanya membaca).
3. `docs/PROMPT_FABLE.md` ditulis ulang untuk tahap pemasangan dan uji di kantor.

**Hasil:**
1. Dengan config asli: 07.30, 17.30, dan 23.30 memicu alert; 08.30, 12.30, dan 16.30 tidak.
2. Akun MySQL aplikasi ternyata punya hak penuh ke **semua** database di XAMPP (setara `root`), bukan hanya `rcis`.
3. SQL pembatasan diuji di MariaDB sementara (port 3307): setelah akun dibatasi ke `rcis`, mesin analitik tetap bisa menulis, menghapus data lama, dan membuat backup; Laravel tetap bisa migrasi, membuat akun, login, membuka dashboard, dan unduh CSV; database lain ditolak. SQL-nya belum dijalankan di MySQL asli (menunggu keputusan user).
4. Test: 46 Python + 10 Laravel lulus.

**Kendala:**
1. Mac sedang di jaringan hotspot, jadi kamera kantor tidak terjangkau. Tugas kamera ditunda: gambar zona, pasang auto-start, buka dashboard dari HP, uji akurasi, ukur performa, dan penyetelan angka.
2. Telegram aktif, jadi orang yang lembur setelah 17.00 akan memicu pesan alert setiap 10 menit (`after_hours_cooldown_seconds: 600`).
3. Belum di-push ke GitHub (keputusan user).

### Kamis, 12 November 2026

**Dikerjakan:**
-

### Jumat, 13 November 2026

**Dikerjakan:**
-

### Sabtu, 14 November 2026

**Dikerjakan:**
1. Kondisi project dicek ulang dan `docs/PROMPT_FABLE.md` ditulis ulang untuk tahap pemasangan dan uji di kantor (kamera, zona, auto-start, uji akurasi, performa, penyetelan, akun MySQL).
2. SQL pembatasan akun MySQL aplikasi ke database `rcis` diberikan ke user untuk dijalankan di phpMyAdmin.
3. `docs/CHECKLIST_SENIN.md` diperbarui supaya sesuai kondisi sekarang: stream `101`, zona `sisi_kiri`/`sisi_kanan` jenis `area`, auto-start, akses dari HP, uji akurasi untuk 2 orang, cek performa 1 jam, dan tabel masalah baru (MySQL mati, ONVIF ditolak, firewall, Full Disk Access).

**Hasil:**
1. Test: 46 Python + 10 Laravel lulus.
2. User memastikan tidak ada project lain yang memakai akun MySQL aplikasi, jadi akun itu boleh dibatasi.

**Kendala:**
1. Mac di jaringan hotspot dan kamera tidak ditemukan di jaringan itu, jadi semua tugas kamera masih tertunda: gambar zona, pasang auto-start, buka dashboard dari HP, uji akurasi, ukur performa, dan penyetelan angka.
2. MySQL XAMPP sedang mati, jadi hasil SQL pembatasan belum bisa dicek.
3. Belum di-push ke GitHub (keputusan user).

---

## Minggu 3 — 16 s.d. 22 November 2026

> **Ringkasan minggu (sementara):** perombakan ke kasus restoran (meja otomatis, area, rombongan, pintu bernama, dashboard satu halaman), notebook Colab untuk meja, database asli dibackup lalu dikosongkan, dokumen diringkas jadi empat file. Menunggu training model dan uji coba.

### Senin, 16 November 2026

**Dikerjakan:**
1. Project dirombak dari kasus kantor ke **kasus restoran** (rancangan: `docs/superpowers/specs/2026-11-16-restoran-design.md`, rencana: `docs/superpowers/plans/2026-11-16-restoran.md`). Dikerjakan di branch `restoran`.
2. Fitur kantor dihapus: deteksi laptop dan zona sisi kiri/kanan meja.
3. **Meja dikenali otomatis** oleh model restoran (class `table`), tanpa digambar. Daftar meja dibuat setelah 5 putaran deteksi, lalu diperbarui tiap 5 menit, jadi meja boleh dipindah. Meja yang sedang ditempati tidak hilang walaupun tertutup orang.
4. **Area ruangan** otomatis lewat `area_grid` (`[1, 1]` untuk uji kantor, `[3, 3]` untuk restoran).
5. **Jenis rombongan** dari jumlah orang terbanyak yang duduk bersamaan di satu meja: sendiri / berdua / kelompok 3–4 / rombongan 5+. Tidak menebak usia atau hubungan.
6. **Beberapa pintu bernama** (`pintu_depan`, `pintu_samping`); format lama satu garis pintu tetap terbaca.
7. Dashboard **satu halaman** restoran: saat ini (orang, meja terisi, meja menunggu makanan), ringkasan, masuk/keluar per jam, pintu terramai, jenis rombongan, tunggu makanan per rombongan, area, gender, alert. CSV ikut disesuaikan.
8. Database: migrasi `2026_11_16_000000_restaurant_columns` (kolom `area`, `party_size`, `door`, penghitung meja; tabel laptop dihapus), `dashboard/database/rcis.sql` dibuat ulang.
9. Notebook Colab melatih `table`, `plate_food`, `waiter` dari dataset Restaurant Tables (CC BY 4.0). Dataset Ramada tidak dipakai karena mejanya tidak dilabeli.
10. Catatan penjelasan project: `docs/PENJELASAN_PROJECT.md`.
11. Database `rcis` asli: dibackup ke `data/backups/rcis_sebelum_restoran_2026-11-16.sql` (diuji bisa dipulihkan: 36 kunjungan, 5 data laptop, 1 akun), dimigrasi ke versi restoran, lalu tabel analitik dikosongkan. Akun login tidak disentuh.
12. Dokumen diringkas menjadi empat file: `README.md` (untuk user), `CLAUDE.md` (konteks untuk Claude), `FABLE.md` (tugas agen Fable berikutnya), dan `DOKUMENTATION.md` (catatan harian). Isi `docs/*.md`, `dashboard/README.md`, dan `models/README.md` dipindahkan ke file-file itu.
13. Pembersihan sisa kasus kantor: prompt Fable kantor dihapus, `docs/CHECKLIST_SENIN.md` diganti nama menjadi `docs/CHECKLIST_UJI.md`, komentar dan nama test kantor diganti. Project sekarang khusus restoran. Branch `restoran` digabung ke `main`.

**Hasil:**
1. Test: 62 Python + 12 Laravel lulus.
2. Uji singkat dengan `data/videos/sample.mp4` dan database sementara: engine jalan (~27 FPS) tanpa model restoran (peringatan, bukan crash); login, dashboard, statistik, status live, dan CSV semua HTTP 200; skrip halaman lolos cek sintaks.
3. Skema baru diuji di MariaDB sementara: Python menulis area, jumlah orang, nama pintu, dan status live dengan benar; backup jalan.

**Kendala:**
1. Kamera tidak terjangkau saat uji (IP berubah lagi), jadi uji memakai video contoh.
2. Model meja belum dilatih (jaringan lambat), jadi meja, rombongan, dan tunggu makanan belum bisa dicek di kamera.
3. Pelindung rumus di CSV mengubah tanda strip kosong menjadi `'-`. Diperbaiki dan diberi test.

### Kamis, 19 November 2026

**Dikerjakan:**
1. `RANCANGAN.md`: rancangan fitur RCIS sebagai asisten manajer (fitur yang ada, yang dikurangi, 11 fitur rekomendasi, ide cadangan, urutan kerja).
2. **Deteksi duduk diperbaiki.** Aturan lama (titik kaki diam 30 detik di area meja) hampir tidak pernah terpenuhi karena titik kaki tamu yang duduk melompat-lompat. Aturan baru: kotak badan menempel ke kotak meja ≥ 5 detik; keluar zona baru dihitung setelah 2 detik; meja kosong setelah 60 detik. Setelan `sitting_max_speed` dan `speed_window_seconds` dihapus.
3. **Bot Telegram** (`php artisan rcis:bot`): perintah `/status`, `/tugas`, `/rekap`, `/meja N`, `/diam N`, `/bantuan`; pesan otomatis makanan telat > 20 menit, mesin offline > 5 menit di jam buka, dan rekap harian jam 17:30. Hanya menjawab chat di `TELEGRAM_CHAT_ID`.
4. `scripts/uji.sh` sekarang memakai **database `rcis` asli** (permintaan user) dan ikut menyalakan bot. Database sementara `data/uji` dihapus.
5. Database `rcis` asli dibackup ke `data/backups/rcis_sebelum_bot_2026-11-19.sql`, lalu dimigrasi (`live_tables`: kolom `tables_json`).

**Hasil:**
1. Test: 69 Python + 21 Laravel lulus.
2. Uji video `uji_01` (43 detik, database sementara): 2 sesi meja tercatat, satu dengan tunggu makanan 18 detik. Sebelumnya meja tidak pernah terisi.
3. Bot tersambung ke Telegram (`getMe` ok, jalan 30 detik tanpa error).

**Kendala:**
1. Bug: `uji.sh` membaca token dari `dashboard/.env` (kosong) karena pindah folder dulu. Diperbaiki sebelum dipakai.
2. Peringatan "tamu belum disapa" dan "meja kotor" belum ada: butuh zona dapur dan fitur meja dibersihkan.
3. Video dashboard sering macet. Diukur bertahap: mesin ±24 FPS (sehat), tapi log menunjukkan `RTSP stream lost` tepat saat video macet ±10 detik. Stream kamera mentah (tanpa mesin) 1080p hanya 7 FPS, macet sampai 6,9 detik, lalu putus; ping kamera naik-turun sampai 92 ms. Stream kedua kamera (`/Streaming/Channels/102`, 640x360) stabil 20 FPS. `.env` dipindah ke stream 102: video dashboard 12–13 FPS tanpa macet selama 60 detik.
4. Perbaikan pendukung: skip frame tidak dipakai untuk kamera (FPS video 2x), dashboard 4 pekerja (`--no-reload`) dan pekerjanya ikut dimatikan saat `uji.sh` berhenti, sambung ulang kamera pertama 0,5 detik (sebelumnya 5 detik), kotak kamera dan denah ditukar (kamera lebih besar). Test: 70 Python + 21 Laravel lulus.
5. Mac panas (MacBook Air tanpa kipas): mesin dibatasi `max_fps` 12 untuk kamera. Diukur dengan batas 10: CPU mesin 29%, video 6,7 FPS.
6. Rapat dengan mentor: arah produk "asisten manajer". Rancangan baru: banyak CCTV (tab per kamera, CCTV 2 dapur), staf dikenali dari area staf di belakang bar/dapur, cek pagi jam 09:00 dengan foto bukti, lama masak lewat tablet dapur + kamera meja saji + status untuk pembeli, kalibrasi lewat web, mini PC di restoran + server. Absensi per karyawan dihapus (privasi).
7. Web dirombak: sidebar (Beranda, Laporan, Akun), papan tugas berbentuk struk dapur, tab CCTV 1/2/3 (2 dan 3 bertanda segera), halaman Laporan dengan riwayat per meja (`/meja/{table}`), rata-rata lama duduk. Test: 70 Python + 24 Laravel lulus; semua halaman dicek terbuka dan skripnya lolos `node --check`. Belum dilihat langsung di browser oleh Claude (tidak ada browser otomatis).
8. Materi demo untuk mentor: deck 13 slide di Claude (artifact pribadi).
9. Demo tanpa kamera: mode `--realtime` (video diputar seperti kamera sungguhan, 15 frame/dtk terukur), dipakai otomatis oleh `uji.sh video`.
10. Uji ketepatan pada video restoran `uji_01` (database sementara), dicocokkan dengan isi video. Awal: 1 pelanggan, 7 staf, rombongan 4 orang tidak tercatat. Penyebab yang ditemukan: (1) kotak meja yang diperlebar saling tumpang tindih, jadi tamu lewat dihitung "mendatangi 3 meja" = staf; (2) ID baru mewarisi data staf yang hilang sampai 20 detik lalu; (3) tamu berjaket gelap dikira pelayan 2 detik lalu tanda staf permanen. Perbaikan (semua dengan test): satu orang satu meja, kunjungan meja minimal 2 detik, relink hanya ≤ 3 detik dan ukuran badan mirip, tanda staf dari model pelayan dihitung ulang dari persentase. Hasil akhir: 6 pelanggan (sesuai), meja_5 2 orang + makanan 15 detik, meja_6 4 orang. Test: 76 Python lulus.
11. Denah: meja yang sudah ditinggal (atau video demo yang berputar ulang) sempat tampil "menunggu makanan" sampai 60 detik. Sekarang tampil kosong setelah 10 detik; sesinya tetap ditutup setelah 60 detik supaya tamu yang ke toilet tidak jadi kunjungan baru.
12. Tab CCTV 3 dihapus. CCTV 2 memutar video contoh dapur dari Pexels (lisensi bebas pakai), belum dianalisis. Login admin diganti atas permintaan user. Test: 77 Python + 25 Laravel lulus.


### Jumat, 20 November 2026

1. Persiapan demo mentor: daftar perintah demo dan naskah penjelasan. Video demo diganti ke CCTV asli `uji_05` (video `uji_01` kemungkinan buatan AI). CCTV 2 sekarang memutar `uji_04` (CCTV asli counter kafe), bukan klip Pexels.
2. Rancangan baru: restoran memilih lokasi (ruang makan, dapur, parkiran) lalu memilih fitur; web hanya menampilkan yang dipilih. Dokumen dipecah (permintaan user): `RANCANGAN.md` (rancangan sistem + kontrak teknis), `FITUR.md` (U1–U9, R1–R27, D1–D9, P1–P7), `NOTULEN.md` (video dan data yang dicari), `PEMBAGIAN_TUGAS.md` (dibagi per lokasi: A ruang makan + fondasi, B dapur + parkiran). Belum dibuat di kode.
3. Dapur: area masak tertutup badan pegawai, jadi yang dianalisis meja saji (pass) dengan kamera tepat di atasnya.
4. Catatan kebutuhan video CCTV untuk rekan sekarang di `NOTULEN.md` (file lama di `~/Documents` dihapus).
5. Dataset publik dicek (22 kandidat, API Roboflow + contoh gambar), hasil di `NOTULEN.md` bagian 8. Notebook baru `training/colab/train_kitchen_and_table_state.ipynb` (+ versi Kaggle): model status meja (R14) dan piring dari atas untuk dapur (D3–D5). Versi Colab diunggah ke Google Drive `cctv_resto`. Belum di-training.
6. Model `table_state_detector.pt` (status meja: `table_dirty`, `table_clean`, `table_occupied`) di-training user di Colab: 80 epoch, validasi P 0,956, R 0,940, mAP50 0,977 (dataset table-detection-gomjy v10, CC BY 4.0). Dipasang di `models/`. Dicoba di frame video kita: `uji_05` (CCTV asli) hanya 1–2 dari ±10 meja terbaca (`occupied` benar, skor 0,39–0,68); `uji_01` 4 dari 6 meja, 2 meja bersih ditebak `dirty` (skor ±0,4), meja berisi 2 orang tidak terbaca. Kesimpulan: angka validasi tidak terbawa ke kamera kita (sudut dan keramaian berbeda). Belum disambung ke mesin; R14 lebih aman pakai aturan (tamu pergi + piring masih ada) dengan model restoran yang sudah ada.
7. Rapat dengan mentor (20 Nov), hasil:
   1. Membedakan usia dan jenis kelamin tamu (muda/tua, cewek/cowok). Bertentangan dengan aturan privasi yang dipakai selama ini (tidak menebak usia); perlu keputusan user.
   2. Mencari kamera dengan kualitas minimal yang cukup untuk sistem ini.
   3. Mencari metode kalibrasi yang mudah untuk restoran lain.
   4. Riset 3 kamera atau lebih (parkiran, dapur, ruang makan): pemetaan dan cara instalasi di lokasi.
   5. Siapkan semua fitur dulu, lalu customer memilih. Daftar dipisah: operasional dan customer.
   6. Coba fitur kecil dulu supaya alur keseluruhan terlihat.
   7. Riset cara menghemat hardware (RAM, CPU, GPU).
   8. Meminta video sampel dari restoran nyata.
8. Keputusan user (20 Nov): aturan privasi diubah. Kelompok usia dan jenis kelamin boleh ditebak dan disimpan per kunjungan, untuk keputusan menu restoran. Tetap tanpa pengenalan wajah, tanpa simpan potongan gambar orang, tanpa tebak hubungan tamu. Fitur baru R28–R31 di `FITUR.md`.
9. Arah baru dari user (20 Nov): fokus restoran, data dari tim hanya ruang makan dan dapur (restoran contoh tidak punya parkiran), parkiran tetap diantisipasi. Ditulis: fitur versi 1 yang umum dan ringan (`FITUR.md`), data per fitur untuk tim data (`NOTULEN.md` bagian 0), pemilihan fitur per CCTV, pemasangan, kalibrasi satu klik, usia/jenis kelamin/rombongan berdasarkan susunan, rekomendasi kamera dan mini PC, serta jaringan (`RANCANGAN.md` bagian 3 dan 10–14). Harga dari marketplace, belum diuji.
10. Dokumen rancangan dipindah ke folder `rancangan_ide/` (permintaan user): RANCANGAN, FITUR, NOTULEN, PEMBAGIAN_TUGAS, dan file baru ALAT_DAN_BAHAN (kamera, mini PC, harga, biaya). Folder utama tinggal README, CLAUDE, FABLE, DOKUMENTATION.
11. Data training tambahan (permintaan user): notebook usia baru `training/colab/train_age_classifier.ipynb` (+`_kaggle`; PA-100K lengkap dari Kaggle + children-detector, kelas anak/dewasa/lansia) dan `MODEL = "parkir"` di notebook detector (3 dataset CCTV kendaraan Indonesia, CC BY 4.0). Alasan model parkir: YOLO bawaan diuji di 6 gambar CCTV parkiran, motor parkir hanya 0–1 dari 3–5 terdeteksi. 22 dataset dan 20 video YouTube dicek; yang lolos dan yang ditolak ada di `rancangan_ide/DATA_TRAINING.md`. Notebook belum dijalankan. Video parkir motor mentah belum ketemu (semua berita).
12. Beban Mac diukur (permintaan user, video `uji_01`/`uji_05`, MariaDB sementara): mesin RAM ±1 GB, CPU 30–48% dari 1 core pada 6–15 frame/detik; FPS lebih rendah hampir tidak menurunkan CPU. Saat dicek tidak ada proses sisa, swap 0, folder project 1,8 GB (1,3 GB `.venv`). Ditambah `scripts/bersihkan.sh` untuk mematikan sisa proses (mesin, dashboard 8080, bot), dipanggil otomatis di awal `uji.sh`; diuji dengan 3 proses sisa, semuanya mati.
13. Model usia `age_classifier.pt` di-training user di Colab (YOLO11n-cls, imgsz 128, PA-100K + children-detector) dan dipasang di `models/` (belum dipakai mesin). Data train: dewasa 8000, anak 6304, lansia 1127. Test (1629 gambar): accuracy 0,743, F1 macro 0,567; anak F1 0,748, dewasa 0,821, **lansia F1 0,132 (recall 7%)**. Kesimpulan: bisa membedakan anak vs dewasa, lansia hampir tidak pernah tertebak; perlu lebih banyak data lansia atau penyeimbangan kelas.
14. Pilih lokasi dan fitur per CCTV (permintaan user, rancangan `rancangan_ide/PILIH_FITUR_CCTV.md`), tahap 1 web: tabel `cameras` (migrasi, `rcis.sql`, `memdb.py`), tab CCTV di atas Beranda mengganti seluruh isi, CCTV yang belum diatur menampilkan form (admin) atau pesan "belum diatur" (petugas), setelah disimpan tab hanya menampilkan bagian yang dicentang, "Ubah pengaturan" di tiap tab, `/live?cam=N`. Video contoh dapur kini hanya tampil di CCTV yang diatur sebagai dapur. Test: 77 Python + 29 Laravel lulus. Tahap 2 (mesin `--camera N`) belum.
15. Tahap 2 pilih fitur per CCTV: mesin `--camera N` membaca lokasi + centangan dari tabel `cameras` saat mulai (`src/rcis/camera.py`), mematikan detektor meja/piring/pelayan dan model gender bila fiturnya tidak dicentang, CCTV dapur/parkiran hanya menulis angka live (bukan kunjungan), alamat kamera `RCIS_RTSP_URL_N`, port 8000+N−1, `live_status` baris N. D1 tampil di Beranda. Tab dapur mengganti video contoh dengan stream mesin bila mesin hidup. Diuji di MariaDB sementara: CCTV 2 dapur → 0 kunjungan, baris live 2 terisi, RAM ±876 MB. Test: 83 Python + 29 Laravel lulus.
16. Model kendaraan `vehicle_detector.pt` (motor/mobil/truk) di-training user di Kaggle: validasi mAP50 0,969, dipasang di `models/` (belum dipakai mesin). Uji di gambar di luar training: CCTV jalan dari atas motor terdeteksi 38/77 (bawaan 26), conf 0,2 + 960 57/77 (bawaan 42); kamera gerbang dari dekat 1/24 (bawaan 11): lemah untuk sudut dekat. `table_state_detector-2.pt` yang diunduh ulang identik dengan versi sebelumnya (hash sama), tidak ada model meja baru.
17. Parkiran + demo 3 CCTV (permintaan user): CCTV "Parkiran" mendeteksi kendaraan dan menulis jumlah per jenis (`live_status.counts_json`, fitur P8 di Beranda). Bawaan YOLO bawaan, karena di video parkiran rendah lebih rapi dari model kendaraan kita; model kita bisa dipilih lewat `parking_model_path`. Video uji baru diunduh: `uji_12` ruang makan 10 mnt, `uji_13` dapur, `uji_15` parkir motor 28 mnt (+ `uji_14` cadangan). `bash scripts/uji.sh demo` menyalakan 3 CCTV sekaligus. Diuji per mesin di MariaDB sementara: CCTV 1 8 meja, CCTV 2 2 pegawai, CCTV 3 4 motor; kunjungan hanya dari CCTV 1. Test: 86 Python + 30 Laravel lulus. `uji.sh demo` sendiri belum dijalankan (memakai `rcis` asli).
18. Jumat 21 Nov: demo 3 CCTV diuji di `rcis` asli (backup `data/backups/rcis_sebelum_cameras_2026-11-21.sql`): CCTV 1 7 meja, CCTV 2 2 pegawai, CCTV 3 4 motor; tampilan dicek user: bagus. `PEMBAGIAN_TUGAS.md` diubah ke 3 orang: A (user) ruang makan + fondasi, B dapur + parkiran, C pencari data.
19. Mac panas saat demo 3 CCTV (keluhan user): diukur GPU 82% (diam 25%), penyebab detektor restoran `.pt` di GPU. Diekspor ke CoreML (`models/restaurant_detector.mlpackage`, hasil deteksi sama dengan `.pt`), video demo ikut batas `max_fps`, dapur/parkiran 5 FPS. Setelah: GPU 11%, CPU 1 core 100% → 73%, RAM 2,5 → 2,1 GB, deteksi tetap (6 meja, 2 pegawai, 4 motor). Venv konversi sementara dihapus. Test: 87 Python lulus.
20. Model yang tidak dipakai dipindah ke `models/backup/` (permintaan user, tidak dihapus): `restaurant_detector_v1.pt` (versi lama), `restaurant_detector_v2.pt` (duplikat `restaurant_detector.pt`, hash sama), `table_state_detector.pt` (lemah di kamera kita). Tetap di `models/`: yolo11s (.mlpackage + .pt cadangan), restaurant_detector (.mlpackage + .pt untuk ekspor ulang), gender_classifier, yolo11n (unit test), vehicle_detector (pilihan parkiran), age_classifier (tugas R28). Test 87 Python lulus.
21. MySQL XAMPP "Stopped" padahal jalan: penyebab `HostName` Mac tidak diset, sehingga nama file pid MySQL ikut jaringan dan XAMPP mencari file yang salah (bukti: 14 file `.err` dengan nama berbeda). Perbaikan sudo diberikan ke user (`scutil --set HostName`).
22. Tamu CCTV 1 kurang terhitung: (1) detektor membuang kotak < 0,35 sebelum tracker, sehingga ByteTrack tidak bisa menyambung orang yang skornya turun. Diubah: deteksi 0,10, orang baru tetap ≥ 0,35. Di `uji_12` 60 dtk: kotak hilang-muncul 317 → 152, orang/frame 2,0 → 3,1, umur ID 38 → 65 frame, ID unik 48 → 43. (2) Tamu duduk di area gelap diberi skor 0,05–0,15 oleh YOLO bawaan, tidak bisa diatasi dengan ambang: ditambah `MODEL = "orang"` di notebook (dataset CCTV restoran 3000 + 101 gambar). Parkiran dikunci tetap YOLO bawaan. Test 87 Python lulus.
23. Video ruang makan untuk `uji.sh demo` diganti ke `uji_05_anuj_sample.mp4` (permintaan user).
24. Semua fitur "Segera" dibuat (permintaan user): R14 meja dibersihkan, R28 usia + jenis kelamin per kunjungan, D2 dapur kosong, D3 piring menunggu diantar, D4 piring keluar per jam, P1 kendaraan masuk/keluar di garis gerbang, P2 slot parkir, P3 parkir penuh. Modul baru `src/rcis/kitchen.py` dan `src/rcis/parking.py`, tabel baru `kitchen_plates` dan `vehicle_crossings`, kolom baru `visits.age_est`/`age_conf` dan `table_sessions.cleaned_at`/`clean_seconds` (migrasi `2026_11_21_000000_kitchen_parking_age`, `rcis.sql`, `memdb.py`). Zona per CCTV: `configs/zones_cctvN.yaml`, jenis zona baru `pass` (meja saji) dan `slot`. Peringatan dapur/parkir lewat Telegram; foto parkiran diburamkan seluruhnya. Test: 99 Python + 32 Laravel lulus. Diuji dengan video di MariaDB sementara: parkiran (`uji_15`, zona coba-coba) 1 motor masuk lewat gerbang, 2 dari 3 slot terisi, 1 alert parkir penuh; dapur (`uji_13`) 1 piring tercatat (detektor restoran jarang mengenali piring dapur, perlu `MODEL = "dapur"`), sempat crash saat ada 2 piring (sudah diperbaiki + test); usia di `uji_05`/`uji_01` hanya `dewasa` yang tertebak. R14 belum terbukti: video uji habis sebelum tamu pergi. DB `rcis` asli belum dimigrasi (perlu backup lalu `php artisan migrate`).
25. Video uji dirapikan (persetujuan user): dihapus 9 file yang tidak cocok atau dobel (`uji_01`/`uji_02` kemungkinan buatan AI, `uji_03` restoran Jane versi pendek ber-watermark, `uji_04` duplikat `dapur_contoh`, `uji_10` plaza, `uji_11` minimarket, `uji_14` parkir tanpa motor, `hasil_analisis_uji_01`/`05`). `data/videos` 313 → 172 MB. Video tidak dipakai untuk training (training dari Roboflow/Kaggle). `models/backup/` ditambahkan ke `.gitignore` (file .pt di sana sebelumnya tidak diabaikan).

---

## Minggu 4 — 23 s.d. 29 November 2026

### Senin, 23 November 2026

1. Perbaikan hasil audit kode (permintaan user, 14 temuan):
   1. Antrian MySQL: hanya error koneksi (2003/2006/2013/2055) yang dicoba ulang. Baris yang ditolak MySQL (misalnya kolom belum ada karena lupa `migrate`) dibuang dengan log error, tidak lagi menahan semua data di belakangnya.
   2. Sesi meja dicari lewat `table_zone` + `seated_at`, bukan id baris. Sesi yang dibuka saat MySQL mati tetap ditutup; waktu tunggu makanan dan meja dibersihkan tetap tercatat.
   3. SIGTERM (`kill`, launchd, cleanup `uji.sh`) diperlakukan seperti Ctrl+C: sesi dan antrian sempat disimpan.
   4. Backup dan penghapusan data lama hanya dijalankan CCTV 1 (dulu 3 mesin menulis file backup yang sama bersamaan).
   5. Kamera RTSP dicoba sambung terus (`max_reconnect_attempts` 0). Dulu mesin berhenti setelah sekitar 8 menit kamera putus, dan `uji.sh` ikut mematikan dashboard dan bot.
   6. Foto alert Telegram dikirim ke semua chat di `TELEGRAM_CHAT_ID` (dipisah koma, sama seperti bot Laravel).
   7. Bot memberi tahu "offline" per CCTV (CCTV 1 + semua CCTV yang diatur di dashboard), bukan hanya CCTV 1.
   8. Mode kapasitas parkir: status penuh baru dilepas setelah di bawah kapasitas selama `slot_confirm_seconds` (tidak lagi alert berulang saat kotak kendaraan berkedip).
   9. Password kamera dengan tanda `@` tidak lagi tercetak sebagian di log; `draw_zones.py` tidak lagi mencetak alamat RTSP saat gagal.
   10. `draw_zones.py --camera N`: alamat dari `RCIS_RTSP_URL_N`, hasil ke `configs/zones_cctvN.yaml`.
   11. Dihapus karena tidak dipakai: heatmap (route `/heatmap.png`, `exports_dir`, `heatmap_*`), folder `backup/` lama, jejak posisi di tracker (`trajectory_history_length`), kelas dasar `BaseDetector`/`BaseTracker`.
      Test: 105 Python + 33 Laravel lulus. Belum diuji dengan kamera atau MariaDB sementara. Belum di-commit.
2. Kamera simulasi di kantor: EZVIZ PTZ Wi-Fi (dari foto user). Tipe pasti belum diketahui (lihat stiker di kamera).

3. Laporan gagal dimuat ("Unknown column clean_seconds"): migrasi `2026_11_21_000000_kitchen_parking_age` tercatat "Ran" di `rcis` asli, tetapi kolom `table_sessions.cleaned_at`/`clean_seconds` tidak ada (kemungkinan dulu `rcis.sql` diimpor, yang tidak mengubah tabel lama, lalu migrasi ditandai selesai). Backup `data/backups/rcis_sebelum_kolom_cleaned_2026-11-23.sql`, lalu 2 kolom ditambahkan. Semua 18 tabel dicek terhadap `rcis.sql`: lengkap. Laporan Hari ini/Kemarin/7/30 hari berhasil dihitung.
4. Data demo dicek (permintaan user "selesaikan semuanya"):
   1. Kunjungan pendek (rata-rata 42 dtk): sebagian besar karena `uji_05` hanya 59 dtk dan diulang. Diukur di `uji_12` 5 mnt (tanpa ulang, DB memori): 294 ID baru, 123 di antaranya muncul di dekat orang yang hilang 3–20 dtk dan tidak disambung. Relink baru: kotak hampir menumpuk (IoU ≥ 0,5) disambung sampai `visit_timeout`. Hasil: kunjungan < 30 dtk 34 → 23, rata-rata 29 → 40 dtk. Sisanya karena detektor: resepsionis di tepi bawah gambar tidak terdeteksi di 535 dari 1799 frame (perlu `MODEL = "orang"`).
   2. Tunggu makanan 0: benar, di `uji_05` tidak ada piring makanan datang (detektor juga tidak menemukan piring pada ambang 0,1).
   3. Usia/jenis kelamin kosong: R28 belum dicentang di CCTV 1. Fitur di tabel `cameras` asli ditambah (digabung dengan pilihan lama): CCTV 1 + R14, R28; CCTV 2 + D2, D3, D4; CCTV 3 + P1, P2, P3.
   4. Parkir masuk/keluar 0: demo memakai zona kosong. Dibuat `configs/demo_parkiran.yaml` (4 slot + garis gerbang) untuk `uji_15`, dipakai `uji.sh demo`. Diuji offline: slot terisi 4 lalu 3, 1 alert parkir penuh, motor keluar di detik ±178 tercatat `out`. Dapur tetap tanpa zona (piring dicari di seluruh gambar; video tidak punya meja saji).
      Test 106 Python lulus. Demo harus dijalankan ulang agar pengaturan baru terbaca.

### Senin, 23 November 2026 (malam): analisis 9 case dan pengerjaan pertama

Analisis lengkap ada di `rancangan_ide/ANALISIS_9_CASE.md`. Yang dikerjakan malam ini:

1. **Data uji dihapus dari `rcis`** (atas izin user). Backup: `rcis_sebelum_hapus_data_uji_2026-11-23.sql` dan `rcis_sebelum_camera_id_2026-11-23.sql`. Foto alert uji dipindah ke `data/backups/alerts_uji_2026-11-23/`.
2. **Demo terpisah:** `uji.sh demo|video` menulis ke `rcis_demo` (dikosongkan tiap mulai), video diputar sekali (`--loop` opsional), dashboard tetap jalan setelah video habis, sidebar menulis "Mode demo". Backup tidak dibuat untuk `rcis_demo`. Bug yang ditemukan saat uji: backup demo sempat menimpa `rcis_2026-11-23.sql`, sudah dibuat ulang dari `rcis`.
3. **Multi-CCTV:** kolom `camera_id` di semua tabel data. CCTV bisa ditambah dari dashboard (tombol "+ Tambah CCTV"), diberi nama, dan dimatikan. `run_engine.sh` menyalakan semua CCTV aktif.
4. **Hitung tamu di pintu:** lintasan dikonfirmasi 1 detik (orang yang berdiri di garis tidak dihitung berkali-kali), staf ditandai, dan Laporan memakai angka pintu bila ada garis. `uji_05` tidak memperlihatkan pintu masuk, jadi demo tetap "perkiraan".
5. **R15 bersih meja + Telegram + `/bersih`:** jadwal diatur di dashboard. Diuji dengan 6 tes sintetis dan 1 uji pose di satu frame (11 ms). Belum diuji dengan rekaman bersih-bersih asli.
6. **Usia:** batas tinggi badan 0,25 → 0,12. Di `uji_12` 30 detik, usia tidak diketahui 3/4 → 0/4. Akurasinya belum diukur.
7. **Belum dikerjakan:** video demo baru (butuh alat unduh dan pengukuran), prototipe MiVOLO (kode Apache-2.0; lisensi bobot tidak dicantumkan), model dapur (butuh data + training di Colab), POS (merek belum diketahui), CCTV asli (menunggu data dari mentor).


### Selasa, 24 November 2026: label Baba Bistro dirapikan, dataset versi 1 siap

1. **Masalah label:** label awal dari model lama banyak yang belum dikoreksi. Lampu gantung A5 dilabel `table`, banyak meja tidak dilabel (A16 sore: 0 meja), hampir semua `waiter` menempel di tamu yang duduk, beberapa `plate_food` di lampu dan kursi.
2. **Peta meja:** kamera tidak bergerak, jadi semua meja digambar rapi sekali di satu frame acuan per kamera (A16 8 meja oleh user, A5 8 meja), lalu disalin ke semua frame kamera itu lewat API Roboflow. Diperiksa di 115 frame: pas, termasuk jam ramai.
3. **Piring dan pelayan:** kandidat dari YOLO11 (orang, 384) dan YOLO-World (piring, 196) dipotong kecil bernomor lalu dipilih manual: 108 piring, 37 pelayan. Pelayan Baba Bistro memakai kemeja/polo putih (kerah biru) + celana gelap/apron; barista polo biru.
4. **YOLO-World tidak dipakai untuk meja:** dibanding label user, meja hanya 9–32% tertangkap dan kotaknya banyak jatuh di lampu/kursi/meja bar.
5. **Hasil:** Roboflow `object-direction-4hzkg` versi 1 = 292 gambar (train 89 × 3 augmentasi, valid 20, test 5). Salinan YOLO di `data/frames/roboflow/`; label lama di `data/frames/roboflow_sebelum_peta_meja/` dan `roboflow_peta_meja/`.
6. **Versi 2 (siang):** 46 frame baru berisi pelayan diambil dari keyframe klip 11 Juli (hanya keyframe, ±1 dtk/klip, CPU normal), pelayan/piring dipilih manual dari potongan bernomor. Total 161 gambar: 1288 meja, 243 piring, 87 pelayan (v1: 37 pelayan).
7. **Berikutnya:** user menjalankan `training/colab/train_restaurant_detector.ipynb` (otomatis memakai versi terbaru), lalu `best.pt` dipasang, diekspor ke CoreML, dan diuji di klip 12 Juli (`uji.sh demo`).
8. **Video ruang makan = hanya Baba Bistro:** atas permintaan user, video ruang makan dari internet (`uji_05`, `uji_06`, `uji_12`, ±91 MB) dihapus. `uji.sh demo` CCTV 1 sekarang wajib memakai `data/videos/bababistro/Floor_belakang_A16_12` (tanpa cadangan video internet). Dapur dan parkiran masih video internet karena rekaman Baba Bistro untuk itu belum ada.
9. **Kolaborasi tim Roboflow:** workspace terpisah `RCIS` (`rcis/baba-bistro`, private) dibuat user supaya rekan (sumber data Baba Bistro) bisa ikut unggah/label tanpa melihat kunci workspace pribadi. 161 gambar + 1618 kotak disalin lewat API, versi 2 = 420 gambar (sama dengan project pribadi).
10. **Model final terpasang:** hasil Kaggle (dataset versi 2) di `models/restaurant_detector.pt` + CoreML; validasi P 0,949, R 0,910, mAP50 0,943. Model Colab (versi 1) dipindah ke `models/backup/`. Belum diuji di klip 12 Juli.
11. **A8 pelayan (diukur):** model 24 Nov di keyframe klip uji 12 Juli (1.864 keyframe, 591 orang berdiri diperiksa manual): kotak `waiter` mengenai **98%** potongan pelayan (187/190) dan **14%** potongan tamu (53/384). Penyebab pelayan tidak pernah jadi staf = aturan `staff_waiter_hits` 10 (±5 dtk), padahal pelayan lewat 2–4 dtk → diubah ke 3 (±1,5 dtk; rasio 60% tetap). Test baru: pelayan 2 dtk = staf, tamu dengan kotak nyasar tiap 7 putaran = tetap tamu. 122 test Python lulus. Sisa: tamu berbaju hitam (gaun/overall/kaos hitam) terus dikira pelayan oleh model → perlu contoh negatif saat training berikutnya (A10).

### Rabu, 25 November 2026: data SSD Baba Bistro, dataset versi 3

1. **Google Drive di-uninstall** (aplikasi, cache 773 MB, salinan file ±890 MB, pengaturan); file di Drive online tidak tersentuh.
2. **Data dari SSD rekan** (`/Volumes/CCTV`, hanya 8 folder CCTV yang dibuka): 2 frame per klip (1/3 dan 2/3), frame mirip dibuang, mode pelan + cek `pmset -g therm`. 1.263 frame: A5 4/5/11/18 Juli + A16 11 Juli = train, A5 15 Juli (Rabu) = valid. Lokal `data/frames/ssd/` (YOLO).
3. **Label:** peta meja per kamera (posisi meja sama 4–18 Juli, dicek visual), piring & pelayan dari model final lalu dicek manual: 995 potongan pelayan (51 tamu dibuang, 19 ragu → frame dibuang), 273 potongan piring (46 salah dibuang). Hasil: 10.104 meja, 601 piring, 2.039 pelayan. Catatan: Baba Bistro punya staf berkaos hitam bersablon "Every day is a celebration of life" dan barista dengan apron gelap.
4. **Roboflow:** diunggah ke `object-direction-4hzkg` (training) dan `rcis/baba-bistro` (tim). Versi 3 = 1.424 frame → 3.865 gambar (train 3.670, valid 190, test 5). Notebook dikunci `PIN = 3`, training 960 px, batch 8, 60 epoch.
5. **Klip uji 12 Juli lengkap di Mac:** A5 321 klip, A16 364 klip (`data/videos/bababistro/`).
6. **R13/R18/R19 selesai (TDD):** mesin menulis `greeted` per meja (staf berhenti ≥ 2 dtk di meja, atau makanan sudah datang) dan `counts_json` `staff_now` + `staff_absent_seconds` (hanya saat ada tamu duduk). Bot Telegram: "belum disapa" ≥ 5 mnt sekali per meja, "restoran penuh" sekali per masa penuh, "tanpa pelayan" ≥ 5 mnt sekali per masa; `/tugas` dan papan tugas Beranda ikut menampilkan meja belum disapa. R13/R18/R19 masuk daftar fitur CCTV dan menyalakan detektor restoran. Test: 126 Python + 40 Laravel lulus. Belum diuji di demo klip 12 Juli.
7. **Daftar fitur jadi satu:** `PILIH_FITUR_CCTV.md` digabung ke `rancangan_ide/FITUR.md` (cara pilih fitur per CCTV, fitur yang sudah ada per lokasi, lalu rekomendasi fitur dengan prioritas).
8. **Laporan per lokasi:** tab Ruang makan / Dapur / Parkiran di atas Laporan (`/laporan?lokasi=`), hanya untuk lokasi yang punya CCTV; tanpa CCTV yang diatur = ruang makan saja. Tiap tab hanya menampilkan bagian lokasinya, dan fitur dihitung dari CCTV lokasi itu saja. Rentang waktu ikut saat pindah tab. Angka belum dipisah per CCTV (dua CCTV ruang makan digabung). Test: 43 Laravel lulus.
9. **U9, R29, R24 selesai (TDD, keputusan user):** Laporan membandingkan tiap angka dengan periode sebelumnya (hari ini/kemarin vs hari yang sama minggu lalu sampai jam yang sama, 7/30 hari vs 7/30 hari sebelumnya; hijau = membaik, merah = memburuk). R29: grafik usia dan jenis kelamin per jam/hari, ikut centangan R28. R24: skor layanan 0–100 (tunggu makanan 40%, tamu disapa ≤ 5 mnt 30%, meja dibersihkan 30%; bagian tanpa data dilewati) di Laporan dan rekap Telegram (dengan bagian terendah). Kolom baru `table_sessions.greeted_at` (migrasi `2026_11_25_000000_table_greeted_at`, `rcis.sql`, `memdb.py`), ditulis mesin saat pertama kali staf berhenti di meja. Sesi lama tanpa `greeted_at` dinilai dari jam makanan datang. Test: 126 Python + 49 Laravel lulus. Belum dicek di browser.

### Kamis, 26 November 2026: model v3, ruang bar A5, pelayan vs tamu

1. **Model restoran v3 terpasang** (Kaggle, 960 px, dataset Baba Bistro v3): P 0,951 / R 0,911 / mAP50 0,946, CoreML `.mlpackage` (Neural Engine). Model v2 ke `models/backup/`.
2. **Ruang makan demo diganti ke kamera A5 "Floor2-Stair"** (ruang besar dengan bar, pilihan user); tidak ada frame 12 Juli di data training. Uji mesin asli (SQLite sementara, inti hemat daya/`nice`, Mac tanpa peringatan panas) pada 12 Juli 13:15–13:50: 8 meja (model lama 1–3), 147 kunjungan tamu / 41 staf, meja disapa lalu makanan datang tercatat.
3. **Pelayan vs tamu (TDD, 130 test Python):** satu kotak waiter untuk satu orang (dulu tamu di belakang pelayan ikut dapat, kotak badan atas terlewat), tamu yang sudah duduk tidak jadi staf lewat aturan meja, zona staf "bar" di `configs/demo_ruang_makan_a5.yaml`. Pelayan berkaos + apron dan barista sekarang PELAYAN; pelayan berpolo putih kerah biru belum (kurang label di training).
4. **Makanan:** Beranda menampilkan "makanan datang setelah N mnt" per meja; Laporan punya panel Makanan (dapat makanan, belum terlihat, rata-rata, tercepat, terlama) dan keterangan singkat di tiap angka. Usia hanya anak / dewasa (keputusan user; peluang lansia ditambahkan ke dewasa).
5. **Dapur & parkiran demo** (izin user, sementara sampai rekaman asli dari rekan): rekaman siaran live CCTV asli dari YouTube, `uji_17_dapur_bento_tokyo.mp4` (pegawai terdeteksi; kotak bento tidak dikenali sebagai piring) dan `uji_16_parkir_mobil_jepang.mp4` (+`configs/demo_parkiran_mobil.yaml`: 12 mobil, 4 masuk / 4 keluar, parkir penuh).
6. **Bukti** foto (kepala diburamkan) di `BUKTI/` (gitignored) untuk laporan/PPT.
7. **Uji jam malam** (12 Juli 19:34–20:18, A5 + zona bar; 44 mnt video, proses 15,5 mnt, CPU maks. ±77 °C, pengawas suhu menjeda uji di ≥ 85 °C): 9 meja, 15 sesi, 326 kunjungan tamu / 76 staf, makanan datang di 5 sesi (3–39 mnt). Barista dan pelayan berdiri dekat bar dikenali.
8. **Perbaikan dari uji malam (TDD):** pelayan yang berdiri ≥ 5 dtk di meja (mencatat pesanan) ikut ditandai `has_sat`, sehingga tidak pernah jadi staf lewat aturan meja. Sekarang `has_sat` baru setelah duduk ≥ 60 dtk (`GUEST_SAT_SECONDS`). Uji ulang 20:08–20:18: staf lewat aturan meja 1 → 5.
9. **Masih terbuka:** pelayan berpolo putih kerah biru yang lama di satu meja tetap tamu (model hanya 9% putaran, butuh label polo); usia/jenis kelamin di cahaya malam meragukan (perempuan 195 vs laki-laki 34, anak 87), belum diperiksa.
10. **Video live ruang makan:** kotak orang diberi warna + label di atasnya, ungu `PELAYAN` / hijau `tamu` (dulu semua biru tanpa keterangan; dapur/parkiran tetap polos).
11. **Permintaan user setelah demo (TDD):** (1) sekali pelayan tetap pelayan: kotak waiter di ≥ 80% putaran selama ≥ 5 dtk = terkunci PELAYAN sampai kunjungan selesai; (2) piring punya batas keyakinan sendiri `food_conf` 0,20 (pelayan/meja tetap 0,35; di rekaman demo 220 dari 898 piring di meja skornya 0,15–0,35); (3) duduk baru setelah 20 dtk menempel di meja (dulu 5), supaya orang berdiri tidak membuat meja "menunggu makanan". Uji ulang: siang 13:15–13:50 kunjungan staf 26 → 32, sesi meja < 1 mnt 3 → 1; malam 20:08–20:18 staf 31 → 48, pelayan polo di meja dan pelayan berkaos dekat bar sekarang PELAYAN. Jumlah sesi yang tercatat dapat makanan sama (siang 2, malam 3). Belum: piring yang dibawa pelayan dan sebagian piring di meja panjang tetap tidak terdeteksi (data training); satu tamu duduk di tengah masih berlabel PELAYAN (ID tertukar, dugaan).
12. **Uji lewat web (demo asli `uji.sh demo`, 20 mnt, gambar video Beranda + `live_status` tiap 5 dtk):** (a) tamu bergaun biru yang memesan di ujung bar berlabel PELAYAN: debug menunjukkan **model sendiri** memberi kotak waiter 0,92–0,95 pada gaunnya (barista Baba Bistro berpolo biru), lalu terkunci 5 dtk; ID juga sempat tertukar dengan pelayan di sebelahnya. Bukan aturan, perlu frame tamu berpakaian biru tanpa label waiter (hard negative) di training berikutnya. (b) meja_8 "menunggu makanan" ±13 mnt memang benar (tamu baru minum); makanan tercatat ±1 mnt terlambat karena piring tertutup tangan sesaat mengulang hitungan 3 dtk. Perbaikan (TDD): piring hilang ≤ 2 dtk (`FOOD_GAP_SECONDS`) diabaikan; klip 12:00–12:20: makanan meja_8 tercatat 883 → 788 dtk.
13. **Label dataset v4 (lokal, belum diunggah/ditraining):** `data/frames/ssd_v4/` = salinan label v3 (`data/frames/ssd/`, tidak diubah) + 39 pelayan dan 84 piring yang terlewat di 107 gambar. Cara: model v3 + YOLO11 mencari kandidat (orang berdiri tanpa label pelayan, orang yang menurut model pelayan tapi tidak berlabel, piring ≥ 0,15 tanpa label), lalu dicek visual satu per satu; yang ragu/buram tidak diberi label. Hampir semua pelayan yang terlewat = polo putih kerah biru + apron, staf kaos "Every day is a celebration of life", barista polo biru (cocok dengan masalah pelayan polo). Sampel 48 label pelayan lama: semua benar. Daftar gambar yang berubah: `data/frames/ssd_v4/berubah_v4.json`. Rekaman 12 Juli sengaja tidak dipakai (tetap data uji/demo). Diunggah (timpa label 107 gambar) ke `object-direction-4hzkg` dan `rcis/baba-bistro`, lalu **versi 4** dibuat dengan pengaturan v3 (auto-orient, flip horizontal, kecerahan ±20%, 3 salinan): 3.868 gambar (train 3.673, valid 190, test 5), label pelayan 2.165, piring 928. Notebook restoran (Colab + Kaggle) dikunci `PIN = 4`.
14. **Model restoran v4 terpasang** (Kaggle, dataset v4, 960 px, 60 epoch: P 0,944, R 0,906, mAP50 0,944, mAP50-95 0,732; validasi v4 lebih sulit karena ikut berisi pelayan polo dan piring yang dulu terlewat, jadi tidak sebanding langsung dengan v3). `models/restaurant_detector.pt` + `.mlpackage` (CoreML 960 FP16; CoreML = `.pt` di 3 frame 12 Jul). v3 di `models/backup/restaurant_detector_kaggle_v3_2026-11-26.*`. Perbandingan v3 → v4 di frame 12 Jul (data uji, bukan training): tamu bergaun biru di ujung bar 0,92 → 0,36 sebagai waiter (masih sedikit di atas batas 0,35, tapi tidak stabil sehingga kemungkinan tidak terkunci); pelayan polo di meja_1 malam tidak terdeteksi → 0,46; piring di meja malam 0–1 → 1–2. Ekspor: `/tmp/cml` butuh `numpy<2` (roboflow menaikkannya ke 2.5; DNS router tidak memberi IPv4 pypi.org, wheel diambil lewat `--resolve`).
15. **Beranda:** denah meja dan slot parkir bisa digeser kiri/kanan di HP (lebar minimal 720 px); kartu "Fitur lain" menampilkan angka hari ini dari `/stats?range=today` (R1 pengunjung, R7/R14 rata-rata menit, R11 rombongan, R28 pria/wanita/anak, D4 piring, P1 kendaraan) dan menautkan ke tab Laporan lokasinya. Panduan untuk pengguna/mentor: `rancangan_ide/PANDUAN_DASHBOARD.md`.
16. **Beranda ruang makan dirombak (permintaan user):** strip atas + jumlah pelayan sekarang (`counts_json.staff_now`); baris "hari ini" (pelanggan R1, pria/wanita dan anak/dewasa R28 dengan bar perbandingan + label "perkiraan", dari `/stats?range=today`); kartu "Fitur lain" dihapus (rinciannya di Laporan); papan tugas jadi kartu kecil dalam grid (bukan deretan ke samping); denah dipotong pas ke area meja (tanpa ruang kosong) dan bisa digeser ke segala arah (sentuh atau tarik dengan mouse). R15 jadwal bersih meja disembunyikan (`ready => false` di `config/rcis.php`) sampai diuji dengan video bersih meja; teks jam batas diperjelas dengan contoh.
17. **Laporan:** "Meja paling sering dipakai" + "Riwayat meja" jadi satu panel "Meja dan riwayatnya": klik meja → riwayat terbuka tepat di bawah barisnya, klik lagi untuk menutup.
18. **Hemat panas:** model jenis kelamin dan usia diekspor ke CoreML (`models/*_classifier.mlpackage`, Neural Engine; label sama dengan `.pt` 5/5, selisih peluang ≤ 0,008), mesin memakainya otomatis (cadangan `.pt`). `uji.sh demo`: hanya CCTV yang sedang dilihat yang jalan, yang lain dibekukan (diuji: CCTV 1 40% CPU, CCTV 2/3 0%; pindah tab ±1 dtk; lanjut tanpa lonjakan CPU; Ctrl+C membersihkan semua proses).
19. **Pelayan tertutup tamu (TDD):** kotak waiter pada orang yang menutupi staf yang baru hilang (≤ 10 dtk, `STAFF_HIDDEN_SECONDS`, kotak staf ≥ 50% di dalam kotak orang itu) tidak dihitung sebagai bukti untuk orang itu. Tamu bergaun biru 12:00: terkunci 12:00:38 → 12:00:47; sisanya model v4 masih memberi skor waiter 0,65–0,92 dari samping (butuh contoh negatif di training). Klik malam tanpa regresi (staf 48 → 46, makanan 3 → 4).
20. **Masukan user dari demo (malam):** denah meja jadi kartu meja 2 kolom (urut nomor, tinggi mengikuti panel kamera, digeser atas/bawah bila banyak; daftar meja terpisah dihapus karena sudah di kartu); keterangan singkat di bawah tiap angka Beranda; pria/wanita dan anak/dewasa menulis "X dari Y tamu bisa ditebak". Parkiran: P2 slot dan P3 penuh disembunyikan (`ready => false`, juga disaring di Beranda/Laporan untuk CCTV yang sudah mencentangnya), slot dihapus dari `configs/demo_parkiran_mobil.yaml`; Beranda parkiran menampilkan kendaraan sekarang + masuk/keluar hari ini per jenis (P1). Dapur tidak diubah (permintaan user).
21. Test: 139 Python + 54 Laravel lulus.

### Jumat, 27 November 2026: hanya fitur 80–100% yang tampil, pelayan vs tamu, kenali ulang meja

1. **Fitur "Sedang dikembangkan" (keputusan user):** yang tampil di ruang makan hanya R2 orang di dalam, R4 meja kosong/terisi, R7 lama duduk, R11 ukuran rombongan. R1, R6, R13, R14, R15, R18, R19, R28 (dan R5, R24, R29 yang ikut) diberi `ready => false`. Di form CCTV fitur itu tetap terlihat dengan tanda "Sedang dikembangkan", tidak bisa dicentang, dan centang lama + jadwal bersih meja tetap tersimpan. Beranda: denah hanya kosong/terisi, kartu Pelayan disembunyikan. Telegram: peringatan makanan telat, belum disapa, penuh, tanpa pelayan, serta pengunjung/skor di rekap tidak dikirim. Akurasi per fitur belum diukur; pembagian ini perkiraan dari bukti uji, angka pasti menunggu uji ground truth.
2. **Laporan ruang makan dirapikan:** ringkasan 4 angka (meja terpakai, rata-rata lama duduk, rata-rata orang per meja, paling ramai sekaligus), bar ukuran rombongan, meja + riwayat (tanpa kolom/langkah makanan selama R6 belum siap). Bagian lain muncul lagi otomatis saat fiturnya siap.
3. **Kenali ulang meja (kalibrasi cepat):** tombol admin di panel denah → mesin membangun ulang daftar meja dari ±5 putaran berikutnya (dulu harus menunggu refresh 5 menit). Meja yang bergeser sedikit tetap memakai nomornya. Meja disatukan: belum ada aturan rombongan lintas meja (belum ada video).
4. **Pelayan vs tamu (diuji di 20 klip pertama 12 Juli lewat replay deteksi terekam, tanpa menjalankan model berulang):**
   1. Batas skor khusus waiter `waiter_conf` 0,5 (dulu 0,35): tamu bergaun mendapat kotak waiter 0,38–0,46; pelayan asli < 0,5 hanya 7 dari 889 putaran.
   2. Putaran saat dua kotak orang bertumpuk (IoU ≥ 0,3) tidak bisa mengunci status PELAYAN.
   3. Hasil: hampir tidak mengubah tamu bergaun (dikira pelayan 74% waktunya; variasi kunci 5–10 dtk dan 80–90% hanya 72–74%, tanpa kunci 53% tapi pelayan asli turun 90% → 57%). Penyebab: model memberinya skor 0,9, dan detektor orang menggabungkan dia dengan pelayan di depannya. Kunci 5 dtk dipertahankan; perbaikan lewat contoh negatif di training berikutnya.
   4. Tamu duduk berbaju putih di detik awal ternyata berkaos putih kerah biru (mirip seragam); mungkin staf, perlu dipastikan user.
5. **Notulen data:** `NOTULEN.md` bagian "Prioritas 27 November": jumlah frame makanan (di meja, dibawa pelayan, tertutup tangan, sisa), contoh negatif pelayan, data uji ground truth, dan jawaban soal dataset online (bisa sebagai tambahan, tidak menggantikan rekaman sendiri).
6. Test: 144 Python + 58 Laravel lulus. Tampilan web belum dicek dengan mata (hanya test + cek sintaks JS hasil render).

### Sabtu, 28 November 2026: pelanggan = yang duduk, demo waktu nyata, Laporan yang bisa dicek

1. **Definisi pelanggan (keputusan user setelah brainstorming):** restoran akan mencatat jumlah orang per pesanan untuk uji, jadi "pelanggan" = orang yang duduk di meja (≥ 20 dtk, bukan pelayan). Orang yang keluar-masuk tanpa duduk lagi (misalnya ponsel ketinggalan) tidak dihitung dua kali. Mesin sekarang menyimpan jumlah orang per rombongan sejak duduk dan setiap kali bertambah, jadi meja yang masih terisi ikut terhitung "hari ini".
2. **Demo waktu nyata:** jeda antar klip DVR ≤ 1 menit ditunggu sungguhan, lebih lama dipotong dengan tulisan "Lompat ke HH:MM (tidak ada rekaman)" di video. Ikut diperbaiki: kompensasi jeda demo (SIGSTOP) dulu bisa menganggap tunggu kita sendiri sebagai jeda dan menunggu dua kali.
3. **Jam di dashboard:** demo = jam rekaman dari nama klip DVR (sama dengan jam di pojok video); kamera sungguhan = jam Mac.
4. **Beranda ruang makan:** baris "Pelanggan duduk hari ini" + "Rombongan hari ini"; pria/wanita dan anak/dewasa dihapus dari Beranda (hanya di Laporan, sebagai angka biasa).
5. **Laporan ruang makan:** ringkasan pelanggan duduk / rombongan / orang per rombongan dengan perbandingan angka asli ("▲ 6 dari minggu lalu (31)"), lama duduk, tiap meja dipakai; "Yang perlu diketahui" (kalimat otomatis, tombol lihat meja, peringatan data sedikit); grafik pelanggan duduk per jam yang bisa diklik → daftar meja jam itu; ukuran rombongan dan gender/usia sebagai angka (gender/usia tetap terkunci).
6. **Rekap Telegram:** + "Pelanggan duduk: N orang (M rombongan)".
7. **Belum (fase berikutnya):** pengenalan pelayan berbasis beberapa bukti + ingatan warna baju per hari (tertukar saat bersentuhan, pelayan jauh dari bar jadi tamu); daftar final data training setelah analisis pelayan; uji ground truth dengan catatan pesanan restoran.
8. **Demo ternyata 2× terlalu cepat sejak awal (dilaporkan user setelah dicoba):** klip DVR Baba Bistro (HEVC) mengaku 30 FPS, tapi OpenCV hanya membaca setengahnya (226 dari 451 frame di klip 15 detik = ±15 frame/dtk). Jam video dihitung "nomor frame ÷ 30", jadi 15 detik rekaman selesai dalam 7,5 detik. Sekarang jam tiap frame diambil dari file (`CAP_PROP_POS_MSEC`, cadangan nomor frame ÷ fps). Dicek di 2 klip asli: 113 dtk rekaman diputar 113,1 dtk. Akibat sampingan: mesin memproses ±7,5 frame/dtk (bukan 15) di video ini, jadi lebih ringan; analitik selama ini memakai jam dinding (`wall_time` dari nama klip) yang juga ikut bergeser 2× di dalam klip, sekarang benar.
9. **Kategori ukuran disederhanakan (permintaan user):** sendiri (1), berdua (2), **rombongan = 3 orang atau lebih di satu meja**. Kategori "kelompok 3–4" dan "rombongan 5+" digabung (5+ belum pernah muncul di demo: 22 menit pertama 12 Juli = 2 × 1 orang, 1 × 3 orang). Istilah umum untuk setiap kali meja diduduki diganti dari "rombongan" menjadi **"kunjungan meja"** (Laporan, Beranda, Telegram, CSV), supaya tidak bentrok dengan kategori. Tidak ada label hubungan (keluarga/pasangan): tetap aturan privasi.
10. **Denah Beranda nyata (menunggu persetujuan user):** meja digambar persis sesuai kotak meja dari kamera (posisi + ukuran, rasio gambar dipertahankan), meja kosong garis putus-putus, meja terisi biru dengan titik orang (● = 1 orang) + "N org"; meja kecil/jauh menampilkan gelembung angka di pojok.
11. **Unduh Excel + Simpan PDF (permintaan user):** CSV kini mengikuti aturan Laporan (hanya fitur yang dicentang + siap; tanpa dapur/parkiran kalau CCTV-nya tidak ada) dan menambah pelanggan duduk, kunjungan meja, orang per meja, per jam (pelanggan duduk + kunjungan meja), serta daftar setiap kunjungan meja untuk dicocokkan dengan catatan pesanan restoran. PDF tanpa pustaka tambahan: setelah dicoba user (hasil cetak halaman web = kecil, ada pinggiran putih, halaman kosong), tombol "Simpan PDF" sekarang membuka `/laporan/pdf?range=` (`report-pdf.blade.php`): dokumen A4 bertabel seperti Excel (ringkasan + periode sebelumnya + selisih, insight, per jam, ukuran, per meja, daftar kunjungan meja, cara menghitung), warna mengikuti tema, latar sampai tepi kertas, dialog cetak terbuka otomatis. Kalimat insight dipindah ke `StatsService::insights()` supaya Laporan dan PDF memakai kalimat yang sama.
12. **Log per jam (permintaan user):** tabel "Log per jam" di Laporan (rentang hari ini/kemarin) dan PDF: jam 10:00–11:00, 11:00–12:00, ... dari jam pertama sampai jam terakhir yang ada tamu; kolom pelanggan duduk + kunjungan meja, plus masuk/keluar kalau R1 sudah siap. Rentang mingguan/bulanan = per hari.
13. **Garis pintu kamera A5 belum digambar:** jejak 1.025 orang di 40 klip 12 Juli (232 yang berjalan) muncul/hilang di 4 tempat: belakang bar (barista), lengkung atas kanan (ruang belakang, banyak pelayan), bukaan teras kanan, tepi bawah (dugaan tangga "Floor2-Stair"). Tidak ada satu pintu yang jelas → R1 tetap terkunci sampai user/Fajar memastikan letak tangga.
14. **Akurasi gender/usia diukur (150 orang, klip 12 Juli 12:00–13:17, dilabeli user tanpa melihat tebakan, foto dihapus setelahnya):**
   1. Jenis kelamin: mesin hanya menebak 43 dari 118 orang yang jelas (36%); tebakan benar 36/43 = 84% (95%: 70–92%). Condong ke wanita: dari 13 pria yang ditebak, 6 dikira wanita; wanita 29/30 benar.
   2. Usia: ditebak 67 dari 128 (52%); benar 59/67 = 88% (95%: 78–94%), tapi **anak 0 dari 7 dikenali** (semua dikira dewasa). Angka 88% hanya karena hampir semua tamu dewasa.
   3. Kesimpulan: R28 tetap "Sedang dikembangkan". Perlu data training dari sudut kamera Baba Bistro (hari selain 12 Juli; 12 Juli tetap khusus uji) + dataset publik yang punya kelas anak.

### Minggu, 29 November 2026: R19 bar, notulen data, dataset Baba Bistro versi 5

1. **R19 tanpa pelayan:** barista di zona `staff` (bar) tidak lagi menghentikan hitungan; yang dihitung pelayan di area meja (TDD, 148 test Python lulus). Fitur tetap terkunci sampai pelayan vs tamu beres.
2. **Notulen "Prioritas 29 November":** tabel fitur ruang makan yang terkunci + data yang dibutuhkan (D1 letak tangga, D2 hitungan manual, D3 foto orang untuk gender/usia, D4 catatan pesanan, D5 rekaman jam bersih-bersih).
3. **Dataset versi 5 (Roboflow `object-direction-4hzkg`, juga `rcis/baba-bistro`):** dari klip 11 Juli yang ada di Mac (A5 21 klip, A16 75 klip), keyframe tiap ±2 dtk, detektor v4 skor rendah, frame dipilih bila ada piring ragu (0,05–0,25) atau kotak pelayan ragu (0,2–0,6). 222 frame kandidat → dicek manual per potongan: 128 kotak pelayan (80 pelayan, 21 tamu = dibiarkan tanpa label sebagai contoh negatif, 27 ragu → frame dibuang), 164 piring ragu (31 salah dihapus: serbet, ponsel, menu, kursi bayi, kotak setengah piring), 548 piring yakin dicek acak 40 (1 serbet salah). Frame kembar (piring sisa malam yang sama) dibuang → **104 frame** (314 piring, 72 pelayan, 832 meja dari peta meja kamera). Semua masuk train; valid tetap A5 15 Juli. Versi 5 = 4.174 gambar (train 3.979, valid 190, test 5), augmentasi sama dengan v4. Notebook dikunci `PIN = 5`.
4. **Catatan jujur v5:** frame "pelayan membawa piring" = 0 (model v4 tidak pernah melihatnya, harus digambar manual atau dari rekaman lain); piring dengan skor < 0,15 tidak ikut dilabeli, jadi sebagian piring yang terlewat tetap tanpa label. Klip 11 Juli di Mac hanya ±80 menit; target notulen butuh rekaman hari lain dari SSD Fajar.
5. **Bug yang ketemu saat membuat label awal:** urutan kelas model (`waiter, table, plate_food`) berbeda dari dataset (`table, plate_food, waiter`); label sekarang dipetakan lewat nama kelas.
6. **Dapur (CCTV 2 demo):** tab dapur dulu memutar klip contoh kafe (`dapur_contoh.mp4`) lalu berganti ke video mesin (bento) setelah beberapa detik; sekarang klip contoh hanya muncul bila mesin video belum diatur. Video demo dapur diganti: `uji_17` bento (setengah gambar spanduk siaran, model mengira huruf spanduk pelayan, bento tidak terbaca piring) → `uji_18_dapur_guangzhou.mp4` (YouTube `2rCNT-8i0S0`, CCTV asli di atas stasiun wajan, 16,7 menit, kamera sama). Kandidat lain dicek otomatis (durasi, potongan adegan, isi): semua video CCTV dapur publik 28–113 detik dan tanpa meja saji. Fitur disesuaikan dengan isi video (permintaan user): D1 + D2 dipakai; **D1 diuji 40 cuplikan tiap 25 dtk: jumlah orang tepat 38/40 = 95% (95%: 83–99%), dapur kosong 2/2, kosong palsu 0**. D3/D4 (piring di meja saji) `ready` false sampai ada video meja saji. D10 kepatuhan seragam (topi koki + masker) masuk rencana (training).
7. **Pratinjau fitur dapur (permintaan user):** `RCIS_PREVIEW=D3,D4 bash scripts/uji.sh demo` menampilkan fitur yang belum siap (bawaan mati) dan CCTV 2 ikut mencentang D3/D4; video dapur sekarang menggambar piring yang dihitung mesin + lama menunggunya (oranye, merah bila terlambat). Dicek di 6 cuplikan `uji_18`: detektor menandai wajan/panci kosong sebagai piring (skor 0,49–0,64) dan koki sebagai pelayan, jadi angka piring di pratinjau ini salah; untuk benar perlu video meja saji + `kitchen_detector.pt`. Test: 149 Python + 62 Laravel lulus.

## Minggu 5 — 30 November s.d. 6 Desember 2026

### Senin, 30 November 2026: CCTV EZVIZ H8c kantor tersambung

1. **Kamera kantor (Wi-Fi covision, subnet 192.168.88.x):** scan port 554 menemukan 2 perangkat Hikvision/EZVIZ; H8c = `192.168.88.94` (verification code diterima), perangkat lain menolak kode (dugaan: NVR). Stream `/102` 768×432 ±8–10 FPS, `/101` 2304×1296 ±13 FPS; dipakai `/102` (ringan). Alamat di `.env` `RCIS_RTSP_URL_2` (tidak di git). CCTV 2 di `rcis` asli diubah dari dapur menjadi "EZVIZ kantor", ruang makan (R2, R4, R7, R11). Dijalankan tanpa `uji.sh` (mode kamera mensyaratkan BARDI CCTV 1): `run_dashboard.sh` + `rcis.cli --camera 2 --rtsp --web`. Mesin ±33–41% CPU 1 core, RAM ±0,9 GB, tanpa peringatan panas.
2. **`.env` salah:** `RCIS_MYSQL_DATABASE` bernilai `rcispassword` (mode kamera tidak bisa menyambung MySQL sejak 24 Nov); diperbaiki ke `rcis`.
3. **Meja outdoor tidak dikenali model** (hanya meja yang sedang diduduki, skor 0,68; meja kosong < 0,03). Solusi sementara: 4 meja digambar sekali di `configs/zones_cctv2.yaml` + aturan baru (TDD): ada meja gambar di file zona → meja otomatis tidak ditambahkan (tanpa ini meja yang terlihat model tercatat dua kali). Test pipeline dipisah dari `configs/zones.yaml` lokal. Hasil: 4 meja, meja kanan terisi 3 orang, tiga lainnya kosong. Sesi uji pertama (sebelum zona) tercatat sebagai `meja_1` padahal itu meja kanan.
4. **Bendera kanan atas:** tidak terdeteksi sebagai orang; kotak di area itu = orang berbaju hitam lewat di pintu belakang, tertutup bendera.
5. **Frame untuk training nanti:** `data/frames/ezviz_kantor/` (gitignored, wajah terlihat; hanya lokal + Roboflow private bila disetujui).
6. Test: 150 Python lulus.

### Selasa, 1 Desember 2026: model makanan terpisah (notebook Kaggle)

1. **Brainstorming:** masalah utama = makanan sulit terdeteksi dari kamera jauh, sehingga waktu tunggu makanan (R6) dan bersih meja (R14) tidak bisa dipercaya. Data SSD Baba Bistro bagus untuk meja/pelayan/orang, tapi piring hanya 1.236 label.
2. **Keputusan user:** detektor makanan dibuat **terpisah** dari `restaurant_detector.pt`. Alasan: data internet tidak melabeli meja/pelayan, jadi kalau digabung, deteksi meja/pelayan yang sudah bagus bisa rusak. Risiko: mesin menjalankan 2 model (lebih panas); rencananya model makanan jalan jarang (±1×/dtk) dan hanya saat ada tamu duduk, lalu diukur.
3. **Notebook baru `training/kaggle/train_food_detector_kaggle.ipynb`:** satu class `makanan`. Data: Baba Bistro `object-direction-4hzkg` v5 (`plate_food`; split valid A5 15 Juli = satu-satunya validasi, test dibuang), Insper Restaurant Tables v4 (plate/bowl/tray/pan/basket of food), Ramada v3 (Food 3.766, CCTV restoran), dishes-detection v4 (plate, salad-bowl, soup-bowl; foto dekat). Gelas/cangkir sengaja tidak dipakai (minuman datang lebih dulu). Fork dineflowmonitor tidak dipakai (isinya Insper dua kali). Gambar internet tanpa makanan dibuang; gambar Baba Bistro kosong tetap dipakai sebagai contoh "tidak ada makanan". Training yolo11s 960 px, 50 epoch, `scale` 0.75 (foto dekat ikut dilatih tampak kecil). Semua link ekspor dataset dicek bisa diunduh dengan kunci `ROBOFLOW_API_KEY`; logika penggabungan diuji dengan data palsu. Belum ditraining.
4. **Berikutnya:** user training di Kaggle → `food_detector.pt` → ekspor CoreML di Mac → bandingkan dengan `plate_food` model restoran di klip 12 Juli → kalau lebih baik, sambungkan ke mesin (TDD) dengan beban rendah.
5. **Hasil training model makanan (Kaggle, 50 epoch, file `models/food_detector.pt`):** validasi Kaggle Baba Bistro A5 15 Juli P 0,835, R 0,668, mAP50 0,783. Dibandingkan di Mac dengan `plate_food` model restoran v4 pada 164 frame A5 15 Juli yang sama (89 piring berlabel, label lokal `data/frames/ssd_v4/`): lama mAP50 0,756 (P 0,928, R 0,596), baru mAP50 0,738 (P 0,869, R 0,607). Pada batas mesin `food_conf` 0,20 keduanya menemukan 63/89 piring dengan 35 deteksi salah; skor model baru lebih rendah (contoh 0,64 → 0,27). **Kesimpulan: model makanan dari data internet tidak lebih baik di kamera Baba Bistro, jadi belum disambung ke mesin** (hanya menambah beban/panas). Selisih kecil ini masih dalam batas kebetulan karena piring validasi hanya 89. Penyebab utama dugaan: data internet berbeda sudut/jarak; yang kurang tetap piring dari kamera kita sendiri (26/89 piring terlewat oleh kedua model).
6. **Perubahan agy (di-commit apa adanya atas izin user):** R6 (makanan) dan R28 (gender/usia) dibuka; kartu biru "sudah dapat makanan" di Beranda; rata-rata makanan datang di Laporan/PDF/Excel; grafik bulat gender/usia/rombongan. Catatan Claude: hitungan gender/usia masih per kunjungan (bisa dobel, tidak cocok dengan "pelanggan duduk"), akurasinya belum membaik (28 Nov: 36% tertebak, anak 0/7), dan deteksi piring belum membaik (63/89). Bagian pelayan belum dikerjakan.
7. **Menu Peringatan (TDD):** halaman `/peringatan` (admin + petugas) = riwayat tabel `alerts` 30 hari dengan saringan rentang/CCTV/jenis dan foto buram (dilayani hanya dari `data/alerts`, path di luar folder itu = 404). Bot Telegram sekarang mencatat setiap pesan otomatis yang terkirim ke `alerts` (makanan terlambat, belum disapa, restoran penuh, tanpa pelayan, mesin offline/online; tanpa foto). Tabel peringatan di Laporan dihapus. Test: 66 Laravel lulus.
8. **Peringatan: foto jadi pop-up** (permintaan user): klik foto membuka pop-up di halaman yang sama, tutup dengan "✕ Tutup", Esc, atau klik di luar.
9. **Repo siap untuk rekan Windows (repo akan dibuat public):** `scripts/demo.py` = demo 3 CCTV seperti `uji.sh demo` tanpa bash/XAMPP Mac (bagian database diuji di MariaDB sementara: akun tersalin, 3 CCTV, 12 migrasi; demo lengkap belum dijalankan di Mac supaya data `rcis_demo` yang disimpan sampai Jumat tidak terhapus). `scripts/ambil_data.py` mengunduh folder Drive `deteksi` lewat gdown dan menaruh model/video di path demo (zip klip diekstrak datar, file lama tidak ditimpa; 3 test). Mesin: `device: mps` di laptop tanpa Mac memakai CUDA bila ada, selain itu CPU (test). `MULAI_DI_LAPTOP_BARU.md` ditulis ulang untuk Windows + AI agent (phpMyAdmin: database `rcis` + `rcis_demo` + user sendiri).
10. **Drive `deteksi` (milik Risky, akses terbatas):** `models/` berisi `gender_classifier.pt`, `age_classifier.pt`, `yolo11n-pose.pt` (diunggah Claude; konektor Drive maks. 10 MB per file). File besar disiapkan di `data/upload_drive_deteksi/` (gitignored, hardlink + zip) untuk diunggah user lewat browser: `yolo11s.pt`, `restaurant_detector.pt`, `cctv1_ruang_makan.zip` (321 klip A5 12 Juli, 2,9 GB), `cctv2_dapur.mp4`, `cctv3_parkiran.mp4`. Link folder hanya lewat chat pribadi (wajah tamu).
11. **Siap training model dapur (data datang 2 Des):** notebook `train_kitchen_and_table_state(_kaggle).ipynb` bawaan `MODEL="dapur"`: data dari project Roboflow privat `dapur-cctv` (frame CCTV dapur sendiri), class `plate_food` + `alat_masak` (wajan/panci/baskom/talenan sebagai pembeda; di `uji_18` wajan kosong terbaca piring), 960 px seperti mesin (batch 8), foto nampan internet dimatikan (`USE_INTERNET_DISHES`). Mesin: CCTV dapur memakai `models/kitchen_detector.mlpackage` bila ada (hemat panas), selain itu `.pt`, selain itu model restoran (TDD). D10 (topi/masker) tidak disiapkan (keputusan user). Contoh tampilan kamera dapur dari user: dapur dilihat dari atas, meja stainless kiri/tengah/kanan + rak + kompor; meja saji belum jelas.
12. **Fitur ruang makan diringkas (keputusan user):** R1 (pengunjung lewat pintu per jam) dihapus: Laporan sudah punya pelanggan duduk per jam; `ready()` mengabaikan kode yang tidak ada di config, jadi CCTV yang dulu mencentang R1 tidak menampilkannya. R18 dan R19 dibuka dan dihitung **per CCTV ruang makan** yang mencentangnya, pesan memakai nama CCTV ("🈵 Floor A penuh: 8 dari 8 meja terisi.", "🧑‍🍳 Floor A tanpa pelayan 6 menit, ..."), tercatat di menu Peringatan dengan `camera_id`. Penuh = semua meja terbaca terisi ≥ 2 menit (tamu bangun sebentar tidak membatalkan). Tanpa pelayan tetap 5 menit (`RCIS_NO_STAFF_MINUTES`). R13 (disapa) dan R14/R15 (bersih meja) tidak disentuh, tetap "Sedang dikembangkan" sampai ada data. Test: 68 Laravel lulus.

### Rabu, 2 Desember 2026

1. **Pengunjung hari ini (R1 dihidupkan lagi, permintaan user):** angka Beranda semua orang yang masuk sejak 00:00 termasuk yang tidak duduk, reset otomatis tengah malam (rentang `today` di `StatsService`). Hanya di Beranda (`DashboardController::reported()` membuangnya dari Laporan/PDF/Excel, karena grafik per jam tidak diperlukan). Tanpa garis pintu angkanya perkiraan dari `visits` (tercatat setelah orang keluar, ID berganti > 20 dtk bisa dobel); keterangan di bawah angka berganti otomatis ke "lewat garis pintu" bila `visitors_source = pintu`. Test 68 Laravel lulus.
2. **Skor layanan (R24) dihapus (keputusan user):** dari Laporan, rekap Telegram, dan `StatsService` (2 test ikut dihapus). Gantinya kartu pertama ringkasan Laporan "Pengunjung datang" (R1, total saja; grafik pintu per jam tetap tidak tampil; tooltip "perkiraan" tanpa garis pintu). Test 66 Laravel lulus.
3. **Data demo disimpan sampai presentasi Jumat:** cadangan `data/backups/rcis_demo_2026-12-02.sql`; `RCIS_DEMO_KEEP=1 bash scripts/uji.sh demo` tidak mengosongkan `rcis_demo`.
4. **Riwayat sebelum /compact:** hook PreCompact (`.claude/settings.local.json`) → `scripts/simpan_riwayat.py` → `data/riwayat/` (gitignored).
5. **Data Social Monkey (restoran ke-2, Monkey Forest Ubud):** rekan mengunggah lewat agen (panduan `rancangan_ide/UNGGAH_ROBOFLOW.md`) ke `rcis/social-monkey`: 4 kamera (ch01 bar "Office", ch02 "Floor2", ch03 teras "Ubud Kantin", ch14 "Entrance"), 7 Nov 2026, 1.099 frame. Jam DVR salah (tertulis 00–07, gambar siang). Pelayan berkaos hitam.
6. **Label Social Monkey (Claude):** meja = peta per kamera (kamera diam; digambar di frame acuan, disalin ke semua frame; model v4 hanya 556 kotak meja), piring dan pelayan dari model v4 (skor ≥ 0,15) dicek manual per potongan: piring 409 dari 634 (dibuang: tumpukan piring di bar, lampu, cangkir, menu, ubin), pelayan 432 dari 880 (dibuang: tamu duduk berbaju hitam, tiang, lampu, vas). Total 6.724 meja / 409 piring / 432 pelayan. Piring/pelayan skor < 0,15 tidak dilabeli. Frame lokal `data/frames/social_monkey/` (gitignored, wajah terlihat).
7. **Dataset:** `rcis/social-monkey` versi 1 (3.285 gambar, semua train). Disalin ke `riskynotrisk/object-direction-4hzkg` (batch `social_monkey_07nov`, split train) → **versi 6** = 7.456 gambar (train 7.261, valid 190 = tetap Baba Bistro A5 15 Jul, test 5), augmentasi sama dengan v5. Notebook restoran (Colab + Kaggle) dikunci `PIN = 6`. Belum ditraining.
8. **Audit v6 sebelum training (permintaan user "layak atau tidak"):** 24 frame acak digambar dengan labelnya: meja pas, tetapi hanya ±60% pelayan (staf kaos hitam di belakang bar dan yang berjalan terlewat) dan ±30–40% piring di meja ramai berlabel, karena label berasal dari tebakan model v4. Training v6 berisiko mengajari model bahwa staf berkaos hitam = latar. **v6 tidak dipakai.**
9. **Label dilengkapi:** YOLO11s mendeteksi 3.504 orang; 564 orang berbaju gelap tanpa label pelayan dicek manual → +163 pelayan (tamu duduk berbaju hitam tetap tanpa label). Kandidat piring dari skor v4 0,05–0,15 + `food_detector.pt` (598) dicek manual → +89 piring (dibuang: lampu gantung, tumpukan piring kosong di bar, cangkir, gelas, tas, menu). Social Monkey: 6.724 meja / **595 pelayan / 498 piring**. Audit ulang 24 frame: pelayan ±85%, piring ±55–60%.
10. **Versi 7** (`object-direction-4hzkg`): 7.454 gambar (train 7.259, valid 190 Baba Bistro A5 15 Jul, test 5); `rcis/social-monkey` versi 2. Notebook dikunci `PIN = 7`. Masih belum lengkap: sebagian piring kecil/tertutup dan staf ch02 di balik kasir.
11. **R13 tamu belum disapa dihapus (keputusan user: ambigu):** dari `config/rcis.php`, bot (peringatan + `/tugas`), papan tugas Beranda, `services.telegram.greet_minutes` / `RCIS_GREET_MINUTES`, dan mesin (`greeted` di `tables_json`, `Storage.set_table_greeted`); kolom `table_sessions.greeted_at` dibiarkan (selalu kosong, skema tidak diubah). Label `not_greeted` tetap untuk riwayat Peringatan lama. R14/R15 tetap menunggu data; D4 masih dipertimbangkan user; P2/P3 dipertimbangkan ulang sesuai sudut kamera parkiran asli. Test: 157 Python + 65 Laravel lulus.
12. **Skill agy (Antigravity) untuk project:** `.agents/rules/rcis.md` + 6 skill di `.agents/skills/` (kamera, data + training + audit label, riset, uji akurasi, cara menulis jawaban, menjalankan + test), ikut ke rekan lewat `git pull`. Alat baru `scripts/cari_kamera.py` (TDD, 3 test): scan subnet /24 port 554/8554, RTSP DESCRIBE tanpa login, dugaan merek (realm 12 hex = Hikvision/EZVIZ); dicoba di Wi-Fi Mac: tidak ada kamera (benar, kamera di kantor). `inspect_camera.py --camera N` membaca alamat dari `.env` (password tidak tampil di perintah). Izin perintah jaringan (`arp`, `ping`, `nc`, `ffprobe`, skrip kamera) ditambah ke `~/.gemini/config/config.json` Antigravity Mac (backup `.bak-2026-12-02`).
13. **Catatan final** `rancangan_ide/STATUS_PROJECT.md` (permintaan user): ringkasan posisi project per 2 Des: fitur per lokasi + bukti, model, dataset v3–v7, keputusan, 10 issue, langkah berikutnya. Vault Obsidian `bardi-cctv` ikut diperbarui.
14. **Landasan teori untuk laporan** `rancangan_ide/LANDASAN_TEORI.md` (permintaan user, saran mentor: teori harus terverifikasi): metode Design Science Research, teori per bidang (YOLO, transfer learning, ByteTrack/Kalman/assignment, IoU, precision/recall/mAP, interval Wilson, backpropagation, revenue management restoran, waktu tunggu, RTSP, HMAC, UU PDP) + di file mana diterapkan + tabel bukti angka (Wilson dihitung ulang, cocok) + daftar pustaka APA; 16 referensi dicek online (tanda ✓), sisanya ditandai ○ untuk dicek sebelum dikutip.
15. **Rancangan dapur + POS + peran web/Telegram** `rancangan_ide/RANCANGAN_DAPUR_POS.md` (permintaan user, bahan demo Jumat): POS vs CCTV, insight gabungan (waktu pesan→sampai meja, belum dilayani, walk-out, RevPASH, uji akurasi `party_size` vs covers POS), tahap integrasi A CSV / B baca DB / C webhook; status pesanan pelanggan = tugas POS/KDS, CCTV dapur fokus meja saji (D3–D5, hukum Little); web tidak perlu terus tampil (Telegram untuk alert, tablet staf opsional, tidak di area pelanggan). Keputusan user masih terbuka.
16. **Konteks untuk agy:** `FABLE.md` ditulis ulang jadi tugas berikutnya untuk agy/Claude (demo, data dapur langkah demi langkah, v7, POS tahap A, keputusan terbuka); skill baru `.agents/skills/rcis-lanjutan`; aturan `.agents/rules/rcis.md` menunjuk FABLE + 2 rancangan; `~/.gemini/GEMINI.md` diberi penunjuk project (backup `.bak-2026-12-02b`).
17. **`FABLE.md` diganti nama menjadi `AGY.md`** (permintaan user: agen Fable tidak dipakai); rujukan di `CLAUDE.md`, `README.md`, aturan dan skill agy, `~/.gemini/GEMINI.md` ikut diganti. Rancangan bagian 3.4: status meja kosong/terisi untuk POS lewat API `GET /api/meja` (kunci `RCIS_API_KEY`, hanya baca, tanpa video) atau halaman ringkas `/meja`; menunggu keputusan user.
18. **Tampilan web:** 6 pola pembanding (kokpit, denah meja tablet, daftar tugas, laporan bercerita, peristiwa + foto, ringkas 3 lokasi) diberikan ke user untuk direview; keputusan user: tampilan sekarang dipertahankan.
19. **Perapian:** `models/food_detector.pt` dipindah ke `models/backup/food_detector_2026-12-01_tidak_dipakai.pt` (tidak disambung ke mesin); folder `runs/` (keluaran val Ultralytics), `__pycache__`, `.DS_Store` dihapus. Atas izin user juga dihapus: `data/upload_drive_deteksi/` (3 GB; 321 klip zip, video dapur, dan parkir dicek sama persis dengan `data/videos/`, zip bisa dibuat ulang), `models/backup/clip/` + `yolov8s-worldv2.pt` (YOLO-World), `configs/demo_parkiran.yaml`, `scripts/extract_frames.py` (digantikan `sample_frames.py`).
20. **Di luar repo (dicatat saja):** logbook magang 17 Nov–2 Des di `~/Downloads/LOOGBOOK RISKY.docx` + dokumen `KEBUTUHAN MAGANG/HASIL` dibuat ulang; Antigravity IDE Risky disetel memakai skill Claude (`~/.gemini/config/skills.json`) + aturan kerja (`~/.gemini/GEMINI.md`).

### Kamis, 3 Desember 2026: model restoran v7 terpasang

1. **Model restoran v7** (Kaggle, dataset `object-direction-4hzkg` v7 = Baba Bistro + Social Monkey, 60 epoch, 960 px; file dari user `restaurant_detector-5.pt`). Kelas sama dengan v4 (`waiter`, `table`, `plate_food`). Validasi Kaggle: P 0,929, R 0,920, mAP50 0,943, mAP50-95 0,739 (v4: 0,944 / 0,906 / 0,944 / 0,732).
2. **Dibandingkan di Mac** (164 gambar A5 15 Jul, label lokal `data/frames/ssd_v4/`, kelas dipetakan ke urutan model):

   1. **pelayan (`waiter_conf` 0,5)**: 0,924 / 0,874 / 0,923
      1. v7 P / R / mAP50: 0,889 / 0,900 / 0,931
      2. Pada batas mesin (v4 → v7): ketemu 339 → 348 dari 390, salah 37 → 40
   2. **meja (0,35)**: 0,995 / 0,992 / 0,995
      1. v7 P / R / mAP50: 0,989 / 0,975 / 0,993
      2. Pada batas mesin (v4 → v7): ketemu 1.281 → 1.242 dari 1.312, salah 39 → 27
   3. **piring (`food_conf` 0,20)**: 0,927 / 0,596 / 0,756
      1. v7 P / R / mAP50: 0,897 / 0,682 / 0,784
      2. Pada batas mesin (v4 → v7): ketemu 63 → 62 dari 89, **salah 35 → 20**
   4. **semua**: mAP50 0,891, mAP50-95 0,625
      1. v7 P / R / mAP50: mAP50 0,903, mAP50-95 0,646

         30 frame klip uji 12 Juli (tanpa label, jumlah deteksi pada batas mesin): v4 pelayan 63 / meja 240 / piring 6, v7 58 / 240 / 5; gambar berdampingan hampir sama.
3. **Keputusan:** v7 dipasang (piring salah −43%, pelayan sedikit naik, meja sedikit turun −3%; data restoran kedua ikut dilatih). Cadangan v4: `models/backup/restaurant_detector_kaggle_v4_2026-11-26.pt` + `.mlpackage`. CoreML 960 FP16 diekspor ulang (venv sementara di scratchpad); `.pt` vs `.mlpackage` di 6 frame 12 Jul: jumlah deteksi identik. Test: 160 Python lulus. Kembali ke v4: salin dua file cadangan itu ke `models/restaurant_detector.pt` / `.mlpackage`.
4. **Belum diukur:** akurasi di restoran kedua (semua frame-nya dipakai training, tidak ada data uji terpisah); dampak ke waktu tunggu makanan (R6) dan tanpa pelayan (R19) di klip 12 Juli.

### Kamis, 3 Desember 2026 (malam): demo 4 CCTV, Laporan per CCTV, fitur uji coba

1. **Data Drive tim dicek** (folder `CCTV_RCIS`, 6 channel): Baba Bistro A5/A16 dan Social Monkey ch01 bar, ch02 ruang makan, ch03 teras, ch14 pintu masuk. **Tidak ada kamera dapur**; 15 frame (5 jam berbeda × 3 kamera) menunjukkan kamera diam. Dapur hanya bisa dari 12 channel DVR Social Monkey yang belum diekspor atau channel lain Baba Bistro (perlu dicek Fajar).
2. **Demo jadi 4 CCTV** (keputusan user, untuk presentasi 4 Des): 1 ruang makan Baba Bistro (A5 12 Jul), 2 ruang makan Social Monkey (ch14 7 Nov, satu klip `ch14_20261107050425.mp4` ±15 mnt 124 MB, diunduh user lewat browser ke `data/videos/socialmonkey_ch14`; konektor Drive Claude menolak file > 10 MB), 3 dapur `uji_18`, 4 parkiran `uji_16`. Satu sumber di `scripts/demo.py` (`VIDEOS`, `CAMERAS`, `apply_layout`), dibaca `uji.sh`. CCTV 2 dilewati dengan pesan kalau foldernya belum ada. Catatan: rekaman 7 Nov ikut training v7, jadi CCTV 2 terlihat lebih bagus dari kenyataan.
3. **`rcis_demo` digeser** (data "Kemarin" tetap): CCTV 2 dapur → 3, CCTV 3 parkiran → 4 di `cameras`, `live_status`, dan semua tabel ber-`camera_id`. Backup sebelumnya: `data/backups/rcis_demo_sebelum_4cctv_2026-12-03.sql`.
4. **Laporan per CCTV** (`?cam=N`, dulu per lokasi): dua CCTV ruang makan punya angka sendiri. `StatsService::stats(..., $camera)`, `/stats?cam=`, `/meja/{table}?cam=` (nama `meja_1` ada di tiap CCTV), Unduh Excel/Simpan PDF ikut CCTV tab. Beranda "hari ini" juga per CCTV.
5. **Dapur lengkap di Laporan:** tabel baru `kitchen_staff` (satu baris per menit: rata-rata dan paling banyak orang; migrasi `2026_12_03_000000_kitchen_staff`, `rcis.sql`, `tests/memdb.py`). Laporan dapur: rata-rata pegawai per jam (D1), menit dapur kosong (D2), piring keluar dan lama menunggu (D3/D4). Parkiran: jumlah "parkir penuh" (P3).
6. **Fitur "uji coba":** D3, D4, P2, P3 tidak dikunci lagi; tampil di form CCTV, Beranda, Laporan dengan label "uji coba" (`'trial' => true`). Beranda parkiran menampilkan slot terisi (P2).
7. **Diuji:** 163 test Python + 66 test Laravel lulus. Demo nyata sebentar (`RCIS_DEMO_KEEP=1`, Telegram dimatikan): susunan 4 CCTV benar, CCTV 3 menulis `kitchen_staff` tiap menit, Laporan tiap tab tampil sesuai lokasi, tanpa peringatan suhu.
8. **Project dirampingkan 10,4 → 5,0 GB** (persetujuan user): video A16 11 + 12 Juli (salinan di Drive), 3.190 gambar frame lama (sudah di Roboflow; label `.txt`/`.json` disimpan), klip contoh Social Monkey. Disimpan: A5 12 Juli (demo), gambar validasi A5 15 Juli (`data/frames/ssd/Floor_utama_A5_15`, dipakai banding model), `models/backup/`.

### Kamis, 3 Desember 2026 (malam, lanjutan): fitur per ruangan, D11, P9, P7, jam buka Bali

1. **Keputusan user:** CCTV 1 dan 2 ruang makan punya fitur inti yang sama, tetapi CCTV 2 (Social Monkey, pintu masuk) mendapat garis pintu (`configs/demo_ruang_makan_sm.yaml`, R1 dihitung dari pintu) dan tanpa R19 (pelayan jarang terlihat). Dapur: D11 dibuat, D12 (pegawai dapur dibanding pelanggan) ditolak, D5 dicantumkan sebagai "Sedang dikembangkan". Parkiran: P9 dan P7 dibuat; P4 (lama parkir, misalnya motor dititip lalu ditinggal) hanya dicatat di `FITUR.md`; P6 (menghalangi jalur) terlalu sulit dengan sudut CCTV sekarang.
2. **D11 jam dapur paling sibuk / P9 jam parkir paling ramai:** `StatsService` `kitchen.peak_hour` (rata-rata pegawai tertinggi per jam dari `kitchen_staff`) dan `parking.peak_hour` (kendaraan masuk terbanyak). Kartu di Laporan.
3. **P7 kendaraan di luar jam buka:** `Parking.update(..., is_open)` mengirim `parking_after_hours` setiap jumlah kendaraan saat tutup bertambah (diam ≥ 3 dtk), foto buram seluruhnya ke Telegram, `counts_json.after_hours` → banner di Beranda, jumlah kejadian di Laporan.
4. **Jam buka 07:00–22:00** (`configs/detection.yaml`, bot `RCIS_OPEN_HOUR`/`RCIS_CLOSE_HOUR`), rekap Telegram 22:30. Dasar: kafe/restoran Bali umumnya buka 07:00–07:30 dan tutup 21:00–22:00 (Sea Circus 07.30–22, Breeze 07–21, Warung Sika 09–21; Social Monkeys Ubud 08–19 menurut Chope).
5. **Demo parkiran:** `scripts/buat_klip_demo.py` memotong `uji_16` jadi klip DVR jam 07, 12, 18 dan klip malam 22:30 (abu-abu, gelap, sedikit noise seperti kamera IR) di `data/videos/parkir_demo`. **Jamnya simulasi** (dari nama file). Mobil tetap terdeteksi di klip malam (10 vs 9 di klip siang, YOLO11s conf 0,35).
6. **Klip CCTV 2 diganti nama** `..050425` → `ch14_20261107120425.mp4`: jam DVR salah, dan jam 05 di luar jam buka sehingga alert "di luar jam buka" akan terkirim terus.
7. **Video dapur untuk D11 belum bagus:** dihitung per 6 dtk dengan YOLO11s, `uji_18` rata-rata 0,6–1,1 orang per menit sepanjang 16,7 mnt, `uji_17` 0,0–1,6 (penuh spanduk iklan), `uji_13` 1–2. Tidak ada jam yang terlihat jelas "sibuk". Tidak ada alat pembuat video AI di sesi Claude; video stok gratis (Mixkit) bergaya sinematik, bukan CCTV.
8. **`rcis_demo`:** centang CCTV 2 (tanpa R19), 3 (+D11), 4 (+P7, P9) diubah langsung (`apply_layout` sengaja mempertahankan centang).
9. **Video dapur demo (lanjutan, user pilih cari CCTV asli di YouTube):** `yt-dlp` dipasang di venv sementara scratchpad (37 MB, bukan di project). Dicek: kamera wajan Osaka `VRdfkjdIu7k` (1 orang, terlalu dekat), siaran 12 jam ramen `vOPfQMfWCsk` (hanya panci, tutup malam, dihapus), close-up wajan `0SlDe45xnGo`/`5lvJ9oE7KYg`, video promosi Dahua. Dipakai `mXDr9x9xDUw` (CCTV dapur restoran Vietnam dari atas, 32 dtk, 6–7 orang) → `data/videos/uji_19_dapur_vietnam.mp4`. `scripts/buat_klip_demo.py` membuat `data/videos/dapur_demo`: jam sepi dari `uji_13` (1–2 orang), jam sibuk dari `uji_19`; 12:00 penuh sibuk, 11/13/18 setengah. Rata-rata orang per klip (YOLO11s, 10 frame): 07 1,8 / 09 1,7 / 11 3,7 / 12 5,4 / 13 3,7 / 15 1,6 / 18 3,7 / 21 1,7. Kekurangan: tampilan dapur berganti antar jam (tidak ada video gratis satu dapur yang punya jam sepi dan sibuk), jam di layar video asli (07-19-2022 12:08, 2023-11-11 10:11) tidak cocok dengan jam simulasi. CCTV 3 demo memakai folder ini.

### Kamis, 3 Desember 2026 (malam, uji + meja digabung)

1. **Uji demo 4 CCTV (Telegram mati, `RCIS_DEMO_KEEP=1`, satu CCTV aktif bergantian):** CCTV 4 parkiran: P7 terkirim saat klip 22:30 mulai (foto buram), Laporan `after_hours_alerts` 1, P9 jam ramai 12 (4 mobil masuk). CCTV 3 dapur: D11 jam tersibuk 12 (rata-rata 7,4 orang). Tanpa error dan tanpa peringatan suhu (load 1,0–1,7).
2. **Tab Laporan "Kemarin" kosong:** `rcis_demo` hanya berisi data 3 Des; data 2 Des (ada di cadangan `data/backups/rcis_demo_2026-12-02.sql` dan `rcis_demo_sebelum_4cctv_2026-12-03.sql`) tidak ada lagi, penyebab pasti belum ketemu. `uji.sh demo` tanpa `RCIS_DEMO_KEEP=1` mengosongkan `rcis_demo`, dan demo selalu menulis tanggal hari ini. Untuk presentasi 4 Des: "Kemarin" = data demo 3 Des.
3. **Meja (permintaan user):** (1) meja yang dikembalikan ke tempatnya mendapat nomor lamanya lagi (dulu nomor baru, riwayat terpecah); (2) dua meja atau lebih yang digabung tamu dan terbaca satu kotak = `meja_4+6`, dihitung satu rombongan, dicatat sekali di menu Peringatan "Meja digabung tamu" (tidak ke Telegram supaya tidak ramai); dipisah lagi = nomor asli kembali. Riwayat lama tiap meja tetap; data baru melanjutkan, tidak mulai dari nol. Belum diuji dengan video asli (belum ada rekaman meja digabung); meja rapat yang masih terbaca 2 kotak tetap 2 meja. 2 test baru, 167 test Python + 67 test Laravel lulus.
4. **NVIDIA LocateAnything-3B (saran mentor):** dibandingkan dengan YOLO dari model card (lihat `rancangan_ide/LOCATEANYTHING_VS_YOLO.md`).


### Minggu, 6 Desember 2026: menuntaskan PEKERJAAN.md (bagian yang tidak butuh label/keputusan user)

1. **`rancangan_ide/PEKERJAAN.md`** dibuat (daftar kerja untuk agen; status per tugas di bagian 5). Keputusan user: tanpa kelas minuman, parkiran prioritas rendah.
2. **Beres-beres:** test kecepatan refresh meja memakai waktu CPU (`894eab2`, issue #9); `scripts/ambil_data.py` mengunduh video sumber dapur/parkir + Social Monkey lalu membuat klip demo otomatis (`57cbf59`, issue #5).
3. **Pelayan vs tamu (issue #3):** `staff_decision` = satu fungsi aturan staf (zona/banyak meja menang; suara tamu yang jelas ≤ 0,3 membatalkan kunci kotak `waiter`; histeresis 0,4). Klasifikasi staf/tamu per track (`models/staff_classifier.mlpackage`, opsional: tanpa file = aturan lama persis). Notebook `training/colab/train_staff_classifier.ipynb` + `_kaggle` (`4f92f8d`, `441e3dd`). Belum dilatih.
4. **Alat ukur gold set:** `scripts/rekam_deteksi.py` (rekam deteksi sekali tanpa piksel ke `data/eval/`), `scripts/lembar_label.py` (lembar gambar per track di luar repo + template gold), `scripts/putar_ulang.py` (putar ulang aturan/ambang/tracker, skor M1–M7 + Wilson 95%) (`0c52abd`). Uji asap 10–30 frame A5 12 Jul berhasil, suhu normal. Gold set belum diisi.
5. **Piring di potongan meja (T3.3):** meja yang menunggu makanan dipotong dan dideteksi ulang, bergiliran (`345158d`). Mati bawaan (`models.table_crop_max: 0`) sampai panas dan M4 diukur.
6. **Jenis kelamin/usia per sesi meja (issue #10):** kolom baru `table_sessions.composition` (JSON hitungan saat meja paling penuh; staf tidak dihitung; tamu bolak-balik tidak dobel). Laporan/PDF/Excel memakai angka ini (`a35a571`). Migrasi `2026_12_06_000000_table_session_composition`; DB asli `rcis` perlu backup + `php artisan migrate` (belum dijalankan).
7. **Bot:** `/status N`, `/rekap N` per CCTV (`698f100`).
8. **Detektor orang khusus CCTV (T4.1):** notebook `training/colab/train_person_detector.ipynb` + `_kaggle`: label guru YOLO11x 1280 + TTA di frame dataset sendiri (tanpa 12 Jul) + kotak `waiter`, audit, murid YOLO11s 960 (`c984b6e`). Belum dilatih.
9. **Restoran baru (T5.1):** `rancangan_ide/RESTORAN_BARU.md`.
10. **Diuji:** 190 test Python + 68 test Laravel (460 assertion) lulus. Data asli tidak disentuh. Semua commit belum di-push.
11. **Pelayan CCTV 2 (Social Monkey, kaos hitam; permintaan user):** notebook staf sekarang membuat potongan per restoran, membatasi tamu 2× staf per restoran, dan mengeluarkan frame DVR 04:45–05:30 7 Nov (61 kotak pelayan dari 595, termasuk klip demo CCTV 2) dari training sebagai validasi Social Monkey. Hasil dilaporkan terpisah: ketepatan staf + Wilson 95%, tangkapan, dan tamu dicap staf (tamu berbaju hitam).
12. **Model staf pertama terpasang (siang):** `staff_classifier.pt` dari Colab (40 epoch, akurasi validasi top-1 0,941) → `models/staff_classifier.pt` + CoreML `models/staff_classifier.mlpackage` (128, FP16, venv `/tmp/cml`). CoreML vs `.pt` di 19 potongan orang A5 12 Jul (di memori): label sama 19/19, selisih P(staf) maks 0,007. Mesin memuat CoreML. Angka per restoran (Baba Bistro / Social Monkey) belum diterima dari user; M1/M3 belum diukur dengan gold set.
13. **Menunggu user:** training 2 notebook baru, label gold set 12 Jul, labeling dataset v8 (contoh negatif tamu, pelayan terlewat, piring), keputusan LICENSE AGPL, gender/usia (T5.2), ReID.

### Minggu, 6 Desember 2026 (malam): target Desember dan fitur disepakati

1. **Target akhir Desember** (permintaan user): `rancangan_ide/TARGET_DESEMBER.md` berisi kekurangan project per 6 Des dan target mingguan sampai 31 Des. Tujuannya RCIS siap pasang di mini PC, lalu diuji di restoran asli.
2. **Keputusan fitur (user):**
   1. Ruang makan: tidak ada yang dihapus.
   2. R11 berganti nama "Jumlah orang per meja" di Laporan, PDF, Excel, dan form CCTV.
   3. Dapur: D1, D2, D11 tetap, ditambah D12 dan D13. D3, D4, D5 (piring di meja saji) dihapus karena tidak ada video meja saji untuk bukti.
   4. Parkiran: semua fitur yang sudah ada tetap, termasuk P2/P3 sebagai "uji coba".
   5. Ide yang belum dibuat tidak dikerjakan.
   6. Arsip fitur yang dihapus beserta cara menghidupkannya lagi: `~/Documents/RANCANGAN_RCIS/FITUR_DIHAPUS.md` (di luar repo).
3. **D12, orang di dapur di luar jam buka:** memakai alert `after_hours` yang sudah ada. Di CCTV dapur alert ini hanya dikirim kalau D12 dicentang (`camera.after_hours_people` → `SecurityConfig.after_hours_people`). Dapur tetap tahu jam tutup untuk D2.
4. **D13, beban dapur per jam (Laporan):** pelanggan duduk dari semua CCTV ruang makan dibagi rata-rata pegawai dapur di jam yang sama (`StatsService` `kitchen.load`). Jam tanpa pegawai tercatat ditulis "-". Angkanya juga masuk kolom Excel "Pelanggan per pegawai dapur".
5. **Sepeda di parkiran:** YOLO bawaan sekarang ikut mendeteksi sepeda (kelas COCO 1). Kotak "motor" yang menumpuk sepeda (IoU ≥ 0,5) dengan skor lebih rendah dari skor sepeda dibuang, lalu semua kotak sepeda dibuang (`camera.drop_bicycles`). Sepeda tidak masuk P1/P3/P7/P8. Belum diuji di video yang berisi sepeda.
6. **Kode dapur yang dihapus:**
   1. Pencocokan piring, alert `plate_waiting`, dan gambar piring di `kitchen.py`.
   2. `kitchen_path` dan `plate_*` di settings.
   3. Zona `pass` di `draw_zones.py`.
   4. Angka piring di Beranda dan Laporan.
   5. Lanjutan (permintaan user: "yang dihapus jangan tersisa di web/kode"): migrasi `2026_12_06_000001_drop_removed_features` menghapus tabel `kitchen_plates` dan kolom `table_sessions.greeted_at` (sisa R13). `rcis.sql` disunting tangan (tabel, kolom, baris migrasi 15) karena MariaDB sementara tidak dijalankan. `memdb.py` dan daftar tabel `storage.py` ikut diubah. Pilihan `MODEL = "dapur"` + api/asap dihapus dari `train_kitchen_and_table_state*.ipynb` (bawaan sekarang `parkir`). Label alert `plate_waiting`/`not_greeted` juga dihapus. DB asli belum dimigrasi: ikut migrasi 7 Des (backup dulu).
7. **R1 pengunjung:** kode garis pintu sudah ada (CCTV 2 memakainya). Untuk CCTV 1 A5, tempat masuk tamu dicari dari rekaman deteksi gold set 7 Des. Satu frame 12 Juli sudah dilihat: tangga tidak tampak di gambar.
8. **Diuji:** 185 test Python + 69 test Laravel lulus. Jumlah test Python turun dari 190 karena test piring dapur ikut dihapus.
9. **File `.md` dirampingkan** (permintaan user: "rampingkan md nya"). Folder `rancangan_ide/` dari 19 file jadi 13.
   1. Diarsipkan ke `~/Documents/RANCANGAN_RCIS/` (di luar repo): `ANALISIS_9_CASE.md`, `RANCANGAN_DAPUR_POS.md`, `PROGRES_MENTOR_28NOV_3DES.md`, `LOCATEANYTHING_VS_YOLO.md`. Ringkasan LocateAnything pindah ke `LANDASAN_TEORI.md` bagian 3.2. Skrip bukti magang `buat_bukti.py` sekarang membaca PROGRES_MENTOR dari folder arsip.
   2. `NOTULEN.md` + `DATA_TRAINING.md` digabung jadi `rancangan_ide/DATA.md` (bagian 1 = data yang dicari tim, bagian 2 = dataset siap training dan video uji).
   3. `TELEGRAM.md` pindah ke `PANDUAN_DASHBOARD.md` bagian 5. Aturan gaya MD untuk manusia sekarang "seperti `PANDUAN_DASHBOARD.md`".
   4. Referensi di `CLAUDE.md`, `AGY.md`, `.agents/`, notebook Colab, dan file rancangan lain ikut diganti. Isi `PANDUAN_DASHBOARD.md` yang masih menyebut D3/D4 diperbarui ke fitur dapur sekarang (D1, D2, D11, D12, D13).

## 7 Desember 2026: Model orang & staf baru, aturan pelayan vs tamu, garis pintu, editor meja

1. **Model orang baru (`person_detector.pt` → `person_detector.mlpackage` CoreML 960 FP16):** dipasang di `configs/detection.yaml`. Uji 20 frame 12 Juli vs `yolo11s` bawaan: deteksi lolos ambang tracker `≥ 0,35` naik dari 71 menjadi 99 (+39%), rata-rata skor 0,465 → 0,691, kecepatan 34,4 → 45,2 FPS.
2. **CoreML tambahan:** `yolo11n-pose.mlpackage` (`PoseWrists` di `cleaning.py`) dan `vehicle_detector.mlpackage` diekspor agar seluruh model aktif memakai Neural Engine.
3. **Model staf baru (`staff_classifier.pt` → `staff_classifier.mlpackage` CoreML 128 FP16, top1 val 0,923):** model 6 Des dicadangkan ke `models/backup/staff_classifier_2026-12-06.*`. Notebook `training/*/train_staff_classifier*.ipynb` diperbaiki regex `chNN_202611...` dan penyeimbangan `bb` vs `sm` (`tamu ≤ 1,5 × staf`).
4. **Aturan pelayan vs tamu (`analytics.py`, `gender.py`, `pipeline.py`):**
   1. `STAFF_MIN_VOTES` diturunkan ke 3, `STAFF_VOTE_ON` 0,75, `STAFF_VOTE_HOLD` 0,50, serta pengaman duduk `has_sat` (tamu duduk ≥ 60 detik tidak dipromosikan oleh noise).
   2. Saat `staff_classifier` aktif, `waiter_share` menunggu `STAFF_MIN_VOTES` agar tamu bergaun tidak berkedip `PELAYAN` di detik awal.
   3. `GenderVoter.update(..., skip_crowded=True)` melewati kotak orang yang saling bertumpuk (`IoU ≥ 0,30`) saat voting staf agar pelayan yang berdempetan dengan tamu tidak diracuni suara `tamu`.
   4. Hasil uji replay 1.500 frame 12 Juli (`rekaman_12jul_newstaff.pkl` + `gold_12jul.yaml`): ketepatan staf `M1 = 92,5%` (1.942/2.099), tangkapan staf `M2 = 79,3%` (1.942/2.449), tamu bergaun salah dicap staf `M3 = 0,0%` (0/485). Di CCTV 2 Social Monkey (`gold_socialmonkey.yaml`, 300 frame): `M2` masih `0,0%` (0/53) karena pelayan berkaos hitam mirip tamu.
5. **Tracking & garis pintu `R1`:** `lost_track_buffer_frames` 50 → 150, `relink_max_distance` 0,3 → 0,4. Garis `pintu` ditambah di `configs/demo_ruang_makan_a5.yaml` (replay: 2 tamu masuk vs 12 `visits` tanpa pintu).
6. **Editor Kotak Meja di web:** `/snapshot.jpg` di `src/rcis/web/__init__.py`, muat ulang zona pada `kenali_meja_cctvN` di `pipeline.py`, `POST /cctv/{cam}/meja` di `CameraController.php`, dan modal "Atur kotak meja" di `dashboard.blade.php`.
7. **Diuji:** 185 test Python + 70 test Laravel (470 assertion) lulus; suhu Mac aman (`pmset -g therm`).

## 12 Desember 2026: audit model, perbaikan pelayan vs tamu

1. **Audit model (dari metadata `.pt`):** orang `person_detector` mAP50 0,945, restoran v7 mAP50 0,943, staf Baba Bistro top1 0,923, kendaraan mAP50 0,969 = baik. Lemah: `staff_socialmonkey` top1 0,85, usia 0,769, gender 0,81.
2. **Penyebab Social Monkey sulit (terukur):** label pelayan kamera ch14 (CCTV 2) hanya 31 kotak dari 595; rata-rata P(staf) pelayan di gold set 0,46 (tamu 0,04), jadi model ragu; kotak `waiter` detektor restoran hanya muncul 2 dari 17 putaran pada pelayan SM. Ukuran bukan penyebab utama (hanya 4% kotak pelayan < 12% tinggi gambar). Gold set SM sangat kecil (3 pelayan, 53 kotak).
3. **Perbaikan `has_sat`:** pelayan yang berdiri > 60 detik di satu meja dulu berubah jadi tamu (perubahan agy memindahkan `has_sat` keluar dari syarat duduk). Sekarang `has_sat` hanya untuk orang yang duduk dan belum terkunci staf. Test `test_waiter_standing_long_at_a_table_stays_staff`.
4. **Kunci kotak `waiter` dipakai lagi saat model staf aktif**, kecuali model staf yakin tamu (≥ 3 suara, P ≤ 0,30). Kotak `waiter` mengenai pelayan 69% putaran vs tamu 10% di CCTV 1. Replay (`scripts/putar_ulang.py`): CCTV 1 M1 0,790 → 0,795 (2133/2684), M2 0,848 → 0,871 (2133/2449), M3 tetap 0/485; CCTV 2 (`cfg.staff_vote_on=0.55`, `cfg.staff_vote_hold=0.40`) tetap M1 0,857 (42/49), M2 0,792 (42/53). Catatan: M1 7 Des 92,5% sudah turun ke 79% sebelum perubahan hari ini.
5. **Notebook `training/colab/train_staff_dari_video.ipynb`:** validasi dulu dibagi per gambar sehingga gambar orang yang sama ada di latih dan validasi (skor terlalu bagus). Sekarang dibagi per orang (ID utuh).
6. **Dokumen:** `rancangan_ide/PARAMETER.md` (daftar parameter), `rancangan_ide/ANALISIS_9_CASE.md` dikembalikan dari arsip.
7. **Diuji:** 196 test Python lulus. Replay: `--set cfg.staff_vote_hold` wajib diisi untuk CCTV 2 (CLI mengisinya otomatis dari `--staff-vote-on`, replay tidak).
8. **Penanda pelayan (ide mentor):** uji warna seragam asli di CCTV 1 (1.874 kotak, di memori): badan bawah gelap menangkap 48% kotak staf dengan 3% tamu salah, kaos putih lemah. Jadi seragam sekarang tidak cukup. Dipasang `--staff-marker` (rompi/celemek warna mencolok, tanpa training) di `gender.py` + `cli.py` + `rekam_deteksi.py`, 3 test baru. Panduan: `rancangan_ide/PENANDA_PELAYAN.md`. 199 test Python lulus. Belum diuji dengan rompi asli.
9. **Uji penanda warna seragam asli (bukan rompi):** CCTV 1 warna gelap = 28% suara staf, 2% tamu (tidak dipasang). CCTV 2 navy, rekam ulang + replay: M1 0,857 → 0,253, M2 tetap 0,792 (tidak dipasang). Tambah `--staff-marker-share`. `rekam_deteksi.py` sekarang selalu memakai database memori; sebelumnya menulis ke `rcis` asli (ditemukan 17 kunjungan + 10 sesi uji tanggal 8 dan 10 Des di `rcis`, belum dihapus).
10. **P10 corong depan restoran (ide mentor, uji coba):** CCTV parkiran mencatat yang lewat di depan restoran (garis pintu bernama `jalan`), menoleh (model pose bawaan, tanpa training), melambat, dan masuk parkir (P1). Modul `src/rcis/passerby.py`, tabel `passersby` (migrasi `2026_12_12_000000_passersby`, `rcis.sql`, `tests/memdb.py`), Laporan parkiran, fitur `P10` "uji coba". Ditemukan saat test: pada 5 FPS orang/motor yang bergerak cepat putus pelacakannya, jadi parkiran dengan P10 jalan di 12 FPS. `rcis.sql`: 4 baris penutup `@OLD_*` yang membuat impor berhenti sebelum daftar migrasi dihapus (diuji di MariaDB sementara: 16 migrasi tertandai). 206 test Python + 71 test Laravel lulus. Belum diuji dengan video jalan asli; DB `rcis` asli belum dimigrasi.
11. **Database `rcis` asli dimigrasi dan dibersihkan:** backup `data/backups/rcis_sebelum_passersby_2026-12-12.sql`, lalu migrasi sampai `2026_12_12_000000_passersby` (ikut menjalankan 2 migrasi 6 Des yang tertunda; diperiksa, tidak ada data hilang). Atas perintah user semua data uji dihapus (backup `data/backups/rcis_sebelum_hapus_data_uji_2026-12-12.sql`): `visits` 48, `zone_events` 105, `table_sessions` 14, `line_crossings` 3; tinggal `cameras` + `users`. `CLAUDE.md` diringkas 49 KB → 15 KB (versi lengkap di `~/Documents/RANCANGAN_RCIS/CLAUDE_lengkap_2026-12-12.md`), `data/siap_upload_drive/` masuk `.gitignore`.
12. **Ketepatan staf CCTV 1 turun 92,5% → 79,5%, penyebab ditemukan:** replay per commit menunjukkan turun di `004765e` (9 Des, kunci staf). Satu tamu (ID 92, satu suara sendiri P = 0,01) mendapat status pelayan yang lewat di dekat mejanya lewat relink ID, mewarisi kunci + suara staf, lalu tercatat PELAYAN 316/316 frame. Perbaikan di `_relink`: hanya serah terima dari balik konter (`staff_exit`) yang membawa suara dan kunci staf; relink biasa tetap membawa `is_staff` tetapi kunci harus diraih ulang dari suara ID baru. Replay CCTV 1: M1 0,795 → 0,919 (2133/2322), M2 tetap 0,871, M3 tetap 0/485. CCTV 2 tidak berubah (M1 0,857, M2 0,792). Test `test_ordinary_relink_keeps_staff_but_not_the_lock_or_the_votes`; 207 test Python lulus.
13. **Perbaikan hasil audit kode (12 temuan):**
   1. Bot Telegram: alert makanan telat (R6) dan `/tugas` sekarang untuk setiap CCTV ruang makan (dulu hanya CCTV 1), menyebut nama CCTV; `/meja` menyebut CCTV bila nama meja ada di dua CCTV. Kiriman alert yang gagal (internet putus) disimpan dan dicoba lagi, tidak hilang.
   2. Laporan semua CCTV digabung: `meja_1` CCTV 1 dan `meja_1` CCTV 2 dihitung dua meja (perputaran meja dulu 2× lipat).
   3. Retensi 30/365 hari tetap jalan bila CCTV 1 adalah dapur atau parkiran (dulu `live_only` membuang `DELETE`).
   4. Komposisi gender/usia meja: tamu yang ID-nya pecah (relink) tidak lagi jadi "tidak diketahui".
   5. P10: riwayat posisi dibatasi 600 per objek (mobil parkir dulu menumpuk ±43 ribu baris per jam), model pose paling banyak 2× per detik per orang.
   6. R15: dua jadwal bersih dengan nama sama dulu mengirim alert di setiap frame; kirim Telegram R15 sekarang di thread (video tidak berhenti).
   7. Backup ikut tabel `cameras`, ditulis ke `.tmp` dulu (backup gagal tidak merusak file hari itu); CCTV 2–4 mengirim baris tertunda saat dimatikan.
   8. Bagian R1 di CSV yang tidak pernah jalan dihapus.
   9. Diuji: 213 test Python + 74 test Laravel lulus (9 test baru, semua gagal dulu sebelum perbaikan). Belum diuji dengan mesin + Telegram asli.
14. **Model umum `umum_restaurant` (orang + piring, dilatih Colab 12 Des) diekspor, belum dipakai mesin:**
   1. `models/umum_restaurant.pt` + `models/umum_restaurant.mlpackage` (CoreML 960 FP16). Kelasnya hanya `person` dan `plate_food`, tanpa `table` dan `waiter`, jadi `restaurant_detector` tetap dibutuhkan untuk meja sampai `khusus_meja` ada.
   2. Banding cepat tanpa label benar (45 frame tengah klip, orang ≥ 0,35, piring ≥ 0,20): Baba Bistro A5 12 Jul orang 153 kotak (conf 0,764) vs `person_detector` 144 (0,816), piring 4 vs 4; Social Monkey ch14 orang 113 vs 111, piring 27 vs 27. Hampir sama, belum ada bukti lebih baik.
   3. Belum dipasang di `configs/detection.yaml`: ganti detektor orang = ID track berubah = label gold set 12 Jul (per ID) harus diulang.
   4. `vehicle_detector.*` (tidak dipakai, `parking_model_path: ""`) dipindah ke `models/backup/vehicle_detector_2026-11-20_tidak_dipakai.*`.
15. **Kode mati dihapus (dicek vulture + grep, 44 baris):** waktu decode profiler yang selalu 0, `aspect_ratio`, `FrameData.is_valid`, variabel `CLIPS_ZIP`/`CLIPS_DIR` di `ambil_data.py`, setting `half_precision`, `tracker_type`, `minimum_consecutive_frames` (tidak pernah dibaca). `xywh` di `byte_tracker.py` dipertahankan (dibaca BYTETracker ultralytics). Tidak ada file Python/PHP/view yang tidak terpakai. 213 test Python lulus.
16. **Uji demo 4 CCTV (`bash scripts/uji.sh demo`, `rcis_demo`, 15:17–15:33) dan perbaikannya:**
   1. Semua CCTV jalan tanpa error (CCTV 1 ±22 FPS, dapur ±19, parkiran ±15), dashboard tanpa respons 500, Beranda tampil normal. Data masuk: CCTV 1 22 kunjungan + 2 sesi meja, CCTV 2 15 kunjungan + 4 sesi (1 makanan), dapur per jam, parkiran 3 lintasan gerbang.
   2. **Bot Telegram mengirim "mesin offline" palsu di demo:** CCTV yang sengaja dijeda (hemat panas) dianggap mati setelah 5 menit, dan "ruang makan penuh" CCTV 2 dikirim dari data live yang beku. Sekarang di mode demo bot hanya menilai CCTV yang sedang diputar, dan CCTV yang baru diaktifkan diberi waktu `offline_minutes` sebelum dinilai. 2 test baru.
   3. **Ukuran rombongan terhitung dobel (12 Jul, `meja_8`: 3, padahal 2 tamu):** ID tamu yang hilang tetap "duduk" sampai `visit_timeout`, lalu tamu yang sama muncul dengan ID baru. Sekarang `party_size` dan `composition` hanya menghitung tamu yang terlihat dalam 2 detik terakhir (`PARTY_SEEN_SECONDS`); meja tetap terisi selama tamu tertutup orang lain. Sisa kasus: ID tertukar ke pelayan yang berdiri di meja (tidak ditambal, gold set hanya 1 sesi).
   4. **Makanan yang datang dalam 20 detik pertama tidak pernah dihitung:** keputusan "piring sudah ada sebelum duduk" diambil saat sesi dibuka (setelah `sitting_min_seconds`). Sekarang waktu pertama piring terlihat dicatat per meja, piring dianggap lama hanya bila sudah ada sebelum tamu mulai duduk, dan waktu datang = saat piring pertama terlihat. 1 test baru.
   5. **`rekam_deteksi.py` tidak sama dengan mesin live:** analytics tidak pernah dibuat, jadi zoom meja untuk piring (`table_crop_max`) dan pelepasan suara staf saat relink tidak terekam. Sekarang analytics dibuat seperti `run()`, data yang direkam = yang diterima aturan, dan `security` dimatikan (tanpa Telegram, tanpa foto ke `data/alerts/`). Rekaman baru `data/eval/rekaman_socialmonkey_v6.pkl`.
   6. **Suara staf ID lama dibuang terlalu cepat saat relink** (perubahan 12 Des pagi): tracker bisa memakai ID itu lagi (`_take_back`), lalu 3 suara baru menentukan semuanya. Sekarang suara ID lama dilepas saat kunjungan pemegang statusnya selesai. 1 test baru, 1 test lama disesuaikan.
   7. Replay: CCTV 1 tetap M1 0,919, M2 0,871, M3 0/485. CCTV 2 rekaman lama v4 tetap M1 0,857 (42/49), M2 0,792; rekaman v6 (setara live) M1 0,688 (44/64), M2 0,830 (44/53). Penurunan M1 v6 berasal dari 1 tamu (ID 4) yang dipakai lagi oleh tracker setelah 42 detik. Dugaan: ini efek `--stride 6` (buffer tracker 150 frame = ±60 detik, di live ±12,5 detik), jadi angka live sebenarnya di antara keduanya; perlu label ulang untuk memastikan.
   8. Makanan CCTV 2 (M4 0/2): detektor tidak melihat piring di `meja_2`/`meja_3` pada 12:04:36–40 (piring hanya terdeteksi di meja belakang), jadi ini batas model, bukan aturan.
   9. Dicatat, tidak diubah: `rcis_demo` CCTV 3 masih mencentang D3/D4 yang sudah dihapus (database asli bersih); P3 parkiran penuh tidak bisa jalan di demo karena slot dihapus 26 Nov dan `parking_capacity` 0.
   10. Diuji: 216 test Python + 76 test Laravel lulus.
17. **Pelayan = model staf + warna seragam asli bersamaan (permintaan user, sore):**
   1. Warna seragam diukur dari kotak berlabel (potongan di memori, tidak disimpan), dengan potongan badan yang sama dengan `marker_share`. CCTV 1: gelap ≥ 15% badan = 44,6% kotak staf vs 2,8% tamu. CCTV 2: navy ≥ 10% = 13,7% staf vs 0,4% tamu (hanya 51 kotak staf). Kaos putih CCTV 1 lebih lemah (47,8% vs 4,3%).
   2. `models.staff_marker_weight` / `--staff-marker-weight`: warna yang terlihat **ditambahkan** ke log-odds model staf (log berapa kali lebih sering dipakai staf), hanya ke arah staf. Tanpa angka = perilaku rompi lama (warna menimpa model). Preset baru `seragam_gelap` (2.77) dan `seragam_navy` (3.5) di `gender.py`. Test `test_uniform_marker_strengthens_the_model_but_does_not_overrule_a_sure_guest` (gagal dulu).
   3. Rekaman baru `rekaman_12jul_v7.pkl` / `_v7_seragam.pkl`: deteksi mentah identik dengan rekaman 7 Des, tetapi ID tracker berbeda sejak frame 515, jadi label dipindah lewat kotak yang sama ke `data/eval/gold_12jul_v7.yaml` (34 ID; angka lama terulang: M1 0,918).
   4. Hasil replay CCTV 1: M1 0,918 → 0,919, **M2 0,872 → 0,881** (2153/2445), M3 tetap 0/485. CCTV 2 (`rekaman_socialmonkey_v7_seragam.pkl` vs v6): tidak berubah (M1 0,688, M2 0,830): navy terlalu jarang terlihat di pelayan.
   5. Kesimpulan: seragam asli aman sebagai penguat tetapi tambahannya kecil; lonjakan nyata butuh rompi warna mencolok (`PENANDA_PELAYAN.md`) atau data pelayan dari restoran itu sendiri. Demo CCTV 1 (`uji.sh demo`, `demo.py`) sekarang memakai `seragam_gelap` 2.77; CCTV 2 tidak.
   6. Replay mencetak `pelanggan_duduk` (jumlah party_size vs gold) dan `masuk_pintu` untuk pekerjaan hitung pelanggan berikutnya. 217 test Python lulus.
18. **Hitung pelanggan dibuat pas (permintaan user: "20 orang jangan jadi 25–30"):**
   1. Dicek lewat gambar potongan (di scratchpad, dihapus setelah dipakai). CCTV 2: garis `pintu` di `demo_ruang_makan_sm.yaml` bukan pintu masuk asli (pintu asli di kanan atas dekat jalan); tamu teras tidak melewatinya, pelayan bolak-balik. Jadi hitung pintu di kamera ini tidak bisa dipakai.
   2. **Tamu duduk dobel, penyebab 1 (CCTV 1 `meja_8`):** satu tamu dapat dua kotak sekaligus (badan utuh ID 26 + badan terpotong meja ID 81), lalu tracker gonta-ganti ID tiap detik. Relink tidak bisa menyatukannya karena keduanya hidup. Sekarang kotak yang ≥ 90% berada di dalam kotak lain yang hampir selebar itu = satu badan (`_one_per_body`). Tamu yang duduk di belakang orang lain hanya ±75% tertutup, jadi tetap dihitung.
   3. **Penyebab 2:** ID 81 kemudian di-relink ke orang jauh di belakang meja (ID 87); status "duduk di meja_8" ikut terbawa selama masa tenggang zona 2 dtk. Sekarang rombongan hanya menghitung ID yang saat terakhir terlihat memang menempel di meja itu.
   4. Hasil replay: CCTV 1 pelanggan duduk 3 → **2 (gold 2)**. CCTV 2 tetap 12 (gold 10), tetapi gambar menunjukkan gold yang kurang: `meja_1`+`meja_2` = 4 tamu satu rombongan (gold 3), `meja_4` terlihat 5–6 orang (gold 4). Hitungan saya dari gambar 12–13. M1/M2/M3 staf tidak berubah.
   5. **Dashboard/Laporan/Telegram:** tanpa garis pintu, "Pengunjung" sekarang = tamu duduk di meja (jumlah `party_size`), bukan potongan jejak (`visits`, CCTV 1 19 jejak untuk 8 orang, CCTV 2 28 untuk 15). Grafik masuk/keluar ikut sesi meja (duduk/pergi). `visitors_source` = `duduk`.
   6. Diuji: 219 test Python + 76 test Laravel lulus.

## 13–14 Desember 2026: laporan magang, blur video live, tim 4 orang

1. **Laporan magang versi FIKS (di luar repo, `~/Documents/KEBUTUHAN MAGANG/FIKS/`):** laporan akhir final + logbook dua versi (Senin–Minggu, dan Senin–Jumat dengan Sabtu–Minggu libur). Fakta mitra dicek ke situs resmi guestpro.id; referensi dicek lewat DOI. Judul BAB memakai "page break before" agar tata letak tidak bergeser di Word Online.
2. **Blur video live (`blur_people` di `security.py`):** kepala orang yang terdeteksi diburamkan sebelum kotak digambar; kendaraan tidak. Berlaku untuk video live, jendela tampilan, dan `--save`. Dicek di 1 frame Social Monkey (11 orang, kepala buram). 1 test baru, 220 test Python lulus.
3. **Blur video live dimatikan selama uji dan demo (keputusan Risky 14 Des):** `security.live_blur: false` di `configs/detection.yaml`. Ubah ke `true` saat dipasang di restoran. Foto peringatan tetap diburamkan.
4. **Dashboard dari HP:** sudah bisa tanpa kode baru (mesin terbuka ke jaringan karena `RCIS_WEB_PASSWORD` terisi, dashboard `0.0.0.0:8080`, `RCIS_ENGINE_SECRET` sama). Belum dicoba dari HP sungguhan; firewall Mac aktif, jadi izinkan `php`/`python` saat ditanya.
5. **Tim 4 orang:** Atha (Universitas Udayana) bergabung dan memegang parkiran (`parking.py`, `passerby.py`, kode `P*`, branch `fitur/parkiran`); Ryan dapur saja (`fitur/dapur`); Fajar data. `rancangan_ide/PEMBAGIAN_TUGAS.md` ditulis ulang, README, STATUS_PROJECT, TARGET_DESEMBER, AGY.md, PARAMETER.md, dan aturan agen diperbarui.
6. **Menunggu:** rekaman restoran baru dari Fajar (13 Des) belum ada di Drive, jadi uji "sebelum training" belum bisa jalan.
7. **Diuji:** 220 test Python + 76 test Laravel lulus.

## 16–17 Desember 2026: label 4 orang, model restoran baru, aturan makanan datang

1. **Label tim selesai:** 740 frame dibagi 4 orang (Risky, Ryan, Fajar, Atha @185), dilabeli agy (Gemini) per batch 12 frame dan dicek Claude. Meja posisi tetap ditambah (`meja_tetap.py`), 17 frame ch02 dibuang (lensa tertutup). Ekspor `ekspor.py`: 723 frame (train 611, valid 112, split per klip), dataset Kaggle private `agusrisky/rcis-label`.
2. **Training (Kaggle, `training/kaggle/train_rcis_label_tim_kaggle.ipynb`):** yolo11s COCO, 960 px, 120 epoch (0,68 jam), terbaik epoch 96. Valid 112 gambar: mAP50 0,843 / mAP50-95 0,652 (waiter 0,872, table 0,980, plate_food 0,676). Model lama v7 di data valid yang sama: 0,540 / 0,467 (catatan: aturan label kita, v7 dilatih aturan Roboflow).
3. **Gold 12 Jul (1.500 frame A5):** staf M1 87,9% → 88,3%, M2 79,7% → 82,7%, M3 0% tetap. Model baru melihat meja ruang belakang (`meja_10`), jadi 2 sesi duduk tambahan di sana (orang berbaju putih, tamu atau staf belum pasti).
4. **Masalah makanan ditemukan:** kelas `plate_food` juga berisi gelas/botol (FRAME.md 4.3, juga label Roboflow lama), tangan dan serbet terdeteksi 0,20–0,30. Akibatnya kedua model mencap "makanan datang" terlalu cepat (klip A5 20 Jul 19:47–20:20: rombongan 2 dicap 19:47–19:51, catatan Fajar 20:12:50; rombongan 3 yang tidak makan di A5 dicap makan).
5. **Perbaikan (commit `f7bb47e`):** makanan datang hanya untuk kotak lebar (lebar ≥ 1,2 × tinggi), conf ≥ 0,35, diam 60 detik (`food_min_aspect`, `food_arrival_conf`, `food_arrival_seconds`). Hasil model baru: rombongan 2 tercatat 20:13:03 dan 20:15:21 (Fajar 20:12:50 / 20:15:29), rombongan 3 tidak dicap makan, meja botol 12 Jul tidak lagi dicap makan. Satu tanda belum pasti: `meja_7` 19:51:37 (benda kecil bulat krem). Baru 3 meja berjam catatan: belum cukup untuk persen.
6. **Model baru dipasang 17 Des:** `models/restaurant_detector.pt` + `.mlpackage` (CoreML 960 FP16). Cadangan: `models/backup/restaurant_detector_kaggle_v7_2026-12-03.*`. `umum_restaurant.*` (tidak dipakai kode) dipindah ke `models/backup/umum_restaurant_2026-12-12_tidak_dipakai.*`. Kembali ke v7: salin dua file cadangan itu ke `models/restaurant_detector.*`.
7. **Diuji:** 239 test Python lulus; detektor dimuat lewat `RestaurantDetector` (CoreML) dan mendeteksi di frame 20 Jul.
