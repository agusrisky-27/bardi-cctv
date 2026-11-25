# CLAUDE.md: konteks project untuk Claude

Dibaca otomatis oleh Claude Code. Untuk user: `README.md`. Tugas berikutnya untuk agen: `FABLE.md`. Catatan harian: `DOKUMENTATION.md`. Semua rancangan dan hasil diskusi ada di folder `rancangan_ide/`: `RANCANGAN.md` (rancangan sistem + kontrak teknis bersama), `FITUR.md` (fitur per lokasi), `NOTULEN.md` (video/data yang dicari tim data), `ALAT_DAN_BAHAN.md` (alat, harga, biaya), `PEMBAGIAN_TUGAS.md` (kerja 3 orang: A ruang makan + fondasi, B dapur + parkiran, C data), `DATA_TRAINING.md` (dataset siap training + video YouTube uji), `PILIH_FITUR_CCTV.md` (lokasi + fitur per CCTV). Folder utama hanya `README.md`, `CLAUDE.md`, `FABLE.md`, `DOKUMENTATION.md`; jangan menambah `.md` di folder utama. File `.md` baru untuk topik baru boleh dibuat di `rancangan_ide/` dengan nama yang jelas, lalu beri tahu user nama file-nya.

## Project

RCIS (*Restaurant CCTV Intelligence System*), project magang **khusus restoran** (kasus kantor dihapus 2026-11-16; jangan dihidupkan lagi). Satu CCTV BARDI PTZ 360 (RTSP) → mesin analitik Python di MacBook Air M4 → MySQL XAMPP `rcis` → dashboard Laravel satu halaman. Semua lokal, tanpa biaya cloud. User: mahasiswa TI, pemula soal CCTV; balas dalam **Bahasa Indonesia sederhana**.

Yang diukur: masuk/keluar per pintu, duduk di area mana, lama tinggal, waktu tunggu makanan, jenis rombongan (sendiri / berdua / kelompok 3–4 / rombongan 5+), pelayan vs tamu, gender agregat, alert keamanan.

## Aturan wajib

1. **Dilarang training model apa pun di Mac**, walau 1 epoch. Training hanya lewat notebook `colab/` yang dijalankan user. Konversi/ekspor model boleh (venv sementara, lihat Perintah).
2. **Privasi:** tanpa face recognition, tanpa identifikasi individu (sistem tidak tahu *siapa* orangnya), crop orang tidak disimpan ke disk, foto alert diburamkan (`blur_faces`). **Sejak 2026-11-20 (keputusan user + mentor, untuk keputusan menu): kelompok usia dan jenis kelamin boleh ditebak dan disimpan per kunjungan / per sesi meja (bukan hanya agregat)**, ditampilkan di dashboard sebagai fitur customer yang bisa dipilih. Tetap jangan menebak hubungan (keluarga, pasangan, teman).
3. **Rahasia:** jangan pernah menampilkan isi `.env` / `dashboard/.env` (password kamera/ONVIF, MySQL, admin, `RCIS_WEB_PASSWORD` = `RCIS_ENGINE_SECRET`, token Telegram, `ROBOFLOW_API_KEY`, `ROBOFLOW_API_KEY_TIM`). `RCIS_RTSP_URL` berisi password: cetak host:port saja. Cek nilai dengan `(terisi)` / `(KOSONG)`. Password ke `mysqldump` lewat env `MYSQL_PWD`.
4. **Data user:** test tidak boleh menulis ke MySQL `rcis` asli, `data/backups/`, `data/alerts/`, atau `data/exports/`. Unit test: `tests/memdb.py` (`memory_storage()`). Uji nyata oleh Claude: MariaDB sementara (Perintah). **Sejak 2026-11-23 `uji.sh demo|video` memakai database `rcis_demo`** (dikosongkan tiap mulai, akun disalin dari `rcis`, tanpa backup); hanya mode kamera (`bash scripts/uji.sh`) memakai `rcis` asli. Jangan jalankan `uji.sh`/`bersihkan.sh` untuk uji Claude saat user mungkin sedang demo: `bersihkan.sh` mematikan demo yang sedang jalan (terjadi 2026-11-23). Backup dulu sebelum migrasi.
5. **Git:** commit tanpa trailer `Co-Authored-By` dan tanpa `--no-verify`. **Push hanya jika user minta.** Tanpa `--force`.
6. Sebelum menghapus, mematikan, atau memasang sesuatu: jelaskan fungsi dan dampaknya, tunggu konfirmasi untuk yang berisiko.
7. Kode minimal: pakai yang sudah ada; logika baru yang tidak sepele wajib punya test (TDD). Pisahkan yang terverifikasi (sebut perintah/output) dari dugaan. Hitung ulang angka test dari output.

