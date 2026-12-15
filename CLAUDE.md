# CLAUDE.md: konteks project RCIS untuk Claude

Ringkas sengaja (12 Des: dari 49 KB, dibaca tiap pesan). Versi lengkap lama: `~/Documents/RANCANGAN_RCIS/CLAUDE_lengkap_2026-12-12.md` dan riwayat git. Riwayat harian: `DOKUMENTATION.md`. Posisi project + bukti angka: `rancangan_ide/STATUS_PROJECT.md`. Target sampai 31 Des: `rancangan_ide/TARGET_DESEMBER.md`. Baca dokumen lain hanya bila tugasnya menyentuh topik itu.

| Dokumen (`rancangan_ide/`) | Isi |
|---|---|
| `RANCANGAN.md` | rancangan sistem + kontrak teknis |
| `FITUR.md` | satu-satunya daftar fitur (kode R/D/P), status, tampil di mana |
| `PARAMETER.md` | semua angka batas + parameter training |
| `PEKERJAAN.md` | daftar kerja agen, alat ukur gold set |
| `DATA.md` | data dicari tim, dataset, permintaan rekaman |
| `FAJAR.md` | tugas Fajar (+ agennya): rekaman HDD 14 Des, frame, unggah Roboflow, label, set uji 20 Jul |
| `PENANDA_PELAYAN.md` | rompi warna (`--staff-marker`), hasil uji |
| `RESTORAN_BARU.md`, `MULAI_DI_LAPTOP_BARU.md`, `PANDUAN_DASHBOARD.md`, `UNGGAH_ROBOFLOW.md`, `ALAT_DAN_BAHAN.md`, `PEMBAGIAN_TUGAS.md`, `LANDASAN_TEORI.md`, `ANALISIS_9_CASE.md` | pasang, setup, panduan pengguna/bot, Roboflow, biaya, tim, teori laporan magang, 9 case |

Folder utama hanya `README.md`, `CLAUDE.md`, `AGY.md`, `DOKUMENTATION.md`. `.md` baru boleh di `rancangan_ide/` (beri tahu user namanya). `.md` untuk manusia: gaya `PANDUAN_DASHBOARD.md` (bagian bernomor, daftar bernomor, kalimat sederhana, tanpa tabel). File agen (ini, `AGY.md`, `.agents/`) boleh bertabel. Agen Antigravity: `.agents/rules/rcis.md` + `.agents/skills/` (perbarui bersama bila aturan berubah).

## Project

RCIS (*Restaurant CCTV Intelligence System*), project magang **khusus restoran** (kantor dihapus 16 Nov, jangan dihidupkan). CCTV (RTSP / klip DVR) → mesin Python (MacBook Air M4, CoreML) → MySQL XAMPP `rcis` → dashboard Laravel + bot Telegram. Lokal, tanpa cloud. User (Risky) mahasiswa TI, pemula CCTV: **balas Bahasa Indonesia sederhana**. Claude = agen A (Risky); file Ryan (dapur), Atha (parkiran), Fajar (data) hanya dianalisis (`PEMBAGIAN_TUGAS.md`).

Lokasi per CCTV (dipilih di dashboard): ruang makan (tamu duduk, meja, makanan, pelayan vs tamu, usia/gender), dapur (D1/D2/D11/D12/D13), parkiran (P1/P2/P3/P7/P8/P9/P10).

## Aturan wajib

