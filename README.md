# RCIS — CCTV Analitik Restoran

[![Python](https://img.shields.io/badge/Python-3.12-blue.svg)](https://www.python.org/)
[![Ultralytics](https://img.shields.io/badge/YOLO-v11-yellow.svg)](https://github.com/ultralytics/ultralytics)
[![Laravel](https://img.shields.io/badge/Laravel-13-red.svg)](https://laravel.com/)

Panduan pribadi untuk memahami dan memakai project ini. File lain: `DOKUMENTATION.md` (catatan harian per minggu), `CLAUDE.md` (konteks untuk Claude), `FABLE.md` (tugas berikutnya untuk agen Fable).

---

## 1. Tentang Project

RCIS (*Restaurant CCTV Intelligence System*) adalah project magang yang mengubah video CCTV menjadi **angka statistik untuk pemilik restoran**, tanpa mengenali siapa pun.

- berapa orang masuk dan keluar, dan lewat pintu mana paling banyak
- duduk di bagian ruangan mana
- berapa lama orang tinggal
- berapa lama makanan datang setelah duduk
- jenis rombongan: sendiri, berdua, kelompok (3–4), rombongan (5+)

Semua berjalan di **satu MacBook**, tanpa internet dan tanpa biaya cloud. Video tidak direkam dan tidak dikirim ke mana pun; yang disimpan hanya angka.

### Gambaran besar

```text
 CCTV BARDI ──(Wi-Fi, RTSP)──► Mac: program Python
                                  1. YOLO mengenali orang
                                  2. Model restoran mengenali meja, piring makanan, pelayan
                                  3. Tracking memberi nomor sementara ke tiap orang (#1, #2, ...)
                                  4. Analitik mengubah gerakan jadi angka
                                  │
                                  ├──► MySQL (XAMPP), database `rcis`  ◄── Dashboard Laravel ◄── Bos / petugas
                                  ├──► video live (port 8000) ───────────────┘    (browser / HP)
                                  ├──► foto alert (wajah diburamkan) + Telegram
                                  └──► backup .sql tiap jam
```

Ada dua program yang berjalan bersamaan:

| Program | Tugas | Alamat |
|---|---|---|
| **Mesin analitik** (Python) | Membaca kamera, mendeteksi, menghitung, menulis ke MySQL, mengirim video live | port 8000 |
| **Dashboard** (Laravel) | Login, angka dan grafik, unduh CSV, kelola akun | port 8080 |

Keduanya bertemu di MySQL: Python menulis, Laravel membaca.

### Cara sistem menilai

| Yang diukur | Caranya |
|---|---|
| **Kunjungan** | Satu orang dari pertama terlihat sampai hilang > 5 detik. Keluar lalu masuk lagi = kunjungan baru, karena sistem tidak mengenali wajah. Nomor yang hilang sebentar lalu muncul lagi di dekatnya tetap dianggap orang yang sama |
| **Masuk / keluar, pintu** | Orang melintasi garis pintu yang Anda gambar sekali (misalnya `pintu_depan`). Tanpa garis pintu: sisi gambar tempat orang pertama terlihat |
| **Meja** | Dikenali otomatis oleh model, **tidak perlu digambar**, jadi meja boleh dipindah. Muncul sekitar 15 detik setelah program jalan, lalu dicek ulang tiap 5 menit. Meja yang sedang ditempati tidak hilang walau tertutup orang |
| **Bagian ruangan** | Gambar dibagi otomatis: `area_grid: [1, 1]` = satu ruangan, `[3, 3]` = depan/tengah/belakang × kiri/tengah/kanan ("depan" = paling dekat kamera) |
| **Duduk** | Kaki orang di sekitar meja dan hampir diam ≥ 30 detik |
| **Rombongan** | Satu meja terisi sampai kosong lagi ≥ 2 menit. Ukurannya = jumlah orang terbanyak yang duduk bersamaan. Tidak menebak usia atau hubungan |
| **Tunggu makanan** | Dari mulai duduk sampai piring makanan terlihat di meja ≥ 3 detik. Piring yang sudah ada sebelum duduk tidak dihitung |
| **Pelayan** | Dikenali model `waiter`, atau mendatangi ≥ 3 meja. Tidak dihitung sebagai tamu |
| **Gender** | Tebakan dari beberapa gambar tubuh; `unknown` jika ragu. Hanya statistik |
| **Alert** | Orang di luar jam 08–17 atau di zona terlarang. Foto disimpan setelah kepala diburamkan, lalu dikirim ke Telegram |

Semua angka batas bisa diubah di `configs/detection.yaml`.

### Prinsip privasi

- Tidak ada pengenalan wajah dan tidak ada identitas. Nomor orang hanya sementara.
- Tidak ada foto/video pengunjung yang disimpan, kecuali foto alert yang kepalanya diburamkan.
- Database hanya berisi angka anonim. Data lama dihapus otomatis: event dan foto alert setelah 30 hari, kunjungan setelah 1 tahun.
- Pasang papan di lokasi: *"Area ini diawasi CCTV dan analitik anonim. Kamera digunakan untuk keamanan dan statistik pengunjung. Tidak ada pengenalan wajah. Tidak ada data identitas yang disimpan."*

---

## 2. Progres Saat Ini (per 16 November 2026)

| Bagian | Status |
|---|---|
| Kamera BARDI via RTSP (stream utama `101`, 1920x1080) | Jalan, sambung ulang otomatis jika putus |
| Deteksi + tracking orang (CoreML, Neural Engine) | Jalan; orang terdeteksi di 100% frame uji, ~27 FPS |
| Alert Telegram + blur kepala | Jalan |
| Meja otomatis, area, rombongan, tunggu makanan, pelayan | **Kode selesai, menunggu model hasil training** |
| Beberapa pintu bernama | Kode selesai, garis pintu belum digambar |
| Dashboard satu halaman + unduh CSV | Selesai; diuji dengan video contoh dan database sementara |
| Database `rcis` | Sudah versi restoran dan dikosongkan; data lama di `data/backups/rcis_sebelum_restoran_2026-11-16.sql` |
| Notebook Colab (`table`, `plate_food`, `waiter`) | Siap, belum dijalankan |
| Test otomatis | 63 Python + 12 Laravel lulus |

---

## 3. Rencana

1. Training `colab/train_restaurant_detector.ipynb` di Google Colab (perkiraan 30–60 menit dengan GPU T4).
2. Uji coba di satu ruangan dengan **data sementara**: jalankan prompt di `FABLE.md`, atau bilang ke Claude "mau mulai uji".
3. Gambar garis pintu, pasang auto-start, buka dashboard dari HP.
4. Setel angka dari hasil uji, lalu pasang di restoran: `area_grid: [3, 3]` dan jam buka/tutup restoran.
5. Opsional: kunci IP kamera di router, backup ke Google Drive, batasi akun MySQL ke database `rcis`, push ke GitHub.

---

## 4. Kelebihan dan Kekurangan

### Kelebihan
- **Privasi terjaga:** tanpa pengenalan wajah, video tidak keluar dari Mac, rombongan tanpa tebakan usia/hubungan.
- **Meja boleh dipindah:** dikenali otomatis, tidak perlu digambar ulang.
- **Gratis dan lokal:** tanpa server, cloud, atau langganan.
- **Ringan:** model orang berjalan di Neural Engine Mac.
- **Tahan gangguan:** kamera putus tersambung ulang, backup tiap jam, data lama dihapus otomatis, tanpa model restoran program tetap jalan.
- **Banyak pengguna:** akun bos (admin) dan petugas, bisa dibuka dari HP di Wi-Fi yang sama.

### Kekurangan
- **Model meja/piring/pelayan belum diuji di kamera.** Datanya foto restoran lain, jadi akurasinya di ruangan Anda belum diketahui. Pelayan tanpa seragam kemungkinan tidak dikenali.
- **Rombongan hanya dari meja:** datang bersama tapi duduk di dua meja = dua rombongan. Ukurannya baru tercatat setelah meja ditinggal.
- **Satu kamera:** yang tidak terlihat kamera tidak terhitung. Kalau kamera PTZ diputar, garis pintu jadi salah.
- **Nomor orang bisa berganti** saat tertutup orang lain, sehingga bisa terhitung dua kali.
- **Gender hanya perkiraan** (akurasi validasi 81%).
- **Mac harus menyala terus.** IP kamera bisa berubah saat ganti Wi-Fi.
- **Dashboard tanpa HTTPS:** hanya untuk jaringan lokal.
- **Lisensi jika dijual:** YOLO dan tracker Ultralytics AGPL-3.0 (perlu lisensi Enterprise); dataset meja CC BY 4.0 (wajib mencantumkan sumber).

---

## Lampiran A. Pemasangan (sekali saja)

Anggota tim di laptop sendiri: ikuti `rancangan_ide/MULAI_DI_LAPTOP_BARU.md` (lebih lengkap, termasuk model dan video uji).

1. **Python:**
   ```bash
   cd ~/Documents/cctv
   python3 -m venv .venv && source .venv/bin/activate
   pip install -r requirements.txt && pip install -e .
   cp .env.example .env
   ```
2. **Database:** nyalakan **MySQL Database** di XAMPP → phpMyAdmin (`http://localhost/phpmyadmin`) → tab **Import** → `dashboard/database/rcis.sql` → **Go**.
3. **Isi `.env`** (rahasia, jangan dibagikan):
   - `.env`: `RCIS_RTSP_URL`, `RCIS_MYSQL_*`, `RCIS_WEB_PASSWORD`, `TELEGRAM_TOKEN`, `TELEGRAM_CHAT_ID`.
   - `dashboard/.env`: `DB_*` (akun MySQL yang sama), `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`, `RCIS_ENGINE_SECRET` (sama persis dengan `RCIS_WEB_PASSWORD`).
4. **Akun admin pertama:** `cd dashboard && php artisan db:seed` (jawab `yes`). PHP yang dipakai adalah PHP Homebrew (8.3+), bukan PHP XAMPP.
5. **Database lama** cukup diperbarui dengan `cd dashboard && php artisan migrate`.
6. **Kamera BARDI:**
   - Di app BARDI aktifkan **ONVIF**, lalu catat IP dan password-nya. Username `admin`.
   - URL kamera: `rtsp://admin:PASSWORD@IP_KAMERA:8554/Streaming/Channels/101`. Tes dulu di VLC, lalu isi di `RCIS_RTSP_URL`.
   - Kamera hanya bisa memakai Wi-Fi **2.4 GHz**. Foto kamera dan tombolnya: `docs/images/`.
7. **Telegram:** buat bot di **@BotFather** dan isi token-nya. Kirim "halo" ke bot, jalankan `python scripts/telegram_test.py` untuk melihat chat id, lalu isi `TELEGRAM_CHAT_ID`.

## Lampiran B. Menjalankan setiap hari

Nyalakan MySQL di XAMPP dulu.

```bash
cd ~/Documents/cctv
bash scripts/autostart.sh install    # sekali: menyala sendiri saat login, nyala ulang jika crash
bash scripts/autostart.sh status     # cek
# atau manual, dua Terminal:
bash scripts/run_engine.sh
bash scripts/run_dashboard.sh
```

- Buka `http://127.0.0.1:8080` di Mac, atau `http://<IP-Mac>:8080` di HP (IP Mac: `ipconfig getifaddr en0`). Pertama kali, klik **Izinkan** untuk `php` dan `python` di firewall macOS.
- Di dashboard: pilih hari ini / kemarin / 7 hari / 30 hari, **Unduh rekap (CSV)**, dan **Kelola akun** (khusus admin).
- Log auto-start ada di `~/Library/Logs/rcis-engine.log` dan `rcis-dashboard.log`.
- Mencoba tanpa kamera: `python -m rcis.cli --video data/videos/sample.mp4 --loop --web`, atau `--webcam 0`.

## Lampiran C. Menggambar pintu

Sekali setelah kamera dipasang tetap. Ulangi kalau kamera digeser. Meja tidak digambar.

```bash
source .venv/bin/activate
python scripts/draw_zones.py --source rtsp              # CCTV 1; CCTV lain: --camera 2, --camera 3
```

1. Tekan `l`, lalu klik 2 titik melintang di ambang pintu.
2. Ketik nama pintunya di Terminal, misalnya `pintu_depan`. Ulangi `l` untuk pintu lain.
3. Tekan `s` untuk menyimpan. Salah klik: `u`; keluar tanpa menyimpan: `q`.
4. Kalau hitungan masuk/keluar terbalik, gambar ulang garisnya dengan urutan klik ditukar.

## Lampiran D. Training di Google Colab (tidak pernah di Mac)

1. Buka `colab/train_restaurant_detector.ipynb` di [colab.research.google.com](https://colab.research.google.com), lalu pilih Runtime → **T4 GPU**.
2. Simpan `ROBOFLOW_API_KEY` di Colab Secrets (ikon kunci), lalu **Run all**. Kalau terputus, Run all lagi: training lanjut dari checkpoint.
3. Unduh `MyDrive/cctv_resto/models/restaurant_detector.pt` ke folder `models/` di Mac.
4. Model gender dilatih dengan cara yang sama dari `colab/train_gender_classifier.ipynb`.

## Lampiran E. Uji coba

Nyalakan MySQL di XAMPP, lalu satu perintah:

```bash
bash scripts/uji.sh                  # kamera
bash scripts/uji.sh video FILE.mp4   # atau video
```

Perintah ini menyalakan dashboard (port 8080), bot Telegram, dan mesin CCTV. Data masuk database **`rcis` asli**, jadi bisa dipantau di dashboard dan phpMyAdmin. Berhenti: `Ctrl+C`.

**Bot Telegram** (token dan chat id dari `.env`):

| Perintah | Isi |
|---|---|
| `/status` | Orang di dalam, meja terisi, menunggu makanan, mesin online/offline |
| `/tugas` | Meja yang menunggu makanan, yang paling lama di atas |
| `/rekap` | Rekap hari ini |
| `/meja 2` | Riwayat meja 2 hari ini (duduk, makanan, pergi) |
| `/diam 30` | Matikan peringatan 30 menit |

Bot juga mengirim sendiri: makanan belum datang > 20 menit, mesin offline > 5 menit di jam buka, dan rekap harian jam 17:30. Batasnya bisa diubah di `dashboard/.env` (`RCIS_FOOD_LATE_MINUTES`, `RCIS_OFFLINE_MINUTES`, `RCIS_REPORT_AT`).

**Bawa:** Mac + charger, kamera + adaptor 5V, HP (app BARDI, hotspot cadangan), tusuk gigi (tombol reset), kain lensa, penyangga kamera setinggi ±2 m, 1 teman, piring + makanan, stopwatch.

**Pasang kamera:** lap lensa, letakkan tinggi dan serong ke bawah supaya meja, kursi, dan pintu terlihat, hindari jendela terang di belakang, dan matikan auto-tracking/patroli di app BARDI.

**Kamera pindah Wi-Fi:**
1. Tahan reset 5–10 detik sampai lampu biru berkedip.
2. Di app BARDI: **+** → IP Camera → pilih Wi-Fi 2.4 GHz → scan QR. Lampu biru diam = tersambung.
3. Nyalakan **Onvif** lagi, lalu catat IP baru.

**Skenario (isi angka manual, Claude membaca angka program):**

| # | Skenario | Yang diharapkan |
|---|---|---|
| 1 | Program jalan, ruangan siap | Semua meja muncul di video live |
| 2 | 2 orang masuk, duduk di satu meja 2 menit, lalu pergi | 2 masuk, 2 keluar, meja terisi ±5 detik setelah duduk, kosong ±1 menit setelah pergi |
| 3 | 1 orang duduk sendiri di meja lain 2 menit | 1 rombongan sendiri |
| 4 | Duduk, setelah ±1 menit piring makanan diletakkan | Tunggu makanan ±60 detik |
| 5 | Meja kosong digeser, tunggu 5 menit | Meja tetap terdeteksi |
| 6 | 1 orang keluar-masuk 3 kali | 3 kunjungan |
| 7 | Gender dan maks. orang bersamaan | Sesuai jumlah orang |

`akurasi = 1 - |program - manual| / manual`. Catat juga yang meleset untuk bahan laporan.

## Lampiran F. Masalah yang sering muncul

| Gejala | Tindakan |
|---|---|
| Kamera `Connection refused` | Cek status di app, cek IP dan switch Onvif; Wi-Fi mungkin memblokir antar-perangkat, jadi coba hotspot HP (iPhone: Maksimalkan Kompatibilitas) |
| Login kamera ditolak (401/406) | Password ONVIF berubah: isi yang baru di `.env` |
| `MySQL tidak bisa dihubungi` | Nyalakan MySQL di XAMPP |
| Orang tidak terdeteksi | Lap lensa, ubah sudut, hindari backlight |
| Meja tidak muncul | Cek log `Restaurant detector loaded`; tanpa `models/restaurant_detector.pt` fitur meja mati |
| Duduk tapi rombongan tidak tercatat | Naikkan `table_margin` (mis. 0.4) |
| Rombongan muncul lama | Normal: dicatat 2 menit setelah meja kosong |
| Gender sering "Tidak diketahui" | Orang terlalu kecil di gambar; dekatkan kamera |
| Dashboard tidak terbuka dari HP | Izinkan `php`/`python` di firewall macOS; HP harus di Wi-Fi yang sama |
| Autostart `Operation not permitted` | System Settings → Privacy & Security → Full Disk Access → tambah `/bin/bash` |
| Grafik kosong, video ada | Mac butuh internet (grafik dimuat dari CDN) |

## Lampiran G. Isi folder

| Folder / file | Isi |
|---|---|
| `src/rcis/` | Mesin analitik Python: kamera (`video/`), deteksi (`detection/`), tracking (`tracking/`), analitik (`analytics.py`), model restoran (`restaurant.py`), gender, alert (`security.py`), database (`storage.py`), video live (`web/`) |
| `configs/detection.yaml` | Semua angka batas. `configs/zones.yaml` berisi pintu hasil gambar (tidak masuk git) |
| `dashboard/` | Web Laravel. `database/rcis.sql` untuk impor phpMyAdmin |
| `scripts/` | Menjalankan program, auto-start, gambar pintu, cek kamera, tes Telegram, cek dataset |
| `colab/` | Notebook training (dijalankan di Colab) |
| `models/` | Model: `yolo11s.mlpackage` (dipakai), `yolo11s.pt` (cadangan), `gender_classifier.pt`, nanti `restaurant_detector.pt` |
| `data/` | `backups/` (.sql), `alerts/` (foto terburam). Tidak masuk git |
| `tests/` | Test otomatis (`PYTHONPATH=src pytest -q`, `cd dashboard && php artisan test`) |

**Sumber data training:** dataset "Restaurant Tables" oleh insper-erh3j di Roboflow Universe (CC BY 4.0), dan PA-100K gender split (4TU / Figshare, CC0).