## Struktur

| Path | Isi |
|---|---|
| `src/rcis/cli.py` | Masuk program: `--rtsp` / `--webcam N` / `--video PATH [--loop]`, `--web` (port 8000), `--zones`, `--detection-config`, `--stride` |
| `src/rcis/pipeline.py` | Per frame: deteksi → tracking → detector restoran (tiap `restaurant_every_n`) → gender → analitik → alert. Jadwal backup (1 jam), retensi (24 jam), `set_live` (5 dtk) |
| `src/rcis/analytics.py` | `RestaurantAnalytics`: kunjungan, relink ID, pintu bernama, zona, meja otomatis (`_collect_tables`/`_refresh_tables`), `area_name()`, duduk, sesi meja + `party` (UPDATE sesi dicari lewat `table_zone` + `seated_at`, bukan id, supaya tetap kena walau INSERT tertunda saat MySQL mati), makanan, staf, `draw()` |
| `src/rcis/restaurant.py` | `RestaurantDetector.detect(frame) -> (food, waiters, tables)`; `models/restaurant_detector.mlpackage` (CoreML, sejak 2026-11-21), cadangan otomatis `.pt`; mati jika keduanya tidak ada |
| `src/rcis/kitchen.py` | CCTV dapur: `Kitchen` — piring di meja saji (zona `pass`, tanpa zona = seluruh gambar) dicocokkan per IoU ≥ 0.3 tanpa tracker; diambil (hilang > `plate_gone_seconds`) → `kitchen_plates` (D3/D4); alert `plate_waiting` > `plate_late_minutes`, `kitchen_empty` tanpa orang ≥ `kitchen_empty_minutes` di jam buka (D2) |
| `src/rcis/parking.py` | CCTV parkiran: `Parking` — garis `doors` = gerbang → `vehicle_crossings` per jenis (P1); zona `slot` terisi setelah `slot_confirm_seconds` (P2); `parking_full` sekali per masa penuh (P3; tanpa slot: `parking_capacity`). Foto alert parkir diburamkan seluruhnya; `Security.check` tidak dijalankan di parkiran |
| `src/rcis/camera.py` | Pengaturan per CCTV dari dashboard: `--camera N` → `RCIS_RTSP_URL`/`RCIS_RTSP_URL_N`, port 8000+N−1, `live_status` baris N; `apply_features` mematikan detektor restoran (tanpa R4/R6/R7/R11) dan gender (tanpa R28); CCTV dapur/parkiran `Storage.live_only` (hanya `live_status`, `alerts`, `kitchen_plates`, `vehicle_crossings`; bukan kunjungan/meja); `apply_location`: parkiran mendeteksi kendaraan (YOLO bawaan `[2,3,5,7]` atau `parking_model_path`), jumlah per jenis ke `live_status.counts_json` (fitur P8) |
| `src/rcis/video/file_source.py` | `FileVideoSource` (satu file) dan `ClipFolderSource` (`--video FOLDER`: klip DVR mode Event `chNN_YYYYMMDDhhmmss.mp4` diputar urut nama; `FrameData.wall_time` = tanggal hari ini + jam dari nama file, jeda antar klip tetap nyata untuk analitik, `--realtime` tidak menunggu jeda; `table_merge_gap_seconds` ≥ 300 otomatis) |
| `src/rcis/cleaning.py` | R15 bersih meja per jadwal: berdiri di meja ≥ 20 dtk + pergelangan tangan (YOLO11n-pose `models/yolo11n-pose.pt`, tanpa training, hanya di jendela jadwal) bergerak ≥ 10 dtk dan menyapu ≥ 25% lebar meja; foto bukti diburamkan; Telegram "selesai" sekali saat `min_ratio` meja tercapai, atau "belum terdeteksi" di jam batas (+ catatan bila kamera aktif < 80% jendela). Bot: `/bersih` |
| `src/rcis/storage.py` | MySQL (PyMySQL): antrian memori jika MySQL putus (`PENDING_MAX` 50k; hanya error koneksi yang dicoba ulang, baris yang ditolak MySQL dibuang + log error), `backup()` mysqldump 14 hari (hanya CCTV 1), `purge_old()` |
| `src/rcis/security.py` | Alert zona terlarang / loitering / di luar jam; blur kepala; Telegram; `purge_snapshots()` |
| `src/rcis/gender.py` | `GenderVoter(cfg, device, prefix)`: voting per track; `prefix="gender"` (`models/gender_classifier.pt`) dan `"age"` (`models/age_classifier.pt`, anak/dewasa/lansia, imgsz 128) → `visits.age_est` (R28) |
| `src/rcis/web/` | FastAPI kecil: `/video` (MJPEG, hanya di-encode saat ditonton), `/alert-snapshot` (heatmap dihapus 2026-11-23: tidak dipakai dashboard). Auth: link HMAC `sign(secret, exp)` dari Laravel atau HTTP Basic |
| `src/rcis/config/settings.py` | Pydantic: `AnalyticsConfig`, `ModelsConfig`, `SecurityConfig`, dll.; `load_dotenv` (env asli menang) |
| `configs/detection.yaml` | Semua angka batas (lihat Logika). `configs/zones.yaml` (gitignored) = pintu + zona opsional |
| `scripts/` | `run_engine.sh` (semua CCTV aktif dari tabel `cameras` yang punya `RCIS_RTSP_URL[_N]`, satu proses per CCTV, nyala ulang otomatis), `run_dashboard.sh`, `autostart.sh` (launchd), `rotate_log.sh` (50 MB), `uji.sh` (satu perintah: dashboard + bot Telegram + engine, `rcis` asli, log di `data/run/`), `bersihkan.sh` (matikan sisa proses mesin/dashboard 8080/bot; MySQL tidak disentuh; dipanggil otomatis di awal `uji.sh`), `sample_frames.py FOLDER [--per-clip N] [--prelabel]` (frame untuk label Roboflow private ke `data/frames/<folder>/`, frame mirip berurutan dilewati, label awal YOLO dari model restoran), `draw_zones.py` (pintu bernama; tanpa jenis `table`; `--camera N` = alamat `RCIS_RTSP_URL_N` dan file `zones_cctvN.yaml`), `inspect_camera.py`, `telegram_test.py`, `check_datasets.py` |
| `dashboard/` | Laravel 13 (PHP 8.5 Homebrew; PHP XAMPP 8.0 terlalu lama). `StatsService` (agregasi di PHP supaya jalan di SQLite test), `DashboardController` (`/` Beranda: tab CCTV 1..`RCIS_CAMERAS` (bawaan 2) di atas; tiap tab berisi form lokasi + centang fitur bila belum diatur (admin), lalu hanya bagian yang dicentang: papan tugas R6, angka R2/R4/R6, kamera, denah R4, angka dapur D2/D3, slot parkir P2 + banner penuh P3, kartu "Fitur lain" untuk fitur Laporan; `?cam=N`; sejak 21 Nov tidak ada fitur Segera), `CameraController` (`PUT /cctv/{cam}`, admin, daftar fitur di `config/rcis.php`; `/laporan`: rekap, grafik, meja + riwayat, meja dibersihkan R14, jenis kelamin/usia R28, piring keluar D4, kendaraan gerbang P1 (bagian tampil bila fiturnya dicentang di salah satu CCTV); `/stats`, `/live?cam=N` (+`food_late_minutes`, `counts` = `counts_json`), `/meja/{table}?range=` riwayat sesi). Tampilan: sidebar, huruf IBM Plex Sans, panel datar tanpa bayangan, warna basil/saffron/cabai/biru hanya untuk arti, terang-gelap; Laporan: angka menghitung naik + batang grafik tumbuh saat dibuka/ganti rentang (refresh 30 dtk hanya bergeser), `ExportController` (CSV `;`, BOM, desimal koma, pelindung rumus), `UserController` (gate `admin`), role `admin`/`petugas`. Bot Telegram: `TelegramBot` (teks perintah + pesan otomatis) dan `php artisan rcis:bot` di `routes/console.php` (long polling, hanya chat `TELEGRAM_CHAT_ID`) |
| `colab/` | `train_restaurant_detector.ipynb` (`table`, `plate_food`, `waiter`), `train_gender_classifier.ipynb` (PA-100K), `train_kitchen_and_table_state.ipynb` (+`_kaggle`; `MODEL="meja"` → `table_state_detector.pt` dirty/clean/occupied, `MODEL="dapur"` → `kitchen_detector.pt` plate_food [+fire/smoke], `MODEL="parkir"` → `vehicle_detector.pt` motor/mobil/truk), `train_age_classifier.ipynb` (+`_kaggle`; PA-100K + children-detector → `age_classifier.pt` anak/dewasa/lansia). Model tambahan belum disambung ke mesin |
| `tests/` | `unit/`, `integration/`, `memdb.py`. `dashboard/tests/Feature/DashboardTest.php` |

