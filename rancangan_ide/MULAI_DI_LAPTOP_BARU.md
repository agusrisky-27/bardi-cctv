# Mulai di laptop baru

Panduan untuk anggota tim (dan AI agent-nya) yang menjalankan RCIS di laptop sendiri: dari clone sampai demo jalan. Ditulis 25 November 2026. Kerjakan berurutan dari langkah 1.

Setiap orang memakai **database, akun MySQL, `.env`, dan bot Telegram sendiri**. Tidak ada database bersama: data uji tiap orang tidak bercampur. Untuk melihat hasil gabungan tim, buka dashboard milik Risky dengan akun petugas (lihat langkah 11).

Aturan kerja tetap mengikuti `CLAUDE.md` (folder utama) dan `rancangan_ide/PEMBAGIAN_TUGAS.md` bagian 1 + bagian pemilikmu.

---

## 1. Syarat

Project dikembangkan di MacBook Air M4 (macOS, Apple Silicon). Di laptop lain lihat catatan langkah 12.

| Alat | Versi | Pasang |
|---|---|---|
| Git | apa saja | `xcode-select --install` |
| Homebrew | terbaru | https://brew.sh |
| Python | 3.11 atau 3.12 | `brew install python@3.12` |
| PHP + Composer | PHP 8.3 ke atas (PHP bawaan XAMPP 8.0 terlalu lama) | `brew install php composer` |
| XAMPP | apa saja (yang dipakai hanya MySQL/MariaDB) | https://www.apachefriends.org |
| yt-dlp + ffmpeg | untuk mengunduh video uji YouTube (langkah 7) | `brew install yt-dlp ffmpeg` |

Cek: `python3.12 --version`, `php -v` (harus 8.3+ dan dari `/opt/homebrew/bin/php`), `composer --version`.

## 2. Ambil kode

Repo private: minta Risky mengundang akun GitHub-mu sebagai collaborator dulu.

```bash
cd ~/Documents
git clone https://github.com/agusrisky-27/bardi-cctv.git cctv
cd cctv
git switch fitur/dapur-parkiran   # Ryan (B). Branch belum ada: git switch -c fitur/dapur-parkiran
```

Risky (A) bekerja di `main`. Alur branch dan Pull Request: `PEMBAGIAN_TUGAS.md` bagian 1.

## 3. Pasang Python

```bash
python3.12 -m venv .venv
source .venv/bin/activate
pip install -r requirements.txt && pip install -e .
```

## 4. Pasang dashboard Laravel

```bash
cd dashboard
composer install
cp .env.example .env
php artisan key:generate
cd ..
```

## 5. Buat database MySQL

1. Buka XAMPP, lalu **Start MySQL**.
2. Buat database `rcis` (bawaan XAMPP: user `root` tanpa password):

    ```bash
    /Applications/XAMPP/xamppfiles/bin/mysql --no-defaults -h127.0.0.1 -uroot \
      -e "CREATE DATABASE IF NOT EXISTS rcis CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    ```

    Mau akun MySQL sendiri (bukan `root`)? Buat di phpMyAdmin (`http://localhost/phpmyadmin` → User accounts), beri hak ke database `rcis` dan `rcis_demo`, lalu pakai akun itu di langkah 6.
3. Database demo `rcis_demo` tidak perlu dibuat: `scripts/uji.sh demo` membuatnya sendiri dan mengosongkannya tiap mulai.

## 6. Isi `.env` (dua file, rahasia)

`.env` tidak pernah di-commit dan tidak dikirim ke siapa pun. Jangan minta `.env` milik orang lain: isi dengan akunmu sendiri.

1. Folder utama:

    ```bash
    cp .env.example .env
    ```

    Isi `RCIS_MYSQL_*` (akun langkah 5). Opsional: `TELEGRAM_TOKEN` + `TELEGRAM_CHAT_ID` (bot milikmu sendiri dari @BotFather), `RCIS_WEB_PASSWORD` (kalau video mau dibuka dari HP).
2. `dashboard/.env` (sudah disalin di langkah 4):
    - `DB_HOST`, `DB_PORT`, `DB_DATABASE=rcis`, `DB_USERNAME`, `DB_PASSWORD`: akun MySQL yang sama.
    - `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`: akun login dashboard pertama.
    - `RCIS_ENGINE_SECRET`: sama persis dengan `RCIS_WEB_PASSWORD` (atau keduanya kosong).
