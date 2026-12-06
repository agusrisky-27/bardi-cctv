# Mulai di laptop baru (Windows atau Mac)

Panduan untuk anggota tim dan AI agent-nya (misalnya Antigravity) supaya RCIS jalan di laptop sendiri dengan hasil sama seperti di Mac Risky: dari clone, database, model dan video, sampai demo 3 CCTV. Diperbarui 1 Desember 2026. Kerjakan berurutan dari langkah 1.

Setiap orang memakai **database, akun MySQL, akun dashboard, `.env`, dan bot Telegram sendiri**. Kode diambil dari GitHub; model dan video dari folder Google Drive tim **`deteksi`**. Kalau Risky memperbarui kode, cukup ikuti langkah 10.

---

## Untuk AI agent

1. Kerjakan langkah 1–9 berurutan. Perintah di bawah ditulis untuk **Windows PowerShell**; versi Mac/Linux ada di bawahnya bila berbeda.
2. **Jangan menebak atau mengarang isi rahasia** (password MySQL, password admin, token Telegram, link Drive). Tanyakan ke pemilik laptop, lalu tulis hanya di `.env` dan `dashboard\.env`. Jangan pernah meng-commit `.env`, video, frame, atau model.
3. **Jangan training model di laptop.** Training hanya lewat notebook `colab/` di Colab/Kaggle.
4. Jangan ubah `configs/detection.yaml` untuk laptop ini: mesin otomatis memakai GPU NVIDIA (CUDA) bila ada, selain itu CPU. File `.mlpackage` (CoreML) hanya untuk Mac dan tidak dibutuhkan.
5. Selesai = langkah 8 lulus dan langkah 9 menampilkan dashboard di http://localhost:8080.

## 1. Pasang alat

1. **Git**: apa saja
   1. Windows: https://git-scm.com/download/win
   2. Mac: `xcode-select --install`
2. **Python**: **3.12**
   1. Windows: https://www.python.org/downloads/ (centang **Add python.exe to PATH**)
   2. Mac: `brew install python@3.12`
3. **PHP**: **8.3 ke atas**
   1. Windows: https://windows.php.net/download (Thread Safe x64 zip), ekstrak ke `C:\php`, tambahkan `C:\php` ke PATH
   2. Mac: `brew install php`
4. **Composer**: terbaru
   1. Windows: https://getcomposer.org/Composer-Setup.exe
   2. Mac: `brew install composer`
5. **XAMPP**: apa saja
   1. Windows: https://www.apachefriends.org (yang dipakai hanya **MySQL** + **phpMyAdmin**)
   2. Mac: sama

PHP bawaan XAMPP terlalu lama untuk Laravel 13: pakai PHP terpisah di atas. **Windows:** di `C:\php`, salin `php.ini-development` menjadi `php.ini`, lalu hapus tanda `;` di depan baris `extension=curl`, `extension=fileinfo`, `extension=mbstring`, `extension=openssl`, `extension=pdo_mysql`, `extension=zip`.

Cek: `python --version` (3.12), `php -v` (8.3+), `composer --version`, `git --version`.

## 2. Ambil kode

```powershell
cd $HOME\Documents
git clone https://github.com/agusrisky-27/bardi-cctv.git cctv
cd cctv
```

## 3. Pasang Python

```powershell
python -m venv .venv
.venv\Scripts\activate
pip install -r requirements.txt
pip install -e .
```

Mac/Linux: `python3.12 -m venv .venv && source .venv/bin/activate`, lalu dua perintah `pip` yang sama.

Punya GPU NVIDIA (opsional, lebih cepat): `pip install torch torchvision --index-url https://download.pytorch.org/whl/cu124 --force-reinstall`.

## 4. Pasang dashboard Laravel

```powershell
cd dashboard
composer install
copy .env.example .env
php artisan key:generate
cd ..
```

Mac/Linux: `cp` ganti `copy`.

## 5. Buat database di phpMyAdmin

1. Buka XAMPP Control Panel, **Start** di baris **MySQL** (dan **Apache**, supaya phpMyAdmin bisa dibuka).
2. Buka http://localhost/phpmyadmin.
3. Tab **Databases**: buat dua database, `rcis` dan `rcis_demo`, collation **utf8mb4_unicode_ci**.
4. Tab **User accounts** → **Add user account**: user name `rcis_app`, host `localhost`, password buatan sendiri. Bagian **Global privileges** biarkan kosong → **Go**.
5. Buka user `rcis_app` → **Edit privileges** → **Database** → pilih `rcis` → centang **Check all** → **Go**. Ulangi untuk `rcis_demo`.