## Logika (nilai di `configs/detection.yaml`)

- **Orang:** YOLO11s `models/yolo11s.mlpackage` (CoreML, Neural Engine, 960 px FP16; fallback otomatis ke `yolo11s.pt`), class 0, `confidence_threshold` 0.10 + `track_activation_threshold` 0.35 (sejak 2026-11-21: kotak lemah hanya menyambung orang yang sudah dilacak, orang baru tetap ≥ 0.35; di `uji_12` kotak hilang-muncul −52%, orang terlacak/frame 2,0 → 3,1), `input_size` 960, `frame_stride` 2 (video file). Kamera RTSP: tanpa stride, dibatasi `max_fps` 12 (Mac Air tanpa kipas panas di ±24 FPS; diukur 2026-11-19: batas 10 → CPU mesin 29%, video 6,7 FPS). Tracker: `ultralytics.trackers.byte_tracker.BYTETracker` (AGPL-3.0).
- **Kunjungan:** dari pertama terlihat sampai hilang > `visit_timeout_seconds` (5); < `min_visit_seconds` (2) dibuang. `relink_max_distance` 0.2: ID baru dekat ID yang baru hilang = orang sama.
- **Pintu:** lintasan dihitung setelah orang ≥ 1 dtk (`DOOR_CONFIRM_SECONDS`) di sisi baru; melintas balik sebelum itu = batal; arah sama dua kali tidak dihitung; keluar gambar tepat setelah melintas tetap dihitung. Orang yang ternyata staf → `line_crossings.role = 'staff'` saat kunjungannya ditutup. Laporan "Pelanggan datang" = lintasan masuk pelanggan bila ada garis pintu (`visitors_source` `pintu`), selain itu jumlah `visits` (`jejak`, tanda "perkiraan"). `zones.yaml` `doors: [{name, start, end}]`; `door_line` lama = pintu `pintu`. Melintas → `line_crossings` (+ `door`). Tanpa pintu: `entry_side` = sisi gambar (kiri/kanan/depan/belakang).
- **Meja:** tidak digambar. Kotak `table` dari detector dikumpulkan per putaran; refresh jika `table_refresh_seconds` (300) lewat, atau belum ada meja dan ≥ 5 putaran. Kelompok IoU ≥ 0.5 (rata-rata berjalan; median di akhir), muncul di ≥ `table_min_presence` (0.5) putaran = meja. Nama lama dipertahankan jika IoU ≥ 0.3; **meja dengan sesi terbuka tidak dihapus**. Tiap meja jadi `Zone` jenis `table` (kotak diperlebar `table_margin` 0.25), jadi logika duduk/sesi/makanan/staf lama dipakai ulang. Zona `table` gambar tangan di `zones.yaml` lama masih didukung.
- **Area:** `area_name(cx, cy, w, h, area_grid)`; baris atas→bawah `belakang/tengah/depan`, kolom `kiri/tengah/kanan`, dimensi 1 dihilangkan, `[1, 1]` = `ruangan`. Config sekarang `[1, 1]` (ruang uji); restoran `[3, 3]`.
- **Duduk:** kotak orang menutupi ≥ 20% (`TABLE_TOUCH`) kotak meja yang diperlebar selama ≥ `sitting_min_seconds` (5), bukan staf. Keluar zona baru dihitung setelah 2 dtk (`ZONE_GRACE_SECONDS`). Aturan lama "titik kaki diam 30 dtk" gagal karena titik kaki melompat (uji 2026-11-19).
- **Denah live:** meja tampil `kosong` setelah 10 dtk tanpa tamu duduk (`LIVE_EMPTY_SECONDS`), walau sesinya baru ditutup setelah jeda 60 dtk; angka terisi/menunggu ikut denah.
- **Sesi meja:** buka saat orang pertama duduk; tutup setelah kosong ≥ `table_merge_gap_seconds` (60); `party_size` = maks. orang duduk bersamaan, ditulis saat ditutup.
- **Meja dibersihkan (R14):** setelah tamu pergi (meja kosong > 10 dtk atau sesi ditutup), piring sisa yang hilang ≥ `food_confirm_seconds` → `table_sessions.cleaned_at`/`clean_seconds` (dihitung dari jam terakhir duduk). Tanpa piring sisa = tidak dicatat.
- **Zona per CCTV:** CCTV 1 `configs/zones.yaml`, CCTV N>1 `configs/zones_cctvN.yaml` (gitignored); `--zones` menang. Jenis baru `pass` (meja saji dapur) dan `slot` (slot parkir) di `draw_zones.py`.
- **Makanan:** piring di poligon meja ≥ `food_confirm_seconds` (3) → `wait_seconds`; piring yang sudah ada sebelum duduk tidak dihitung.
- **Staf:** (a) zona `staff` atau berhenti ≥ 2 dtk (`TABLE_VISIT_SECONDS`) di ≥ `staff_min_tables` (3) meja = permanen (`staff_place`); (b) kotak `waiter` ≥ `staff_waiter_hits` (3, dulu 10: pelayan Baba Bistro lewat 2–4 dtk tidak pernah jadi staf) kali, dinilai setelah ≥ 2× itu putaran (±1,5 dtk), dan ≥ `staff_waiter_ratio` (0.6) dari seluruh putaran = TIDAK permanen (tamu berjaket gelap yang sempat dikira pelayan kembali jadi tamu). Satu orang hanya di satu meja (yang paling banyak tertutup badannya, `_at_table`). Relink ID ke track yang hilang ≤ 3 dtk (`RELINK_MAX_SECONDS`) dan ukuran kotak 0.6–1.67×, atau sampai `visit_timeout` bila kotak baru hampir menumpuk kotak lama (IoU ≥ `SAME_SPOT_IOU` 0,5: tamu tertutup di kursinya; `uji_12` 5 mnt: kunjungan < 30 dtk 34 → 23, rata-rata 29 → 40 dtk). Sisa pecahnya kunjungan = deteksi orang (orang terpotong tepi gambar/gelap tidak terdeteksi di 30% frame), bukan relink.
- **CCTV 2 (dapur):** hanya tab dengan video contoh `data/videos/dapur_contoh.mp4` (CCTV asli counter kafe; `uji_04` aslinya dihapus 2026-11-21 karena duplikat, CCTV asli counter kafe; hanya untuk simulasi, hapus setelah uji), lewat `/media/dapur` (`RCIS_KITCHEN_VIDEO`). Belum dianalisis. CCTV 3 dihapus atas permintaan user.
- **Data asli Baba Bistro (2026-11-23):** Drive `CCTV_BabaBistro` (Fajar; izin pemilik ada; wajah terlihat: lokal + Roboflow private saja). DVR Hikvision 1080p 30 FPS, klip ±50 dtk mode Event, A5 Floor2-Stair & A16 Floor2-Back, 4 folder/1.217 klip/13,2 GB. Lokal: `data/videos/bababistro/` 82 klip (A16_11 61, A5_11 21), `data/frames/` 115 frame. Label (2026-11-24): peta meja per kamera (kamera diam: meja lengkap digambar sekali di 1 frame acuan per kamera, disalin ke semua frame kamera itu; label lampu-sebagai-meja dibuang), piring dan pelayan dipilih manual dari kandidat YOLO11/YOLO-World. Pelayan Baba Bistro: kemeja/polo putih (kerah biru) + celana gelap/apron, barista polo biru (README Fajar "seragam biru" kurang tepat). Roboflow `object-direction-4hzkg` versi 1: 292 gambar (train 267 = 89 × 3 augmentasi flip + brightness ±20%, valid 20, test 5), 920 meja / 108 piring / 37 pelayan. Versi 2 (2026-11-24): +46 frame berisi pelayan dari keyframe klip 11 Juli (PyAV `skip_frame=NONKEY`, ringan; `data/frames/Baba_pelayan_11/`) = 161 gambar, 420 setelah augmentasi (train 389, valid 26, test 5), 1288 meja / 243 piring / 87 pelayan; salinan YOLO di `data/frames/roboflow/` (v1 di `roboflow_v1/`). Seragam: kaos putih kerah biru muda (punggung "Every day is a celebration of life") + celana gelap + apron hijau tua, atau polo biru kerah putih. Notebook Colab memakai versi terbaru otomatis. Salinan untuk kolaborasi tim (2026-11-24): workspace Roboflow terpisah `rcis` project `baba-bistro` (private, kunci `ROBOFLOW_API_KEY_TIM`; rekan diundang di sana sebagai Owner karena paket gratis hanya punya role Admin/Owner, jadi workspace pribadi `riskynotrisk` tidak dibagi). Versi 2 = isi sama dengan `object-direction-4hzkg` v2. Notebook tetap ke `riskynotrisk` (butuh 2 project private lain di sana). YOLO-World (`models/yolov8s-worldv2.pt`, CLIP di `weights/`) tidak layak untuk label meja di sini (lampu/kursi ikut terdeteksi). Model meja sekarang lemah di sudut ini (A5 1–3 dari ±10 meja, A16 0–1 dari ±6) → training ulang dengan frame Baba Bistro. `uji.sh demo` CCTV 1 otomatis pakai `data/videos/bababistro/Floor_belakang_A16_12` (hari UJI; frame training hanya dari 11 Juli, jangan dicampur) bila ada. Unduh lewat koneksi Drive Claude (≤10 MB/file), bukan aplikasi Google Drive (sinkron 6,8 GB membuat Mac panas, 2026-11-23).
- **Demo tanpa kamera:** `bash scripts/uji.sh video data/videos/bababistro/Floor_belakang_A16_12` (folder klip DVR). **Ruang makan: hanya rekaman asli Baba Bistro** (keputusan user 2026-11-24; video ruang makan internet `uji_05`, `uji_06`, `uji_12` dihapus). Video internet yang tersisa (bukan ruang makan): `uji_09` counter restoran, `uji_13` dapur, `uji_15` parkir motor, `dapur_contoh`, `sample` (parkiran, bawaan `settings.py`).
- **Alert:** zona `restricted`; di luar `open_hour` 8 – `close_hour` 17 (cooldown 600 dtk); loitering mati (`loiter_seconds` 0).
- **Retensi:** event/sesi/alert/foto alert 30 hari, kunjungan 365 hari (`purge_old`, saat mulai lalu tiap 24 jam).
- **Bot Telegram:** `/status /tugas /rekap /meja N /diam N /bantuan`; otomatis: makanan > `RCIS_FOOD_LATE_MINUTES` (20) sekali per meja, mesin offline > 5 mnt di jam buka (masa tenggang 5 mnt setelah bot mulai), rekap harian `RCIS_REPORT_AT` (17:30). Token dari `.env` utama, diteruskan `uji.sh`.
- **Dashboard:** kelompok/area/tunggu per rombongan hanya dari sesi yang sudah ditutup (`party_size` terisi); rata-rata tunggu makanan dari semua sesi.