3. Buat tabel dan akun admin:

    ```bash
    cd dashboard && php artisan migrate --force && php artisan db:seed --force && cd ..
    ```

    Akun admin harus ada di `rcis`: demo menyalin akun login dari `rcis` ke `rcis_demo`.

## 7. Model dan video (tidak ada di git)

Model dan video diabaikan git (terlalu besar, dan rekaman Baba Bistro memperlihatkan wajah tamu). Minta Risky membagikan folder Google Drive private tim, lalu taruh persis di path berikut.

### 7.1 Model (`models/`, ±115 MB)

| File | Dipakai untuk |
|---|---|
| `yolo11s.pt` + folder `yolo11s.mlpackage` | Deteksi orang (CoreML di Mac, `.pt` cadangan) |
| `restaurant_detector.pt` + folder `restaurant_detector.mlpackage` | Meja, piring berisi makanan, pelayan (juga piring di dapur) |
| `vehicle_detector.pt` | Model parkiran sendiri (opsional, `parking_model_path`) |
| `gender_classifier.pt`, `age_classifier.pt` | R28 jenis kelamin dan usia |
| `yolo11n-pose.pt` | R15 bersih meja (pose bawaan) |

Folder `models/backup/` tidak perlu.

### 7.2 Video uji (`data/videos/`)

Ini video yang dipakai `bash scripts/uji.sh demo` dan uji tim sekarang. Test otomatis (`pytest`, `php artisan test`) **tidak** butuh video: test membuat video buatan sendiri.

| Path | Dipakai untuk | Ukuran | Sumber |
|---|---|---|---|
| `data/videos/bababistro/Floor_utama_A5_12/` | CCTV 1 ruang makan di `uji.sh demo` (**wajib ada**): kamera A5 ruang bar, klip DVR 12 Juli = hari UJI | ±9 MB per klip | Drive tim `CCTV_BabaBistro` (dari Fajar). Cukup ±10 klip pertama (±90 MB). Nama file `ch05_YYYYMMDDhhmmss.mp4` jangan diubah: jam diambil dari nama file |
| `data/videos/uji_18_dapur_guangzhou.mp4` | CCTV 2 dapur di `uji.sh demo` (sejak 29 Nov): CCTV asli di atas stasiun wajan dapur restoran besar (16,7 menit, kamera sama, ada lompatan waktu) | 237 MB | YouTube `2rCNT-8i0S0`, 720p tanpa suara |
| `data/videos/uji_17_dapur_bento_tokyo.mp4` | Dulu CCTV 2 dapur (sampai 28 Nov): setengah gambar tertutup spanduk siaran, tidak ada kerja dapur | 33 MB | Rekaman siaran live YouTube `KeXIblvDyd4` (26 Nov), dari Drive tim |
| `data/videos/uji_16_parkir_mobil_jepang.mp4` | CCTV 3 parkiran di `uji.sh demo`: CCTV asli parkiran mobil (20 menit, zona di `configs/demo_parkiran_mobil.yaml`) | 33 MB | Rekaman siaran live YouTube `YodyWQUs24I` (26 Nov), dari Drive tim |
| `data/videos/uji_13_dapur_restoran.mp4`, `uji_15_parkir_motor.mp4` | Cadangan: dapur (demo produk CCTV) dan parkiran motor (zona `configs/demo_parkiran.yaml`) | 10 / 51 MB | YouTube `nQht56i2Xkg`, `QLbkyDCyPEE` |
| `data/videos/dapur_contoh.mp4` | Video contoh di tab CCTV dapur (`RCIS_KITCHEN_VIDEO`) | 9 MB | Drive tim |
| `data/videos/sample.mp4` | Video bawaan `python -m rcis.cli --video` tanpa path | 6 MB | Drive tim |

Rekaman Baba Bistro: wajah tamu terlihat. Simpan hanya di laptop (folder sudah diabaikan git) dan Drive/Roboflow private tim. Jangan diunggah ke tempat lain.

Siaran live (`uji_16`, `uji_17`) tidak bisa diunduh ulang (isinya berubah tiap saat): ambil dari Drive tim. Video YouTube biasa (720p ke bawah):

```bash
yt-dlp -f "bv*[height<=720][ext=mp4]+ba[ext=m4a]/b[height<=720]" -o "data/videos/uji_13_dapur_restoran.mp4" "https://www.youtube.com/watch?v=nQht56i2Xkg"
yt-dlp -f "bv*[height<=720][ext=mp4]+ba[ext=m4a]/b[height<=720]" -o "data/videos/uji_15_parkir_motor.mp4" "https://www.youtube.com/watch?v=QLbkyDCyPEE"
```

