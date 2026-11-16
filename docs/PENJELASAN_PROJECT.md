# Penjelasan Project RCIS (CCTV Analitik Restoran)

Catatan ini menjelaskan project dengan bahasa sederhana: apa gunanya, bagaimana cara kerjanya, cara memakainya, dan isi tiap file.

> **Status per 16 November 2026**
> - **Kode versi restoran selesai** dan lulus 62 test Python + 12 test Laravel.
> - **Belum diuji dengan kamera:** meja, piring makanan, dan pelayan menunggu model `restaurant_detector.pt` yang dilatih di Colab.
> - Uji coba dilakukan dulu di satu ruangan dengan satu CCTV, memakai database sementara.

---

## 1. Project ini apa?

Sistem yang membaca video CCTV, lalu mengubahnya menjadi **angka statistik** untuk pemilik restoran:

- berapa orang datang dan pergi, dan lewat pintu mana paling banyak
- duduk di meja bagian mana
- berapa lama orang tinggal
- berapa lama makanan datang setelah duduk
- jenis rombongan: sendiri, berdua, 3–4 orang, atau 5+ orang

Semua berjalan di **satu MacBook**, tanpa internet dan tanpa biaya cloud. Video tidak direkam dan tidak dikirim ke mana pun. Yang disimpan hanya angka.

---

## 2. Gambaran besar

```text
 CCTV BARDI ──(Wi-Fi, RTSP)──► Mac: program Python
                                  1. YOLO mengenali orang (dan nanti meja, piring, pelayan)
                                  2. Tracking memberi nomor sementara ke tiap orang (#1, #2, ...)
                                  3. Analitik mengubah gerakan menjadi angka
                                  │
                                  ├──► MySQL (XAMPP), database `rcis`  ◄── Dashboard Laravel ◄── Bos / petugas
                                  ├──► video live (port 8000) ────────────────┘    (browser / HP)
                                  ├──► foto alert (wajah diburamkan) + Telegram
                                  └──► backup .sql tiap jam
```

Ada dua program yang berjalan bersamaan:

| Program | Bahasa | Tugas | Alamat |
|---|---|---|---|
| **Mesin analitik** | Python | Membaca kamera, mendeteksi, menghitung, menulis ke MySQL, mengirim video live | port 8000 |
| **Dashboard** | PHP (Laravel) | Login, menampilkan angka dan grafik, unduh CSV, kelola akun | port 8080 |

Keduanya bertemu di **MySQL**: Python menulis, Laravel membaca.

---

## 3. Logika: bagaimana sistem menilai

| Yang diukur | Cara menilainya |
|---|---|
| **Orang** | YOLO11 menemukan kotak "person" di setiap gambar (keyakinan ≥ 0.35) |
| **Nomor orang** | ByteTrack memberi nomor sementara. Jika nomor baru muncul di dekat nomor yang baru hilang, dianggap orang yang sama (supaya tidak dihitung dua kali) |
| **Satu kunjungan** | Dari pertama terlihat sampai hilang lebih dari 5 detik. Kunjungan kurang dari 2 detik dibuang karena dianggap gangguan |
| **Masuk/keluar, pintu** | Orang yang melintasi garis pintu dihitung masuk atau keluar di pintu itu. Bisa beberapa pintu bernama ("pintu_depan") |
| **Masuk dari sisi mana** | Jika belum ada garis pintu: sisi gambar tempat orang pertama terlihat (kiri, kanan, depan, belakang) |
| **Meja** | Dikenali otomatis oleh model (class `table`) dari model restoran, yang dijalankan tiap 3 gambar. Daftar meja pertama dibuat setelah 5 putaran deteksi, lalu diperbarui tiap 5 menit: kotak yang muncul di ≥ 50% putaran dianggap meja. Meja yang posisinya sama tetap bernama sama (`meja_1`); meja yang sedang ditempati tidak dihapus walaupun tertutup orang |
| **Bagian ruangan** | Gambar dibagi otomatis lewat `area_grid`. `[1, 1]` = satu area "ruangan" (ruang uji), `[3, 3]` = 9 area: depan/tengah/belakang × kiri/tengah/kanan. "Depan" = bagian bawah gambar, paling dekat kamera |
| **Duduk di meja** | Titik kaki orang berada di kotak meja yang diperlebar 25% tiap sisi (kaki orang duduk ada di samping meja), dan hampir diam ≥ 30 detik |
| **Sesi meja** | Dimulai saat orang pertama duduk, selesai saat meja kosong ≥ 2 menit |
| **Jenis rombongan** | Jumlah orang terbanyak yang duduk bersamaan di meja itu selama satu sesi: sendiri (1), berdua (2), kelompok (3–4), rombongan (5+). Tidak menebak usia atau hubungan |
| **Waktu tunggu makanan** | Dari mulai duduk sampai piring makanan terlihat di meja ≥ 3 detik. Piring yang sudah ada sebelum duduk tidak dihitung |
| **Pelayan** | Orang yang dikenali model `waiter`, atau yang mendatangi ≥ 3 meja berbeda. Tidak dihitung sebagai pengunjung atau anggota rombongan |
| **Gender** | Tebakan dari beberapa gambar tubuh per orang. `unknown` jika ragu. Hanya untuk statistik, bukan identitas |
| **Maks. orang bersamaan** | Jumlah kunjungan yang waktunya saling bertumpuk paling banyak |
| **Alert** | Orang di luar jam 08–17, atau masuk zona terlarang. Foto disimpan setelah kepala diburamkan, lalu dikirim ke Telegram |