## Database

Semua tabel data punya `camera_id` (sejak 2026-11-23; baris lama = 1). `cameras` = daftar CCTV (`name`, `enabled`, `cleaning` JSON jendela R15); password RTSP tetap di `.env`. `cleaning_events` (R15: `schedule`, `table_zone`, `started_at`, `ended_at`, `snapshot_path`). Tabel analitik: `visits` (+`age_est`, `age_conf`), `zone_events`, `table_sessions` (`table_zone`, `area`, `party_size`, `wait_seconds`, `cleaned_at`, `clean_seconds`, ...), `kitchen_plates` (`ready_at`, `picked_at`, `wait_seconds`), `vehicle_crossings` (`vehicle`, `direction`, `gate`, `crossed_at`), `alerts`, `line_crossings` (`door`), `cameras` (`id` = nomor CCTV, `location`, `features` JSON), `live_status` (id = nomor CCTV, mesin sekarang menulis 1: `people_now`, `tables_occupied`, `tables_waiting_food`, `count_in`, `count_out`, `fps`). Plus tabel Laravel (`users` dengan `role`, `sessions`, `cache`, `jobs`, `migrations`).

Ubah skema = ubah **tiga tempat sekaligus**: migrasi baru di `dashboard/database/migrations/`, `dashboard/database/rcis.sql` (buat ulang: MariaDB sementara → `php artisan migrate` → `mysqldump --no-data --skip-comments`, `CREATE TABLE IF NOT EXISTS`, plus `INSERT IGNORE INTO migrations`), dan `tests/memdb.py`.