1. **Dilarang training model apa pun di Mac**, walau 1 epoch. Training hanya notebook `colab/` (Colab/Kaggle) yang dijalankan user. Ekspor CoreML boleh (venv `/tmp/cml`, lihat Perintah).
2. **Privasi:** tanpa face recognition / identifikasi individu, crop orang tidak disimpan ke disk, foto alert diburamkan. Usia + jenis kelamin boleh per kunjungan/sesi meja (sejak 20 Nov). Jangan menebak hubungan (keluarga, pasangan).
3. **Repo GitHub publik:** jangan pernah commit video, frame, potongan orang, rekaman `data/eval/`, atau zip data tamu (12 Des: agy pernah push foto CCTV asli di `pengujian/`). Cek `git status` sebelum commit; data tamu hanya lokal / Drive tim / Roboflow private.
4. **Rahasia:** jangan tampilkan isi `.env` / `dashboard/.env`. Cek nilai sebagai `(terisi)`/`(KOSONG)`. `RCIS_RTSP_URL` berisi password: cetak host:port saja. Password ke `mysqldump` lewat env `MYSQL_PWD`.
5. **Data user:** test tidak boleh menulis ke MySQL `rcis` asli, `data/backups/`, `data/alerts/`, `data/exports/`. Unit test: `tests/memdb.py` (`memory_storage()`). `scripts/rekam_deteksi.py` dan `putar_ulang.py` memakai database memori. Uji nyata: MariaDB sementara (Perintah). `uji.sh demo|video` memakai `rcis_demo`. Jangan jalankan `uji.sh`/`bersihkan.sh` saat user mungkin sedang demo. Backup dulu sebelum migrasi; **cek `php artisan migrate:status` dulu** (12 Des: migrate ikut menjalankan migrasi lain yang tertunda).
6. **Git:** commit tanpa trailer `Co-Authored-By`, tanpa `--no-verify`, **push hanya jika user minta**, tanpa `--force` kecuali user memutuskan.
7. Sebelum menghapus, mematikan, atau memasang sesuatu: jelaskan fungsi + dampak, tunggu konfirmasi untuk yang berisiko.
8. Kode minimal, pakai yang sudah ada. Logika baru tidak sepele = TDD (test gagal dulu). Pisahkan terverifikasi (sebut perintah/output) dari dugaan. Hitung ulang angka dari output.
9. **Panas MacBook Air (tanpa kipas):** jangan jalankan uji berat berulang tanpa perlu. Cek `pmset -g therm` sebelum/saat kerja berat; menghangat → turunkan beban 2× (stride/sleep), masih panas → 3×; ada peringatan → hentikan, istirahat 5 menit.

## Struktur kode

| Path | Isi |
|---|---|
| `src/rcis/cli.py` | `--rtsp`/`--webcam`/`--video PATH [--loop] [--realtime]`, `--camera N` (lokasi + fitur dari tabel `cameras`), `--web`, `--zones`, `--stride`, staf per CCTV: `--staff-model`, `--staff-imgsz`, `--staff-vote-on`, `--staff-marker`, `--staff-marker-share` |
| `src/rcis/pipeline.py` | per frame: deteksi → ByteTrack → detektor restoran (tiap `restaurant_every_n`) → gender/usia/staf (`GenderVoter`) → analitik / dapur / parkiran / passerby → alert. Backup 1 jam, retensi, `set_live` 5 dtk, sinyal `data/run/` |
| `src/rcis/analytics.py` | `RestaurantAnalytics`: kunjungan, relink, pintu, meja otomatis, duduk, sesi meja + `party_size`/`composition`, makanan, R14, `staff_decision` |
| `src/rcis/gender.py` | `GenderVoter(prefix gender/age/staff)`: voting per track; staf + penanda warna (`parse_marker`, `marker_share`) |
| `src/rcis/restaurant.py` | detektor `table`/`plate_food`/`waiter` (`models/restaurant_detector.mlpackage`, cadangan `.pt`) |
| `src/rcis/kitchen.py`, `parking.py`, `passerby.py`, `cleaning.py`, `security.py` | dapur; parkiran gerbang/slot/penuh/malam; P10 corong jalan; R15 bersih meja (+ `PoseWrists.keypoints`); alert + blur + Telegram |
| `src/rcis/camera.py` | `apply_features`, `apply_location` (parkiran = YOLO COCO kendaraan; + orang bila P10), `location_max_fps` (dapur/parkiran 5, parkiran P10 penuh), `drop_bicycles` |
| `src/rcis/storage.py` | MySQL (PyMySQL), antrian memori saat putus, `live_only` untuk dapur/parkiran, `backup()`, `purge_old()` |
| `src/rcis/video/file_source.py` | `FileVideoSource`, `ClipFolderSource` (klip DVR `chNN_YYYYMMDDhhmmss.mp4`, jam dari nama file) |
| `src/rcis/replay.py`, `scripts/rekam_deteksi.py`, `lembar_label.py`, `putar_ulang.py` | gold set: rekam deteksi sekali (tanpa piksel) → putar ulang aturan → skor M1–M7 |
| `src/rcis/web/` | FastAPI kecil: `/video` MJPEG, `/alert-snapshot`, `/snapshot.jpg` |
| `configs/detection.yaml` | semua angka batas. Zona: `configs/zones.yaml` (CCTV 1), `zones_cctvN.yaml`; demo: `configs/demo_*.yaml` |
| `scripts/` | `uji.sh` (demo/video/kamera), `demo.py`, `run_engine.sh`, `run_dashboard.sh`, `autostart.sh` (launchd), `bersihkan.sh`, `draw_zones.py`, `ambil_data.py`, `sample_frames.py`, `cari_kamera.py`, `inspect_camera.py`, `simpan_riwayat.py` (hook PreCompact) |
| `dashboard/` | Laravel 13 (PHP 8.5 Homebrew). `StatsService` (agregasi), `DashboardController` (Beranda tab CCTV), `CameraController` (lokasi, fitur, meja), Laporan (`report.blade.php`, PDF, Excel), `AlertController` (Peringatan), `TelegramBot` + `php artisan rcis:bot`. Fitur di `config/rcis.php` (`ready`/`trial`). Beranda per lokasi `/beranda/{ruang-makan,dapur,parkiran}`. Tampilan: Tailwind 4 + Alpine tanpa Vite; ubah kelas di Blade → `cd dashboard && npm run css`, commit `public/css/app.css` (PC restoran tanpa Node) |
| `colab/` | notebook training: restoran, orang (`train_person_detector*`), staf (`train_staff_classifier*`, `train_staff_dari_video`), umum restoran, meja, dapur/meja/parkir, gender, usia |