Tanpa file `models/restaurant_detector.pt`, meja, rombongan, tunggu makanan, dan pelayan mati (ada peringatan di log). Kunjungan, pintu, lama tinggal, gender, dan alert tetap jalan.

---

## 4. Cara penggunaan

### Pasang sekali

1. Nyalakan **MySQL Database** di XAMPP.
2. phpMyAdmin → **Import** → `dashboard/database/rcis.sql` (membuat database `rcis`).
3. Isi `.env` (Python) dan `dashboard/.env` (Laravel): password kamera, akun MySQL, akun admin pertama. File ini rahasia, jangan dibagikan.
4. Buat akun admin: `cd dashboard && php artisan db:seed` (jawab `yes`).
5. Kamera BARDI: aktifkan **ONVIF** di app BARDI, catat IP-nya, isi di `RCIS_RTSP_URL` di `.env`.

### Menjalankan setiap hari

Nyalakan MySQL di XAMPP dulu, lalu pilih salah satu:

```bash
cd ~/Documents/cctv

# Otomatis: menyala sendiri saat Mac login, nyala ulang jika crash
bash scripts/autostart.sh install      # sekali saja
bash scripts/autostart.sh status       # cek

# Manual: dua Terminal
bash scripts/run_engine.sh             # mesin analitik
bash scripts/run_dashboard.sh          # dashboard
```

Buka `http://127.0.0.1:8080` di Mac, atau `http://<IP-Mac>:8080` di HP yang memakai Wi-Fi sama. IP Mac bisa dilihat dengan `ipconfig getifaddr en0`.

### Di dashboard

- **Hari ini / Kemarin / 7 hari / 30 hari:** memilih rentang waktu.
- **Unduh rekap (CSV):** file untuk Excel/Numbers.
- **Kelola akun:** khusus admin, untuk membuat akun petugas.

### Menggambar pintu

Pintu cukup digambar sekali setelah kamera dipasang tetap (mesin analitik dimatikan dulu):

```bash
source .venv/bin/activate
python scripts/draw_zones.py --source rtsp
```

Tekan `l`, klik 2 titik melintang di ambang pintu, lalu ketik nama pintunya di Terminal (misalnya `pintu_depan`). Ulangi untuk pintu lain, lalu tekan `s` untuk menyimpan ke `configs/zones.yaml`. Meja tidak digambar.

### Training model di Google Colab (bukan di Mac)

1. Buka `colab/train_restaurant_detector.ipynb` di Google Colab, lalu pilih **Runtime → GPU**.
2. Jalankan cell dari atas ke bawah. Saat diminta, isi Roboflow API key.
3. Hasilnya muncul di Google Drive: `MyDrive/cctv_resto/models/restaurant_detector.pt`.
4. Salin file itu ke folder `models/` di Mac, lalu isi `restaurant_path: "models/restaurant_detector.pt"` di `configs/detection.yaml`.

Model gender dilatih dengan cara yang sama dari `colab/train_gender_classifier.ipynb`.

### Mengecek program masih benar

```bash
PYTHONPATH=src .venv/bin/python -m pytest -q      # test Python
cd dashboard && php artisan test                  # test dashboard
```