Database asli 2026-11-23: data uji/demo dihapus (cameras + users tetap), backup `data/backups/rcis_sebelum_hapus_data_uji_2026-11-23.sql`. Database asli per 2026-11-16: sudah dimigrasi ke versi restoran dan dikosongkan (users tidak disentuh). Backup sebelum dikosongkan: `data/backups/rcis_sebelum_restoran_2026-11-16.sql`. Akun MySQL aplikasi (`guestpro`) masih punya hak ke semua database XAMPP; SQL pembatasan ke `rcis` sudah diuji, belum dijalankan.

## Perintah

```bash
PYTHONPATH=src .venv/bin/python -m pytest -p no:cacheprovider -o addopts="" -q   # test Python
cd dashboard && php artisan test                                                # test Laravel (SQLite memori)
bash scripts/uji.sh demo [--loop] # database rcis_demo, video diputar SEKALI (dashboard tetap jalan setelahnya); 3 CCTV (1 ruang makan = klip Baba Bistro 12 Jul `data/videos/bababistro/Floor_belakang_A16_12`, wajib ada; 2 dapur uji_13, 3 parkiran uji_15 + configs/demo_parkiran.yaml: 4 slot + garis gerbang). --loop membuat orang yang sama jadi kunjungan baru tiap putaran
bash scripts/run_engine.sh        # engine: --rtsp --web, caffeinate
bash scripts/run_dashboard.sh     # Laravel 0.0.0.0:8080
bash scripts/autostart.sh install|uninstall|status
PYTHONPATH=src .venv/bin/python -m rcis.cli --camera 2 --video FILE --loop --realtime --web   # CCTV kedua (setelah uji.sh)
bash scripts/bersihkan.sh        # sisa proses RCIS setelah terminal ditutup paksa
python scripts/draw_zones.py --source rtsp [--camera N]   # gambar pintu/slot/meja saji (engine harus mati)
```

