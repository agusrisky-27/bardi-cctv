# RCIS — CCTV Analitik Restoran

[![Python](https://img.shields.io/badge/Python-3.12-blue.svg)](https://www.python.org/)
[![Ultralytics](https://img.shields.io/badge/YOLO-v11-yellow.svg)](https://github.com/ultralytics/ultralytics)
[![Supervision](https://img.shields.io/badge/Supervision-0.31-purple.svg)](https://supervision.roboflow.com/)

Catatan harian pengerjaan: [DOKUMENTATION.md](DOKUMENTATION.md).

---

## 1. Tentang Project

RCIS (*Restaurant CCTV Intelligence System*) adalah project magang yang mengubah video CCTV menjadi statistik restoran, tanpa mengenali identitas orang. Penjelasan lengkap dengan bahasa sederhana: [docs/PENJELASAN_PROJECT.md](docs/PENJELASAN_PROJECT.md).

- **Kamera:** satu BARDI PTZ 360, dibaca lewat RTSP (port `8554`).
- **Otak:** YOLO11s mendeteksi orang (CoreML, Neural Engine Mac) + ByteTrack memberi ID sementara. Model kedua hasil training Colab (`models/restaurant_detector.pt`) mengenali **meja, piring makanan, dan pelayan**.
- **Penyimpanan:** MySQL (XAMPP, database `rcis`) yang dipakai bersama dashboard, + backup `.sql` otomatis per jam di `data/backups/`.
- **Tampilan:** dashboard Laravel satu halaman, multi-akun (admin/bos dan petugas) di [dashboard/](dashboard/README.md), dan notifikasi Telegram.
- **Semua berjalan lokal di Mac.** Video tidak dikirim ke internet. Training model hanya di Google Colab, tidak pernah di Mac.
- **Uji coba** dilakukan di ruang kantor dengan alur restoran, sebelum dipasang di restoran.

### Yang diukur

Berapa orang masuk dan keluar, lewat pintu mana paling banyak, duduk di area mana, berapa lama tinggal, berapa lama makanan datang, dan jenis rombongan (sendiri / berdua / kelompok 3–4 / rombongan 5+).

### Alur kerja sistem

```text
Kamera BARDI --RTSP--> pembaca frame --> YOLO11 (orang) --> ByteTrack (ID sementara)
                                     \-> model restoran (meja, piring, pelayan), tiap 3 frame
   --> analitik (pintu, meja otomatis, area, duduk, rombongan, tunggu makanan, heatmap, alert)
   --> MySQL + backup .sql --> dashboard Laravel (bos / petugas)   dan   Telegram
```

### Cara sistem menilai

| Yang diukur | Kriteria |
|---|---|
| **Kunjungan** | Satu orang dari pertama terlihat sampai hilang > 5 detik. Orang yang keluar lalu masuk lagi = kunjungan baru (sistem tidak mengenali identitas). ID yang hilang sebentar lalu muncul lagi di dekat posisi yang sama tetap dianggap orang yang sama |
| **Masuk / keluar, pintu** | Orang melintasi garis pintu yang digambar sekali (`pintu_depan`, `pintu_samping`, ...). Tanpa garis pintu: sisi gambar tempat orang pertama terlihat |
| **Meja** | Dikenali otomatis oleh model (class `table`), dicek ulang tiap 5 menit. Tidak perlu digambar, jadi meja boleh dipindah. Meja yang sedang ditempati tidak hilang walaupun tertutup orang |
| **Area** | Gambar dibagi otomatis lewat `area_grid`: `[1, 1]` = satu ruangan, `[3, 3]` = depan/tengah/belakang × kiri/tengah/kanan ("depan" = dekat kamera) |
| **Duduk di meja** | Titik kaki orang di sekitar kotak meja (diperlebar 25%) dan hampir diam ≥ 30 detik |
| **Rombongan** | Satu sesi meja: dari orang pertama duduk sampai meja kosong ≥ 2 menit. Ukurannya = jumlah orang terbanyak yang duduk bersamaan. Pelayan tidak dihitung |
| **Tunggu makanan** | Dari mulai duduk sampai piring makanan terlihat di meja ≥ 3 detik. Piring yang sudah ada sebelum duduk tidak dihitung |
| **Pelayan** | Dikenali model `waiter`, atau mendatangi ≥ 3 meja berbeda. Tidak dihitung sebagai pengunjung |
| **Lama tinggal** | Selisih waktu pertama dan terakhir terlihat |
| **Gender** | Estimasi dari ≥ 5 frame per orang; `unknown` jika ragu (< 0.65) atau orang terlalu kecil di gambar |

### Menggambar pintu

Meja tidak digambar. Yang digambar hanya pintu, sekali setelah kamera dipasang tetap (ulangi jika kamera digeser).

1. Hentikan mesin analitik, lalu jalankan:
   ```bash
   cd ~/Documents/cctv
   source .venv/bin/activate
   python scripts/draw_zones.py --source rtsp
   ```
2. Muncul foto dari kamera. Tekan `l`, klik 2 titik melintang di ambang pintu (kiri lalu kanan pintu).
3. Di Terminal ketik nama pintunya, misalnya `pintu_depan`, Enter. Ulangi `l` untuk pintu lain.
4. Tekan `s` untuk menyimpan ke `configs/zones.yaml`. Salah klik: `u`; keluar tanpa menyimpan: `q`.
5. Jika hitungan masuk/keluar terbalik, gambar ulang garisnya dengan urutan klik ditukar.

### Prinsip privasi

- Tidak ada face recognition dan tidak ada identifikasi individu. ID tracker hanya berlaku selama sesi.
- Jenis rombongan hanya dari jumlah orang di meja. Tidak menebak usia atau hubungan (keluarga, pasangan, teman).
- Crop wajah/badan tidak pernah disimpan ke disk. Database hanya berisi data agregat/anonim.
- Foto alert disimpan dan dikirim **setelah area kepala diburamkan**.
- Detail: [docs/PRIVACY.md](docs/PRIVACY.md).

---

## 2. Progres Saat Ini (per 16 November 2026)

### Sudah diuji dengan kamera asli (versi kantor, masih berlaku)

| Fitur | Status |
|---|---|
| Koneksi kamera BARDI via RTSP (ONVIF, stream utama `/Streaming/Channels/101`, 1920x1080, ~20 FPS) | Jalan, auto-reconnect jika putus |
| Deteksi + tracking orang (`input_size 960`) | Orang terdeteksi di 100% frame uji (confidence rata-rata 0.87) |
| Jumlah orang saat ini (live) | Jalan |
| Alert Telegram (zona terlarang, di luar jam 08.00–17.00) + blur kepala | Pesan tes masuk ke Telegram |

### Perombakan restoran: kode selesai, belum diuji dengan kamera

| Fitur | Catatan |
|---|---|
| Meja otomatis, area, rombongan, tunggu makanan, pelayan | Menunggu `models/restaurant_detector.pt` dari Colab (notebook sudah siap: `table`, `plate_food`, `waiter`). Tanpa model, fitur ini mati dan sisanya tetap jalan |
| Beberapa pintu bernama | `scripts/draw_zones.py`, format lama `door_line` tetap terbaca |
| Dashboard satu halaman restoran + CSV | Diuji dengan video contoh dan database sementara: semua halaman HTTP 200 |
| Database | Migrasi `2026_11_16_000000_restaurant_columns` (kolom `area`, `party_size`, `door`, penghitung meja live; tabel laptop dihapus) |
| Fitur kantor (laptop, sisi kiri/kanan meja) | Dihapus |
| Model CoreML, retensi data, auto-start, video live hanya saat ditonton | Selesai sejak versi kantor |

### Kualitas kode

- 62 test Python (`pytest`) dan 12 test Laravel (`php artisan test`) lulus.

---

## 3. Yang Akan Dikerjakan

- Training `colab/train_restaurant_detector.ipynb` di Colab (perkiraan 30–60 menit dengan T4), lalu taruh `restaurant_detector.pt` di `models/`.
- Uji di ruang kantor dengan alur restoran, memakai **database sementara** (data uji tidak masuk `rcis`): meja terdeteksi, duduk, rombongan, tunggu makanan (bawa piring berisi makanan), pintu.
- Gambar garis pintu setelah kamera terpasang tetap.
- Setel angka dari hasil uji (`table_margin`, `sitting_min_seconds`, `table_refresh_seconds`).
- Di restoran: `area_grid: [3, 3]` dan jam buka/tutup (`open_hour`, `close_hour`).
- Opsional: kunci IP kamera di router, backup ke Google Drive, batasi akun MySQL ke database `rcis`.

---

## 4. Kelebihan dan Kekurangan

### Kelebihan

- **Privasi terjaga:** tanpa pengenalan wajah, video tidak keluar dari Mac, foto alert diburamkan, rombongan tanpa tebakan usia/hubungan.
- **Meja boleh dipindah:** meja dikenali otomatis, tidak perlu digambar ulang.
- **Gratis dan lokal:** tidak perlu server, cloud, atau langganan.
- **Real time dan ringan di Mac:** model orang berjalan di Neural Engine (CoreML), sekitar 27 FPS pada video contoh di MacBook Air M4.
- **Satu file pengaturan:** semua angka batas di `configs/detection.yaml`.
- **Tahan gangguan:** kamera putus tersambung ulang otomatis; backup tiap jam; data lama dihapus otomatis; tanpa model restoran program tetap jalan.
- **Bisa dipantau banyak orang:** dashboard dengan akun admin dan petugas lewat Wi-Fi yang sama, dan notifikasi Telegram.
- **Teruji:** 74 test otomatis (62 Python, 12 Laravel).

### Kekurangan

- **Model meja belum dilatih dan belum diuji di kamera:** akurasi meja, piring, dan pelayan dari CCTV belum diketahui. Dataset dilatih dari foto restoran lain, jadi bisa berbeda di ruangan Anda.
- **Pelayan di kantor:** model `waiter` dilatih dengan seragam restoran, jadi kemungkinan besar tidak mengenali "pelayan" saat uji di kantor.
- **Rombongan hanya dari meja:** orang yang datang bersama tapi duduk di dua meja terhitung dua rombongan. Ukuran rombongan baru tercatat setelah meja ditinggalkan.
- **Kamera PTZ:** jika kamera diputar, garis pintu dan area jadi salah; matikan auto-tracking/patrol.
- **Satu kamera:** meja atau pintu di luar pandangan kamera tidak terhitung.
- **ID tracker bisa berganti:** orang yang tertutup benda/orang lain bisa dihitung dua kali.
- **Gender hanya estimasi kasar:** akurasi validasi 81%, dan orang yang kecil di gambar tercatat `unknown`.
- **Blur hanya untuk orang yang terdeteksi:** orang yang tidak terdeteksi tidak ikut diburamkan.
- **Mac harus menyala terus.** IP kamera bisa berubah saat pindah Wi-Fi atau restart router.
- **Dashboard tanpa HTTPS:** hanya untuk jaringan lokal; jangan dibuka ke internet.
- **Data bisa hilang jika MySQL mati** dan program dimatikan sebelum MySQL hidup lagi.
- **Akun MySQL aplikasi terlalu luas:** masih punya hak ke semua database di XAMPP.
- **Lisensi jika dijual:** detector dan tracker memakai kode Ultralytics (AGPL-3.0); dataset meja CC BY 4.0 (wajib mencantumkan sumber).

---

## Lampiran: Cara Menjalankan

### Instalasi (sekali saja)

```bash
python3 -m venv .venv
source .venv/bin/activate
pip install -r requirements.txt
pip install -e .
cp .env.example .env
```

Isi `.env`: `RCIS_RTSP_URL`, `TELEGRAM_TOKEN`, `TELEGRAM_CHAT_ID`, dan opsional `RCIS_WEB_PASSWORD`, `RCIS_BACKUP_DIR`, `RCIS_CAMERA_ROTATE`. File `.env` tidak ikut ke Git. Jangan kirim isinya ke siapa pun.

### Koneksi kamera BARDI

1. Di app BARDI, aktifkan menu **ONVIF** dan catat password-nya. Username: `admin`.
2. Tes di VLC (*File → Open Network*): `rtsp://admin:PASSWORD@<IP_KAMERA>:8554/Streaming/Channels/101` (stream utama; `/102` = sub-stream 640x360).
3. Jika tampil, salin URL itu ke `RCIS_RTSP_URL` di `.env`.

Detail: [docs/CAMERA_SETUP.md](docs/CAMERA_SETUP.md).

### Menjalankan

```bash
source .venv/bin/activate
export PYTHONPATH=src
python scripts/draw_zones.py --source rtsp   # pintu, sekali saja
python -m rcis.cli --rtsp --web
```

- Dashboard: jalankan Laravel di Terminal lain (`bash scripts/run_dashboard.sh`), lalu buka `http://127.0.0.1:8080`. Dari HP: `http://<IP-Mac>:8080`.
- Menyala otomatis setiap login dan setelah crash: `bash scripts/autostart.sh install`. Panduan lengkap: [dashboard/README.md](dashboard/README.md).
- `--web` menyalakan video live di port 8000 untuk dashboard Laravel (`RCIS_ENGINE_URL`).
- Dari file video: `python -m rcis.cli --video data/videos/sample.mp4 --display --stride 2`.
- Dari webcam Mac: `python -m rcis.cli --webcam 0 --display`.
- Berhenti: tekan `Ctrl+C` (backup terakhir dibuat otomatis).

### Telegram

1. Di Telegram cari **@BotFather**, kirim `/newbot`, salin token ke `TELEGRAM_TOKEN` di `.env`.
2. Kirim pesan "halo" ke bot.
3. Jalankan `python scripts/telegram_test.py` untuk melihat chat id, lalu isi `TELEGRAM_CHAT_ID`.
4. Jalankan script yang sama sekali lagi: pesan tes harus masuk.

### Training (hanya di Google Colab)

1. Upload notebook dari folder `colab/` ke [colab.research.google.com](https://colab.research.google.com).
2. Runtime → Change runtime type → **T4 GPU** → Run all. Jika terputus, Run all lagi: training lanjut dari checkpoint di Drive.
3. Download file `.pt` dari `MyDrive/cctv_resto/models/` ke folder `models/` project ini (`restaurant_detector.pt` untuk meja/piring/pelayan, `gender_classifier.pt` untuk gender).

### Test

```bash
PYTHONPATH=src pytest -q
```

### Dokumen lain

[ARCHITECTURE](docs/ARCHITECTURE.md) · [ROADMAP](docs/ROADMAP.md) · [TECH_STACK](docs/TECH_STACK.md) · [PRIVACY](docs/PRIVACY.md) · [CAMERA_SETUP](docs/CAMERA_SETUP.md) · [TESTING](docs/TESTING.md) · [DECISIONS](docs/DECISIONS.md) · [DATASETS](docs/DATASETS.md) · [CHECKLIST_SENIN](docs/CHECKLIST_SENIN.md)

> **Papan pemberitahuan di lokasi:** "AREA INI DIAWASI CCTV DAN ANALITIK ANONIM. Kamera digunakan untuk keamanan dan statistik pengunjung. Tidak ada pengenalan wajah. Tidak ada data identitas yang disimpan."