Akun `rcis_app` dan password-nya dipakai di langkah 6. (Boleh juga memakai `root` tanpa password bawaan XAMPP, tapi akun sendiri lebih aman.)

## 6. Isi `.env` (dua file, rahasia)

`.env` tidak pernah di-commit dan tidak dikirim ke siapa pun.

1. Folder utama:

    ```powershell
    copy .env.example .env
    ```

    Isi:
1. `RCIS_MYSQL_HOST=127.0.0.1`, `RCIS_MYSQL_PORT=3306`, `RCIS_MYSQL_USER=rcis_app`, `RCIS_MYSQL_PASSWORD=` (password langkah 5), `RCIS_MYSQL_DATABASE=rcis`.
2. `RCIS_DATA_DRIVE_URL=`: link folder Drive `deteksi`, **minta ke Risky lewat chat pribadi**.
3. Opsional: `TELEGRAM_TOKEN` + `TELEGRAM_CHAT_ID` (bot milikmu sendiri dari @BotFather). Kosong = tanpa Telegram.
1. `dashboard\.env` (sudah disalin di langkah 4):
   1. `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=rcis`, `DB_USERNAME=rcis_app`, `DB_PASSWORD=` (sama dengan di atas).
   2. `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`: akun login dashboard milikmu (password minimal 8 karakter).
   3. `RCIS_ENGINE_URL=http://127.0.0.1:8000` (biarkan) dan `RCIS_ENGINE_SECRET` kosong.
2. Buat tabel dan akun admin di `rcis`:

    ```powershell
    cd dashboard
    php artisan migrate --force
    php artisan db:seed --force
    cd ..
    ```

    Akun admin harus ada di `rcis`: demo menyalin akun login dari `rcis` ke `rcis_demo`.

## 7. Ambil model dan video (folder Drive `deteksi`)

```powershell
python scripts\ambil_data.py
```

Skrip mengunduh folder Drive dari `RCIS_DATA_DRIVE_URL` (±3,2 GB) dan menaruh semuanya di tempatnya. Kalau terputus, jalankan lagi: unduhan dilanjutkan. File yang sudah ada tidak ditimpa.

1. **`models/` + `yolo11s.pt`, `restaurant_detector.pt`**: `models/`
   1. Dipakai untuk: Orang (`yolo11s.pt`), meja/piring/pelayan (`restaurant_detector.pt`), jenis kelamin (`gender_classifier.pt`), usia (`age_classifier.pt`), bersih meja (`yolo11n-pose.pt`)
2. **`cctv1_ruang_makan.zip`**: `data/videos/bababistro/Floor_utama_A5_12/` (321 klip)
   1. Dipakai untuk: CCTV 1 ruang makan: CCTV asli Baba Bistro kamera A5, 12 Juli. Nama klip `ch05_YYYYMMDDhhmmss.mp4` jangan diubah: jam di dashboard diambil dari nama file
3. **`uji_13_dapur_restoran.mp4` dan `uji_19_dapur_vietnam.mp4`**: `data/videos/`
   1. Dipakai untuk: bahan CCTV 3 dapur (jam sepi dan jam sibuk)
4. **`cctv3_parkiran.mp4`**: `data/videos/uji_16_parkir_mobil_jepang.mp4`
   1. Dipakai untuk: bahan CCTV 4 parkiran
5. **`ch14_20261107050425.mp4`** (boleh tidak ada): `data/videos/socialmonkey_ch14/ch14_20261107120425.mp4`
   1. Dipakai untuk: CCTV 2 ruang makan Social Monkey. Namanya diganti otomatis ke jam 12:04, karena jam DVR-nya salah
6. Setelah semua terunduh, skrip otomatis menjalankan `scripts/buat_klip_demo.py`. Skrip ini memotong video dapur dan parkiran menjadi klip berjam simulasi di `data/videos/dapur_demo/` dan `data/videos/parkir_demo/`.

**Privasi:** klip ruang makan memperlihatkan wajah tamu Baba Bistro (izin pemilik hanya untuk project ini). Simpan hanya di laptopmu, jangan diunggah atau dibagikan ke mana pun, dan jangan tulis link Drive di repo, chat grup, atau tempat umum.

Unduh manual (tanpa skrip): buka link Drive, unduh semua, lalu taruh persis sesuai tabel (zip diekstrak ke folder klip).

## 8. Cek semua test lulus

```powershell
$env:PYTHONPATH="src"; python -m pytest -p no:cacheprovider -o addopts="" -q
cd dashboard; php artisan test; cd ..
```