**MariaDB sementara (port 3307), untuk test nyata oleh Claude:**

```bash
X=/Applications/XAMPP/xamppfiles; T=<scratchpad>/mdb; mkdir -p "$T/data" && cd "$T"   # path socket > 103 karakter gagal: jalankan dari $T
$X/bin/mysql_install_db --no-defaults --basedir=$X --datadir="$T/data" --auth-root-authentication-method=normal
$X/sbin/mysqld --no-defaults --basedir=$X --datadir="$T/data" --port=3307 --bind-address=127.0.0.1 --socket=mysql.sock --pid-file="$T/mysqld.pid" &
$X/bin/mysql --no-defaults -h127.0.0.1 -P3307 -uroot < dashboard/database/rcis.sql
# engine: RCIS_MYSQL_HOST=127.0.0.1 RCIS_MYSQL_PORT=3307 RCIS_MYSQL_USER=root RCIS_MYSQL_PASSWORD= RCIS_BACKUP_DIR=$T/backups TELEGRAM_TOKEN= TELEGRAM_CHAT_ID=
#         + --detection-config salinan dengan alerts_dir di $T
# dashboard: DB_HOST=127.0.0.1 DB_PORT=3307 DB_USERNAME=root DB_PASSWORD= (+ ADMIN_* sementara, php artisan db:seed --force)
$X/bin/mysqladmin --no-defaults -h127.0.0.1 -P3307 -uroot shutdown && rm -rf "$T"
```

