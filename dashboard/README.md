# Dashboard CCTV Analitik (Laravel + MySQL)

Web untuk banyak pengguna: **admin (bos)** melihat dashboard dan mengelola akun, **petugas** hanya melihat dashboard.
Data ditulis langsung ke MySQL oleh mesin analitik Python (folder induk `cctv/`). Nyalakan MySQL di XAMPP sebelum menjalankan Python.

```text
Kamera --RTSP--> Python (YOLO, tracking) --> MySQL `rcis` <-- Laravel (folder ini) <-- browser bos / petugas
                                     \--> backup .sql per jam (data/backups)
```

## Kebutuhan

- XAMPP (manager-osx): nyalakan **MySQL Database**. phpMyAdmin di `http://localhost/phpmyadmin`.
- PHP 8.3+ dan Composer dari Homebrew (`php -v`). PHP bawaan XAMPP (8.0) terlalu lama untuk Laravel 13.

## Pemasangan (sekali saja)

1. phpMyAdmin → tab **Import** → pilih `database/rcis.sql` → **Go**. Database `rcis` dan semua tabel dibuat.
2. Isi `.env` di folder ini:
   - `DB_USERNAME` / `DB_PASSWORD`: akun MySQL XAMPP (bawaan: `root`, password kosong).
   - `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`: akun admin pertama.
3. Buat akun admin:
   ```bash
   cd ~/Documents/cctv/dashboard
   php artisan db:seed
   ```
   Dashboard berjalan dalam mode produksi, jadi perintah ini bertanya dulu: jawab `yes`.
4. Isi `.env` di folder induk `cctv/` supaya Python menulis ke MySQL yang sama:
   `RCIS_MYSQL_HOST=127.0.0.1`, lalu `RCIS_MYSQL_USER` / `RCIS_MYSQL_PASSWORD` sama dengan langkah 2.

## Menjalankan

Nyalakan **MySQL** di XAMPP dulu.

**Cara A, otomatis (disarankan untuk dipakai harian).** Sekali pasang, lalu mesin analitik dan dashboard menyala sendiri setiap Mac login, dan dinyalakan ulang jika crash:
```bash
cd ~/Documents/cctv
bash scripts/autostart.sh install
```
- Cek: `bash scripts/autostart.sh status`. Matikan dan hapus: `bash scripts/autostart.sh uninstall`.
- Log: `~/Library/Logs/rcis-engine.log` dan `~/Library/Logs/rcis-dashboard.log`.
- Selama program jalan dan Mac dicolok charger, Mac tidak tidur. Menutup layar tetap membuat Mac tidur.

**Cara B, manual (untuk mencoba).** Dua Terminal:
```bash
cd ~/Documents/cctv
bash scripts/run_engine.sh
```
```bash
cd ~/Documents/cctv
bash scripts/run_dashboard.sh
```

Buka `http://127.0.0.1:8080` dan masuk dengan akun admin. Akun petugas dibuat di menu **Kelola akun**.

## Membuka dari HP / laptop bos (Wi-Fi yang sama)

1. Cari IP Mac: `ipconfig getifaddr en0` (contoh `192.168.88.210`).
2. Di HP buka `http://<IP-Mac>:8080`, lalu masuk dengan akun masing-masing.
3. Video live ikut tampil tanpa password kedua: Laravel membuat link video bertanda tangan yang berlaku 1 jam, memakai `RCIS_ENGINE_SECRET` (`.env` ini) yang harus **sama persis** dengan `RCIS_WEB_PASSWORD` (`.env` Python). Keduanya sudah diisi.
4. Pertama kali, macOS bertanya **"Izinkan php / python menerima koneksi masuk?"** → klik **Izinkan**. Jika terlanjur menolak: System Settings → Network → Firewall → Options → ubah `php` dan `python3.12` ke "Allow incoming connections".

## Unduh rekap

Tombol **Unduh rekap (CSV)** di dashboard mengunduh rentang yang sedang dipilih (hari ini / kemarin / 7 hari / 30 hari): ringkasan, kunjungan per jam atau per hari, sisi kiri/kanan, pemakaian laptop per orang, dan daftar semua kunjungan. File terbuka langsung di Excel atau Numbers (pemisah `;`, desimal koma).

## Catatan

- Port 8000 dipakai Python (video live), Laravel memakai 8080.
- Video live hanya diproses saat ada yang membuka dashboard, jadi Mac lebih ringan saat tidak ada yang menonton.
- Jika autostart gagal dengan pesan `Operation not permitted` di log: System Settings → Privacy & Security → Full Disk Access → tambahkan `/bin/bash` (project ada di folder Documents yang dilindungi macOS).
- Data hanya agregat dan anonim: tanpa wajah, tanpa nama. Orang yang keluar lalu masuk lagi dihitung sebagai kunjungan baru.
- Test: `php artisan test`.