## Logika inti (angka di `configs/detection.yaml`, lengkap di `PARAMETER.md`)

- **Orang:** `models/person_detector.mlpackage` (YOLO11s dilatih CCTV, 960, CoreML; cadangan `.pt`), conf 0,10 + aktivasi track 0,35. Video: stride 2; RTSP: `max_fps` 12.
- **Tracking:** BYTETracker (`lost_track_buffer_frames` 150), relink ≤ 3 dtk (atau sampai `visit_timeout` bila IoU ≥ 0,5 di tempat sama).
- **Kunjungan:** sampai hilang > `visit_timeout_seconds`; terlalu singkat dibuang. Jangan dipakai untuk jumlah tamu Laporan (ID pecah ±2×).
- **Pelanggan = orang yang duduk di meja** ≥ `sitting_min_seconds` (20) dan bukan staf. Sesi meja buka saat duduk, tutup setelah kosong ≥ 60 dtk; `party_size` = maks. duduk bersamaan; `composition` = gender/usia saat meja paling penuh. "Pengunjung datang" R1 = lintasan pintu pelanggan bila garis pintu ada, selain itu tamu duduk (jumlah `party_size`). Rombongan: dua kotak satu badan (`_one_per_body`) = 1, hanya ID yang terakhir terlihat menempel di meja.
- **Pintu:** `doors` bernama di file zona, dihitung setelah ≥ 1 dtk di sisi baru. Di parkiran: pintu bernama `jalan*` = garis jalan P10, lainnya gerbang P1.
- **Meja:** dari model (tidak digambar), dikumpulkan per putaran, refresh 300 dtk, nama dipertahankan IoU ≥ 0,3, meja bersesi tidak dihapus, meja gabungan `meja_4+6`. File zona berisi meja gambar = meja model tidak ditambah. Tombol "Kenali ulang meja" / editor kotak meja di dashboard.
- **Makanan:** piring di meja ≥ 3 dtk → `wait_seconds` (piring sebelum duduk tidak dihitung), `food_conf` 0,20.
- **Pelayan vs tamu** (`analytics.staff_decision`):
  1. zona `staff` (bar) menang kecuali model staf yakin tamu;
  2. tamu duduk ≥ 60 dtk (`has_sat`, hanya yang duduk dan belum terkunci staf) = tamu;
  3. kunci kotak `waiter` detektor (≥ 80% putaran selama 5 dtk) = staf kecuali model staf yakin tamu (≥ 3 suara, P ≤ 0,30);
  4. kunci model staf (≥ 5 suara, P ≥ 0,85);
  5. suara model staf: `STAFF_VOTE_ON` 0,75 / hold 0,50 (CCTV 2 Social Monkey: model `staff_socialmonkey.mlpackage` 224 px, on 0,55, hold 0,40);
  6. rompi warna (`--staff-marker`, ≥ 15% badan) = suara staf, mati bila tidak diisi.

  Tanpa model staf = aturan lama (kotak waiter + ≥ 3 meja).