---

## 5. Penjelasan file

### Folder utama

| File / folder | Isi |
|---|---|
| `README.md` | Ringkasan project, progres, rencana, kelebihan dan kekurangan |
| `DOKUMENTATION.md` | Catatan kerja harian per minggu |
| `.env` / `.env.example` | Pengaturan rahasia: alamat dan password kamera, MySQL, Telegram. `.env` tidak masuk git |
| `requirements.txt`, `pyproject.toml` | Daftar library Python dan pengaturan test |

### `configs/`: pengaturan (bisa diubah tanpa menyentuh kode)

| File | Isi |
|---|---|
| `detection.yaml` | Semua angka batas: keyakinan deteksi, lama hilang = keluar, jam kerja, backup, retensi, model yang dipakai |
| `zones.yaml` | Pintu (dan zona opsional seperti gudang) hasil `draw_zones.py`. Meja tidak ada di sini. Tidak masuk git karena tiap ruangan berbeda |
| `zones.example.yaml`, `camera.example.yaml` | Contoh format |

### `src/rcis/`: mesin analitik (Python)

| File | Tugas |
|---|---|
| `cli.py` | Pintu masuk program. Membaca pilihan `--rtsp`, `--webcam`, `--video`, `--web`, lalu menjalankan pipeline |
| `pipeline.py` | Pengatur alur tiap gambar: deteksi → tracking → analitik → alert → simpan. Juga menjadwalkan backup, retensi, dan status live |
| `video/` | Membaca gambar dari kamera RTSP (dengan sambung ulang otomatis), webcam, atau file video |
| `detection/yolo_detector.py` | Menjalankan YOLO. Memakai `models/yolo11s.mlpackage` (Neural Engine); jika tidak ada, memakai `.pt` |
| `tracking/byte_tracker.py` | Memberi nomor sementara ke tiap orang dari gambar ke gambar |
| `analytics.py` | Otak perhitungan: kunjungan, pintu, zona, duduk, sesi meja, waktu makanan, pelayan, heatmap |
| `restaurant.py` | Model kedua untuk piring makanan dan pelayan (dan nanti meja). Mati jika file modelnya tidak ada |
| `gender.py` | Tebakan gender per orang dengan sistem suara (voting) |
| `security.py` | Alert: zona terlarang, di luar jam kerja. Memburamkan kepala, mengirim ke Telegram, menghapus foto lama |
| `storage.py` | Menulis ke MySQL. Jika MySQL mati, data ditahan di memori. Backup `mysqldump`, hapus data lama |
| `web/__init__.py` | Server kecil di port 8000: video live, heatmap, foto alert. Dibutuhkan dashboard untuk menampilkan video |
| `config/settings.py` | Membaca `detection.yaml` dan `.env`, lalu mengecek nilainya masuk akal |
| `utils/` | Pengukur kecepatan (FPS, RAM) dan penggambar kotak di video |

### `dashboard/`: web (Laravel)

| File | Tugas |
|---|---|
| `routes/web.php` | Daftar alamat halaman: `/login`, `/`, `/stats`, `/live`, `/export`, `/users` |
| `app/Http/Controllers/AuthController.php` | Login dan logout (dibatasi 5 percobaan per menit) |
| `app/Http/Controllers/DashboardController.php` | Halaman utama, data statistik (JSON), status live, link video bertanda tangan |
| `app/Services/StatsService.php` | Menghitung semua angka dashboard dari tabel MySQL |
| `app/Http/Controllers/ExportController.php` | Membuat file CSV rekap |
| `app/Http/Controllers/UserController.php` | Kelola akun (khusus admin) |
| `app/Models/User.php` | Akun dengan peran `admin` (bos) atau `petugas` |
| `resources/views/` | Tampilan: `login`, `dashboard`, `users`, `layout` |
| `database/rcis.sql` | File untuk diimpor di phpMyAdmin (membuat semua tabel) |
| `database/migrations/` | Definisi tabel yang sama, versi Laravel |
| `config/rcis.php` | Alamat server video Python dan kunci link video |

### `scripts/`: alat bantu