Video ruang makan dari internet tidak dipakai lagi (keputusan 24 Nov): ruang makan hanya rekaman asli Baba Bistro.

## 8. Cek semua test lulus

```bash
PYTHONPATH=src .venv/bin/python -m pytest -p no:cacheprovider -o addopts="" -q
cd dashboard && php artisan test && cd ..
```

Per 25 November 2026 di `main`: **126 Python + 49 Laravel lulus**. Angka berbeda di branch = cek dulu sebelum mulai kerja.

## 9. Jalankan demo

MySQL XAMPP harus menyala. Jalankan dari folder utama `cctv`, bukan dari `scripts/`.

```bash
bash scripts/uji.sh demo
```

- 3 CCTV dari video langkah 7.2: CCTV 1 ruang makan, CCTV 2 dapur, CCTV 3 parkiran. Database `rcis_demo` (data asli `rcis` tidak disentuh).
- Buka http://localhost:8080. Login dengan akun admin dari langkah 6.
- Telegram (kalau diisi): kirim `/bantuan` ke bot.
- Berhenti: Ctrl+C (dashboard dan bot ikut mati).
- Lebih ringan, satu CCTV saja: `bash scripts/uji.sh video data/videos/uji_17_dapur_bento_tokyo.mp4`, lalu atur CCTV 1 sebagai Dapur di web.
- Log: `data/run/` (`dashboard.log`, `bot.log`, `cctv2.log`, `cctv3.log`).

Fitur yang tampil mengikuti centangan tiap CCTV (**Ubah pengaturan** di tab). Mesin membaca centangan saat mulai: setelah mengubah centangan, Ctrl+C lalu jalankan lagi. Daftar fitur dan statusnya: `rancangan_ide/FITUR.md`.

## 10. Kerja dan kirim hasil

1. Logika baru: test dulu (gagal), baru kode (lulus).
2. Ubah hanya file milikmu (`PEMBAGIAN_TUGAS.md` bagian 4 dan 5).
3. Commit kecil per tugas, push branch, buka Pull Request ke `main`. Tulis tugas, file yang diubah, angka test, dan cara mengujinya.
4. Jangan push `.env`, video, frame, atau model.

## 11. Melihat dashboard milik Risky (hasil gabungan)

Tidak perlu akses database. Minta Risky membuatkan akun **petugas** di menu Akun, lalu buka:

- satu Wi-Fi dengan Mac Risky: `http://<IP-Mac-Risky>:8080` (alamatnya dicetak `uji.sh` di baris "HP:");
- beda jaringan: lewat Tailscale (jaringan pribadi tim), kalau sudah dipasang.

Mac Risky harus menyala dan demo/mesin harus berjalan.

## 12. Masalah yang sering muncul

| Pesan / gejala | Penyebab | Solusi |
|---|---|---|
| `MySQL XAMPP belum jalan` | MySQL mati | XAMPP → Start MySQL |
| `Unknown database '...'` | Nama database di `.env` salah, atau database belum dibuat | Cek `RCIS_MYSQL_DATABASE=rcis` dan `DB_DATABASE=rcis`, ulangi langkah 5 |
| `bash: scripts/uji.sh: No such file or directory` | Dijalankan dari dalam folder `scripts/` | `cd` ke folder utama `cctv` dulu |
| `bash scripts/uji.sh demo.` masuk mode kamera | Ada titik/kata salah setelah `demo` | Ketik persis `demo` |
| `Video demo tidak ada: ...` | Video langkah 7.2 belum ada | Taruh video di path yang disebut |
| Port 8080 dipakai / proses sisa | Terminal sebelumnya ditutup paksa | `bash scripts/bersihkan.sh` |
| Error PHP versi | PHP XAMPP yang terpakai | Pakai PHP Homebrew (`which php` = `/opt/homebrew/bin/php`) |
| Laptop panas | 3 CCTV sekaligus | Pakai `uji.sh video FILE` (satu CCTV) |
| Bukan Mac (Windows/Linux) | CoreML dan `device: "mps"` hanya untuk Mac | Jangan salin folder `.mlpackage` (mesin otomatis memakai `.pt`), ubah `device: "cpu"` di `configs/detection.yaml` **hanya di laptopmu, jangan di-commit**. `uji.sh` memakai XAMPP Mac; di laptop lain jalankan perintah di dalamnya satu per satu |

Training model tidak pernah di laptop: hanya lewat notebook `colab/` di Colab/Kaggle.