- **Dapur:** hanya orang: `kitchen_staff` per menit (D1/D2/D11), dapur kosong (D2), D12 orang di luar jam buka, D13 beban dapur per jam.
- **Parkiran:** YOLO COCO kendaraan (sepeda dibuang), gerbang P1 → `vehicle_crossings`, slot P2, penuh P3, malam P7. **P10 corong** (uji coba): satu baris `passersby` per yang lewat garis jalan (`glanced` = pose hidung di antara dua mata ≥ 2×, `slowed` = < 40% kecepatan puncak ≥ 1 dtk, `glance_known` = pengendara/pejalan kaki terlihat); kamera harus melihat jalan dari samping. Belum diuji dengan video jalan.
- **Alert:** zona `restricted`, di luar jam buka 07–22, foto diburamkan. Telegram: makanan > 20 mnt, ruang makan penuh, tanpa pelayan ≥ 5 mnt, mesin offline, rekap harian 22:30.
- **Retensi:** event/sesi/alert/foto 30 hari, kunjungan 365 hari.

## Database

Semua tabel data punya `camera_id`. Tabel: `visits`, `zone_events`, `table_sessions` (+`party_size`, `composition`, `wait_seconds`, `cleaned_at`), `line_crossings` (`door`, `role`), `kitchen_staff`, `vehicle_crossings`, `passersby`, `cleaning_events`, `alerts`, `live_status` (baris = nomor CCTV, `counts_json`, `tables_json`), `cameras` (`location`, `features`, `cleaning`, `name`, `enabled`), plus Laravel (`users` dengan `role` admin/petugas, `sessions`, `cache`, `jobs`, `migrations`).

Ubah skema = **tiga tempat sekaligus**: migrasi baru di `dashboard/database/migrations/`, `dashboard/database/rcis.sql` (diuji muat di MariaDB sementara), dan `tests/memdb.py`.

Database asli per 12 Des: dimigrasi sampai `2026_12_12_000000_passersby`; semua data uji dihapus (backup `data/backups/rcis_sebelum_hapus_data_uji_2026-12-12.sql`), tinggal `cameras` + `users`.

## Perintah

```bash
PYTHONPATH=src .venv/bin/python -m pytest -p no:cacheprovider -o addopts="" -q   # test Python
cd dashboard && php artisan test                                                # test Laravel (SQLite memori)
bash scripts/uji.sh demo          # 4 CCTV demo (rcis_demo): 1 Baba Bistro A5 12 Jul, 2 Social Monkey ch14, 3 dapur, 4 parkiran; daftar di scripts/demo.py
bash scripts/run_engine.sh        # semua CCTV aktif dari tabel cameras (RTSP di .env)
bash scripts/run_dashboard.sh     # Laravel 0.0.0.0:8080
python scripts/draw_zones.py --source rtsp [--camera N]   # gambar pintu/slot/garis jalan (engine harus mati)
# Gold set (data/eval/, gitignored): rekam sekali lalu putar ulang
PYTHONPATH=src .venv/bin/python scripts/rekam_deteksi.py FOLDER --out data/eval/X.pkl --stride 3 --sleep 0.02
PYTHONPATH=src .venv/bin/python scripts/putar_ulang.py data/eval/rekaman_12jul_newstaff.pkl --gold data/eval/gold_12jul.yaml --zones configs/demo_ruang_makan_a5.yaml
#   CCTV 2: rekaman_socialmonkey_v4.pkl + gold_socialmonkey.yaml + configs/demo_ruang_makan_sm.yaml --set cfg.staff_vote_on=0.55 --set cfg.staff_vote_hold=0.40 (hold wajib di replay)
```

**MariaDB sementara (port 3307)** untuk uji nyata:

```bash
X=/Applications/XAMPP/xamppfiles; T=<scratchpad>/mdb; mkdir -p "$T/data" && cd "$T"   # path socket > 103 karakter gagal
$X/bin/mysql_install_db --no-defaults --basedir=$X --datadir="$T/data" --auth-root-authentication-method=normal
$X/sbin/mysqld --no-defaults --basedir=$X --datadir="$T/data" --port=3307 --bind-address=127.0.0.1 --socket=mysql.sock --pid-file="$T/mysqld.pid" &
$X/bin/mysql --no-defaults -h127.0.0.1 -P3307 -uroot < dashboard/database/rcis.sql
# engine: RCIS_MYSQL_HOST=127.0.0.1 RCIS_MYSQL_PORT=3307 RCIS_MYSQL_USER=root RCIS_MYSQL_PASSWORD= RCIS_BACKUP_DIR=$T/backups TELEGRAM_TOKEN= TELEGRAM_CHAT_ID=
$X/bin/mysqladmin --no-defaults -h127.0.0.1 -P3307 -uroot shutdown && rm -rf "$T"
```