| File | Tugas |
|---|---|
| `run_engine.sh`, `run_dashboard.sh` | Menjalankan mesin analitik / dashboard |
| `autostart.sh` | Memasang keduanya agar menyala sendiri saat Mac login |
| `rotate_log.sh` | Memindah log di atas 50 MB ke `.log.1` |
| `draw_zones.py` | Menggambar garis pintu bernama (dan zona opsional) di gambar kamera |
| `inspect_camera.py` | Mencari kamera/webcam yang tersedia |
| `telegram_test.py` | Mengirim pesan uji ke Telegram |
| `check_datasets.py` | Mengecek dataset Roboflow (jumlah gambar, kelas, lisensi) sebelum training |
| `run_video.py`, `extract_frames.py` | Mencoba program pada file video, mengambil contoh gambar |

### Lainnya

| Folder | Isi |
|---|---|
| `colab/` | Notebook training di Google Colab: detector restoran, klasifikasi gender |
| `models/` | File model: `yolo11s.mlpackage` (dipakai), `yolo11s.pt` (cadangan), `gender_classifier.pt`. Nanti `restaurant_detector.pt` |
| `tests/` | Test otomatis. `memdb.py` membuat database tiruan di memori supaya test tidak menyentuh data asli |
| `data/` | `backups/` (file .sql), `alerts/` (foto alert terburam), `exports/` (heatmap). Tidak masuk git |
| `docs/` | Dokumen pendukung: privasi, arsitektur, checklist uji, dataset, prompt untuk agen Fable |

---

## 6. Data yang disimpan (MySQL `rcis`)

| Tabel | Isi satu baris |
|---|---|
| `visits` | Satu kunjungan: jam masuk, jam keluar, lama, sisi datang, tebakan gender, pengunjung atau pelayan |
| `line_crossings` | Satu orang melintasi garis pintu: nama pintu, masuk atau keluar, jamnya |
| `zone_events` | Satu orang berada di satu zona: mulai, selesai, lama |
| `table_sessions` | Satu sesi meja (satu rombongan): nomor meja sementara, area, jumlah orang, mulai duduk, makanan datang, waktu tunggu, selesai |
| `alerts` | Satu alert: jenis, jam, lokasi foto terburam |
| `live_status` | Angka "saat ini" (orang di dalam, meja terisi, meja menunggu makanan, FPS), diperbarui tiap 5 detik |
| `users` | Akun dashboard (password terenkripsi) |

Tidak ada foto, video, wajah, atau nama pengunjung di database. Nomor orang hanya sementara dan diulang dari awal setiap program dinyalakan.

Data lama dihapus otomatis: event dan foto alert setelah 30 hari, kunjungan setelah 365 hari.

---

## 7. Penerapan

### Uji coba di satu ruangan (sekarang)

- Satu CCTV di sudut atas ruangan (sekitar 2 m), serong ke bawah, menangkap seluruh ruangan.
- `area_grid: [1, 1]`: seluruh ruangan dihitung sebagai satu area.
- Meja biasa kemungkinan tetap dikenali model meja hasil training, karena dari atas bentuknya mirip meja makan.
- Waktu tunggu makanan diuji dengan membawa piring berisi makanan ke meja.
- Pelayan tanpa seragam kemungkinan tidak dikenali, karena modelnya dilatih dengan seragam restoran.

### Di restoran (nanti)

- Kamera dipasang tetap, auto-tracking/patroli kamera dimatikan.
- Pintu digambar sekali. Meja tidak perlu digambar.
- `area_grid` diganti `[3, 3]` atau `[2, 2]` sesuai ukuran ruangan.
- `restaurant_path` diisi model hasil training Colab.
- Pasang papan pemberitahuan: "Area ini diawasi CCTV dan analitik anonim. Tidak ada pengenalan wajah."

---

## 8. Batasan yang perlu diketahui

- **Satu kamera:** yang dihitung hanya yang terlihat kamera.
- **Nomor orang bisa berganti** saat orang tertutup orang/benda lain, sehingga satu orang bisa terhitung dua kunjungan.
- **Orang yang keluar lalu masuk lagi** dihitung kunjungan baru, karena sistem tidak mengenali wajah.
- **Gender dan jenis rombongan hanya perkiraan.**
- **Mac harus menyala terus.** Dashboard memakai HTTP biasa, jadi hanya untuk jaringan lokal.
- **Lisensi:** YOLO dan tracker dari Ultralytics berlisensi AGPL-3.0. Kalau sistem ini dijual, perlu lisensi Enterprise.