Mac/Linux: `PYTHONPATH=src .venv/bin/python -m pytest -p no:cacheprovider -o addopts="" -q`.

Per 1 Desember 2026 di `main`: **156 Python + 66 Laravel lulus**. Test tidak butuh video, model besar, atau MySQL asli.

## 9. Jalankan demo 4 CCTV

MySQL XAMPP harus menyala. Dari folder utama `cctv`:

```powershell
python scripts\buat_klip_demo.py
python scripts\demo.py
```

1. `buat_klip_demo.py` cukup sekali: membuat klip dapur jam 07–21 (`data\videos\dapur_demo`, untuk D11 jam dapur paling sibuk) dan klip parkiran jam 07, 12, 18 + malam 22:30 (`data\videos\parkir_demo`, untuk P9 dan P7). Jamnya simulasi. Butuh `uji_13_dapur_restoran.mp4`, `uji_19_dapur_vietnam.mp4`, `uji_16_parkir_mobil_jepang.mp4` di `data\videos` (minta ke Risky kalau belum ada).
2. CCTV 1 ruang makan (Baba Bistro), CCTV 2 ruang makan (Social Monkey, folder `data\videos\socialmonkey_ch14` berisi satu klip dari Drive tim `CCTV_RCIS/A1_A2_A14_07NOV`: unduh `ch14_20261107050425.mp4` lalu **ganti namanya jadi `ch14_20261107120425.mp4`** (jam DVR-nya salah; jam 05 dianggap di luar jam buka); kalau belum ada, CCTV 2 dilewati), CCTV 3 dapur, CCTV 4 parkiran. Database `rcis_demo` (dikosongkan tiap mulai; `rcis` tidak disentuh).
3. Buka http://localhost:8080, login dengan akun admin dari langkah 6.
4. Berhenti: Ctrl+C. Log: `data\run\` (`dashboard.log`, `bot.log`, `cctv1.log` … `cctv4.log`).
5. Video diputar sekali; setelah CCTV 1 habis dashboard tetap jalan untuk melihat Laporan. `python scripts\demo.py --loop` = video diulang.
6. Laptop berat: tutup aplikasi lain. Keempat CCTV jalan bersamaan (di Mac Risky, `uji.sh` menjeda CCTV yang tidak sedang dilihat).

Di Mac boleh juga `bash scripts/uji.sh demo` (cara Risky). Fitur yang tampil mengikuti centangan tiap CCTV (**Ubah pengaturan** di tab); setelah mengubah centangan, Ctrl+C lalu jalankan lagi. Daftar fitur: `rancangan_ide/FITUR.md`.

## 10. Ambil pembaruan dari Risky

```powershell
git pull
pip install -r requirements.txt
cd dashboard; composer install; php artisan migrate --force; cd ..
python scripts\demo.py
```

Kalau Risky bilang **model baru**: hapus file lama di `models\` yang disebut, lalu `python scripts\ambil_data.py` (file yang sudah ada tidak ditimpa).

## 11. Masalah yang sering muncul

1. **`MySQL belum jalan atau akun di .env salah`**: MySQL mati, atau user/password salah
   1. Solusi: XAMPP → Start MySQL; cek `RCIS_MYSQL_*` di `.env`
2. **`Access denied ... rcis_demo`**: User belum punya hak ke `rcis_demo`
   1. Solusi: Ulangi langkah 5 nomor 5 untuk `rcis_demo`
3. **`Unknown database`**: Database belum dibuat
   1. Solusi: Langkah 5 nomor 3
4. **`Video demo belum ada`**: Langkah 7 belum jalan
   1. Solusi: `python scripts\ambil_data.py`
5. **`Link folder Drive 'deteksi' belum ada`**: `RCIS_DATA_DRIVE_URL` kosong
   1. Solusi: Minta link ke Risky, isi di `.env`
6. **`could not find driver` / error `mbstring`**: Extension PHP belum aktif
   1. Solusi: Langkah 1 bagian `php.ini`
7. **`php` tidak dikenal / versi 8.2**: PATH masih ke PHP XAMPP atau belum diatur
   1. Solusi: Taruh `C:\php` paling atas di PATH, buka terminal baru
8. **Port 8080 dipakai**: Demo sebelumnya masih jalan
   1. Solusi: Tutup terminal lamanya, atau restart laptop
9. **Video sangat lambat**: Tanpa GPU NVIDIA
   1. Solusi: Normal di CPU; tutup aplikasi lain