**Ekspor CoreML** (model baru / `input_size` berubah; torch project terlalu baru untuk coremltools):

```bash
python3.12 -m venv /tmp/cml && /tmp/cml/bin/pip install "torch==2.7.0" "torchvision==0.22.0" "coremltools==9.0" "ultralytics==8.4.203" "numpy<2"
cd models && YOLO_AUTOINSTALL=False /tmp/cml/bin/python -c "from ultralytics import YOLO; YOLO('restaurant_detector.pt').export(format='coreml', imgsz=960, half=True)"
```

Di zsh, panggil `mysql` lewat fungsi. macOS tidak punya `timeout`.

## Keputusan (jangan dibuka ulang tanpa alasan baru)

1. Meja dari model hasil training (bukan COCO); area grid otomatis. Sejak 14 Des (rencana, belum dibangun): di restoran baru model memberi usulan meja yang dikonfirmasi teknisi di editor (`TARGET_DESEMBER.md` 5.4).
2. Jumlah orang per meja: 1 orang / 2 orang / 3 orang atau lebih (istilah "rombongan" tidak dipakai lagi sejak 14 Des); label hubungan ditolak.
3. Pintu digambar sekali. Ruang makan demo: hanya rekaman asli Baba Bistro / Social Monkey.
4. Model umum (orang, piring, meja) + model khusus per restoran (staf, file zona, ambang per CCTV).
5. CoreML di Mac (`.pt` cadangan). Laravel + MySQL untuk dashboard multi-user.
6. Dataset Ramada tidak dipakai. Model makanan terpisah (1 Des) tidak lebih baik, tidak disambung.
7. Fitur hanya dibuka bila ≥ 80% benar; sisanya `trial` ("uji coba") atau `ready => false`.
8. Seragam asli bukan penanda (diuji 12 Des di CCTV 1 dan 2); penanda = rompi warna mencolok bila restoran setuju.

## Lisensi data/model

Restaurant Tables (Insper, CC BY 4.0, cantumkan sumber). PA-100K (CC0 Figshare). Ultralytics YOLO + BYTETracker **AGPL-3.0**: dijual = lisensi Enterprise atau ganti keduanya (belum diputuskan).

## Catatan operasional

1. Social Monkey: jam DVR 7 jam di belakang (12:00 asli = 05:00 DVR); klip demo ch14 diganti nama ke jam asli.
2. Kamera BARDI: IP sering berubah (cari port 8554); `.env` memakai stream 102 (101 macet di Wi-Fi lemah); ONVIF dinyalakan ulang setelah pairing.
3. XAMPP MySQL tampil "Stopped" padahal jalan bila `HostName` Mac berubah (`sudo scutil --set HostName macbook-air-i`).
4. Klip Baba Bistro: DVR mengaku 30 FPS, isi 15 FPS; jam frame dari `CAP_PROP_POS_MSEC`.
5. Unduh data besar lewat konektor Drive Claude (≤ 10 MB/file) atau browser user, bukan aplikasi Google Drive (Mac panas).

## Keterbatasan yang diketahui

ID tracker masih pecah (kunjungan ganda). Pelayan berbaju gelap Social Monkey sulit (label ch14 hanya 31). Piring yang dibawa pelayan hampir tidak terdeteksi. Satu kelompok di dua meja terhitung dua meja terlayani. Blur foto alert hanya kepala orang terdeteksi; video live tidak diburamkan selama uji/demo (`security.live_blur: false`, baru dinyalakan saat RCIS dipasarkan, keputusan Risky 14 Des). Dashboard HTTP lokal saja. Baris yang menunggu MySQL disalin ke `data/run/antrian_<db>_cctvN.jsonl` dan dikirim saat mesin menyala lagi (14 Des); mati tepat saat mengirim = sebagian bisa terkirim dua kali. Belum ada jalur mini PC non-Mac (OpenVINO), auto-start non-Mac. `scripts/pasang.py` (15 Des) belum dicoba di komputer baru.