Di zsh, panggil klien `mysql` lewat fungsi, bukan variabel string. macOS tidak punya `timeout`.

**Ekspor ulang CoreML** (hanya jika `input_size` atau model berubah; torch project 2.15 terlalu baru untuk coremltools):

```bash
python3.12 -m venv /tmp/cml && /tmp/cml/bin/pip install "torch==2.7.0" "torchvision==0.22.0" "coremltools==9.0" "ultralytics==8.4.203" "numpy<2"
cd models && YOLO_AUTOINSTALL=False /tmp/cml/bin/python -c "from ultralytics import YOLO; YOLO('yolo11s.pt').export(format='coreml', imgsz=960, half=True)"
# sama untuk detektor restoran (ulangi setiap model restoran baru): YOLO('restaurant_detector.pt').export(format='coreml', imgsz=960, half=True)
```

## Keputusan yang sudah diambil (jangan dibuka ulang tanpa alasan baru)

- Meja dari model hasil training, bukan COCO `dining table` (diuji 2026-11-15: 0 meja terdeteksi) dan bukan digambar (meja dipindah).
- Area grid otomatis, bukan nomor meja per meja (nomor tertukar saat meja dipindah).
- Jenis rombongan dari ukuran kelompok di meja; label keluarga/pasangan ditolak. Usia (kelompok) dan jenis kelamin per kunjungan diizinkan sejak 2026-11-20 (lihat Aturan 2).
- Pintu digambar sekali (pintu tidak berpindah), dengan cadangan sisi gambar.
- Dashboard satu halaman (pilihan user). Laravel + MySQL untuk multi-user; SQLite dan dashboard FastAPI lama sudah dihapus. Python `--web` hanya video/foto alert.
- Dataset Ramada tidak dipakai (meja tidak dilabeli → merusak class `table`).
- CoreML untuk orang (GPU ~92% → ~16%, 26.9 FPS di video contoh); `.pt` cadangan.
- Satu kamera per proses; multi-kamera, HTTPS, POS, alert kapasitas belum dikerjakan.

## Dataset & lisensi

- Restaurant Tables (`insper-erh3j/restaurant-tables-ymr9k`, Roboflow), **CC BY 4.0** (cantumkan sumber): 1544 gambar; dipakai `table` 6550, plate/bowl/tray of food ~2049, `waiter` 1001. Dicek 2026-11-16 dengan `scripts/check_datasets.py`.
- PA-100K gender split (4TU / Figshare), CC0 menurut Figshare; syarat penulis asli belum dicek. Model gender: akurasi validasi 81%.
- Ultralytics YOLO + BYTETracker **AGPL-3.0**: dijual = perlu lisensi Enterprise atau ganti keduanya.

## Status (2026-11-19)

- 118 test Python + 37 test Laravel lulus (2026-11-23 malam: rcis_demo, camera_id, pintu, R15; belum di-commit). Usia/jenis kelamin: `gender_min_height_ratio` 0,25 → 0,12 (0,25 membuat 99% tamu "tidak diketahui"; akurasi pada potongan kecil belum diukur). Semua perubahan sampai 20 Nov sudah di-commit dan di-push ke `origin/main` (GitHub `agusrisky-27/bardi-cctv`).
- Model restoran FINAL terpasang 2026-11-24: hasil Kaggle dengan Baba Bistro versi 2 (`models/restaurant_detector.pt` + `.mlpackage` CoreML 960 FP16; validasi gabungan P 0.949, R 0.910, mAP50 0.943; belum diuji di klip 12 Juli). Model Colab versi 1 (P 0.955, R 0.900, mAP50 0.941) di `models/backup/restaurant_detector_colab_v1_2026-11-24.*`. Model lama/tidak dipakai di `models/backup/` (gitignored), termasuk model 17 Nov (P 0.949, R 0.907, mAP50 0.937) dan YOLO-World + CLIP. DB `rcis` asli dimigrasi 2026-11-19 (backup `data/backups/rcis_sebelum_bot_2026-11-19.sql`); `data/uji` dihapus.
- Rencana fitur (asisten manajer): `rancangan_ide/`. Berikutnya: zona dapur, tunggu disapa, meja dibersihkan, papan tugas.
- Video macet = Wi-Fi kamera, bukan mesin (diukur 2026-11-19: stream 101 1080p mentah 7 FPS, macet sampai 6,9 dtk, putus; stream 102 640x360 20 FPS stabil). `.env` sekarang pakai `/Streaming/Channels/102`; kembali ke 101 kalau sinyal kamera kuat. Sambung ulang pertama 0,5 dtk (`_retry_delay`), lalu dicoba terus (`max_reconnect_attempts` 0 sejak 2026-11-23; dulu berhenti setelah 10 kali dan `uji.sh` ikut mematikan dashboard + bot). Probe FFmpeg singkat (analyzeduration/probesize/nobuffer) menurunkan FPS: jangan dipakai.
- IP kamera sering berubah (terakhir `192.168.88.37`); cari port 8554 di subnet Mac, ganti hanya bagian host di `.env`. ONVIF harus dinyalakan ulang di app BARDI setelah pairing; password ONVIF bisa berubah.
- Beban mesin diukur 2026-11-20 (video, MariaDB sementara): RAM ±1 GB, CPU 30–48% dari 1 core (M4 10 core). Menurunkan FPS (15 → 6) atau `OMP_NUM_THREADS` hampir tidak mengubah CPU, jadi jangan dipakai sebagai solusi panas. Decode video 720p ±13% CPU.
- Panas 3 CCTV diukur 2026-11-21 (demo, MariaDB sementara, GPU dari `ioreg`): sebelum GPU 82%, CPU total 100% dari 1 core, RAM 2,5 GB; penyebab utama detektor restoran `.pt` di GPU (tanpa detektor: GPU 29%). Setelah detektor restoran CoreML + batas FPS (video `--realtime` ikut `max_fps` 12, dapur/parkiran 5 FPS): GPU 11%, CPU 73%, RAM 2,1 GB; deteksi sama (6 meja, 2 pegawai, 4 motor; CoreML vs `.pt` di 6 frame: meja dan piring identik).
- MySQL XAMPP tampil "Stopped" padahal jalan (2026-11-21): skrip `xampp` mencari `var/mysql/$(hostname).pid`, dan `HostName` Mac tidak diset sehingga nama ikut jaringan (`192.168.1.2`, `macbook-air-i`, ...). Perbaikan (butuh sudo, dijalankan user): `sudo scutil --set HostName macbook-air-i`, matikan mysqld lama lewat pid lamanya, Start lagi dari XAMPP.
- Tamu duduk di area gelap/jauh (`uji_12`) diberi skor 0,05–0,15 oleh YOLO bawaan: perlu detektor orang khusus CCTV (`MODEL = "orang"` di `colab/train_kitchen_and_table_state*.ipynb` → `person_detector.pt`, lalu ekspor CoreML dan isi `detection.model_path`; parkiran tetap YOLO bawaan lewat `camera.COCO_MODEL`).
- Belum: auto-start belum dipasang, garis pintu belum digambar, akses dashboard dari HP belum dicoba (firewall macOS).

## Keterbatasan yang diketahui

Model meja/piring/pelayan belum diuji di kamera; pelayan tanpa seragam kemungkinan tidak dikenali. Rombongan di dua meja terhitung dua; ukuran rombongan baru tercatat setelah meja ditinggal. ID tracker bisa berganti (kunjungan ganda). Blur hanya untuk orang yang terdeteksi. Dashboard HTTP biasa (jaringan lokal saja). Data di antrian memori hilang jika program mati saat MySQL mati. Rotasi log hanya saat program mulai. `tables_waiting_food` menghitung semua sesi terbuka jika model tidak punya class piring.
