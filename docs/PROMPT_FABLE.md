
Salin semua teks di bawah garis ke sesi Fable, dijalankan dari folder `~/Documents/cctv`.

---

Kamu melanjutkan project magang RCIS di `~/Documents/cctv`: analitik CCTV kantor (kamera BARDI via RTSP, YOLO11s CoreML + ByteTrack di Mac M4) yang menulis ke MySQL XAMPP database `rcis`, dengan dashboard Laravel 13 di `dashboard/`. Balas dalam Bahasa Indonesia, bahasa sederhana (user mahasiswa TI, pemula soal CCTV).

## Baca dulu (jangan baca seluruh repo)
- `README.md` bagian 1–3, `dashboard/README.md`, `DOKUMENTATION.md` (entri Senin 9 November).
- `git log --oneline -5` dan `git status`. Ada perubahan belum di-commit (video live hanya saat ditonton, link video HMAC, tombol unduh CSV, `scripts/autostart.sh`, `scripts/run_*.sh`). Itu kerja yang sudah selesai dan teruji, jangan dibatalkan.

## Aturan wajib
1. **Jangan sentuh data user.** Jangan tulis ke MySQL `rcis` milik user, `data/backups/`, atau `data/alerts/` saat tes. Unit test pakai `tests/memdb.py` (`memory_storage()`). Uji nyata pakai MariaDB sementara dari binary XAMPP di folder sementara: `mysql_install_db --no-defaults --basedir=/Applications/XAMPP/xamppfiles --datadir=<tmp>/data`, lalu `mysqld --no-defaults --port=3307 --socket=mysql.sock` dijalankan dari dalam folder tmp (path socket > 103 karakter gagal), impor `dashboard/database/rcis.sql`, set `RCIS_MYSQL_PORT=3307` dan `RCIS_BACKUP_DIR=<tmp>`. Matikan setelah selesai.
2. **Rahasia:** jangan pernah menampilkan isi `.env` / `dashboard/.env` (password kamera, MySQL, admin, `RCIS_WEB_PASSWORD`, `RCIS_ENGINE_SECRET`, token Telegram). Saat perlu mengecek, tampilkan `(terisi)` / `(KOSONG)` saja.
3. **Dilarang training model apa pun di Mac.** Konversi/ekspor model boleh.
4. **Privasi:** tanpa face recognition, tidak menyimpan potongan gambar orang, DB hanya data anonim, foto alert wajib diburamkan.
5. **Git:** commit boleh setelah semua test lulus, **tanpa** trailer `Co-Authored-By`, tanpa `--no-verify`. **Jangan push** kecuali user minta.
6. Sebelum menghapus file/data milik user: jelaskan dampaknya dan tunggu konfirmasi.
7. Kode minimal: pakai yang sudah ada di codebase, tanpa abstraksi yang tidak diminta. Logika baru yang tidak sepele wajib punya test.

## Tugas (kerjakan berurutan)

### 1. Pengamanan dashboard untuk jaringan kantor
Masalah: `dashboard/.env` masih `APP_ENV=local` dan `APP_DEBUG=true`, padahal `scripts/run_dashboard.sh` membuka dashboard ke seluruh Wi-Fi (`0.0.0.0:8080`). Halaman error debug membocorkan detail server.
- Ubah `dashboard/.env` dan `dashboard/.env.example` ke `APP_ENV=production`, `APP_DEBUG=false`. Ubah nilai saja, jangan tampilkan isi file lain.
- Pastikan `php artisan test` tetap lulus (phpunit.xml punya env sendiri).
- Selesai jika: request yang memicu error mengembalikan halaman 500 generik tanpa stack trace (cek dengan `php artisan serve` di port sementara + `curl`, lalu matikan).

### 2. Batas umur data (retensi)
Masalah: `docs/PRIVACY.md` menjanjikan event zona/garis/aktivitas disimpan 30 hari dan data kunjungan 12 bulan, tapi belum ada kode yang menghapus data lama, dan foto alert di `data/alerts/` menumpuk selamanya.
- Tambah di `configs/detection.yaml` bagian `analytics:` dan `AnalyticsConfig`: `retention_event_days: 30` (zone_events, line_crossings, activity_events, alerts, table_sessions) dan `retention_visit_days: 365` (visits). Nilai 0 = tidak dihapus.
- Tambah method kecil di `src/rcis/storage.py` (pakai `_write` yang sudah ada) untuk `DELETE ... WHERE <kolom waktu> < NOW() - INTERVAL n DAY`. Kolom waktu: `visits.entered_at`, `zone_events.enter_at`, `line_crossings.crossed_at`, `activity_events.start_at`, `alerts.created_at`, `table_sessions.seated_at`. Hati-hati: `tests/memdb.py` memakai SQLite yang tidak mengenal `INTERVAL`. Hitung batas tanggalnya di Python (`datetime.now() - timedelta(days=n)`), lalu kirim sebagai parameter.
- Hapus juga file `data/alerts/*.jpg` yang lebih tua dari `retention_event_days`.
- Panggil saat pipeline mulai dan setiap 24 jam (ikuti pola `_backup` di `src/rcis/pipeline.py`). Error tidak boleh menghentikan analitik, cukup log warning.
- Test di `tests/unit/` memakai `memory_storage()` dan `tmp_path`: baris lama terhapus, baris baru tetap; nilai 0 tidak menghapus apa pun.
- Perbarui tabel retensi di `docs/PRIVACY.md` (sebut MySQL, bukan SQLite).

### 3. Log auto-start tidak membengkak
`scripts/autostart.sh` menulis log ke `~/Library/Logs/rcis-engine.log` dan `rcis-dashboard.log` tanpa batas. Di awal `scripts/run_engine.sh` dan `scripts/run_dashboard.sh`: jika lognya > 50 MB, pindahkan ke `.log.1` (timpa yang lama). Cukup beberapa baris bash. Cek dengan `bash -n`.

### 4. Perbarui dokumen yang ketinggalan
`docs/ARCHITECTURE.md`, `docs/ROADMAP.md`, `docs/PRIVACY.md`, `docs/TECH_STACK.md`, `docs/CHECKLIST_SENIN.md` masih menyebut SQLite / dashboard FastAPI / Streamlit. Sesuaikan dengan kondisi sekarang:
- Python menulis langsung ke MySQL, dengan antrian di memori kalau MySQL putus dan backup `mysqldump` per jam.
- Dashboard Laravel dengan role admin/petugas.
- Python `--web` hanya menyediakan video, heatmap, dan foto alert.
- Model `models/yolo11s.mlpackage` (Neural Engine) dengan cadangan `.pt`.
- Mode kantor: tanpa status duduk, loitering mati.

Di `TECH_STACK.md`, perbaiki: tracker yang dipakai adalah `ultralytics.trackers.byte_tracker.BYTETracker` (**AGPL-3.0**), bukan `supervision`. Ringkas saja, jangan menulis ulang semuanya.

### 5. Verifikasi dan catat
- `PYTHONPATH=src .venv/bin/python -m pytest -q` dan `cd dashboard && php artisan test` harus lulus. Laporkan angka yang dihitung ulang dari output, bukan angka lama.
- Tambah entri hari ini di `DOKUMENTATION.md` (format: Dikerjakan / Hasil / Kendala), lalu perbarui bagian "Progres" dan "Kekurangan" di `README.md`.
- Commit lokal (aturan nomor 5). Jangan push.

## Di luar cakupan (jangan dikerjakan)
- Penyetelan dari hasil uji kamera (batas laptop, gender, relink ID, CoreML vs `.pt`): menunggu user menguji di kantor.
- HTTPS, tahap restoran, training model.

## Laporan akhir ke user
Singkat, Bahasa Indonesia: apa yang berubah per tugas, hasil test (angka asli), apa yang belum diverifikasi, dan hal yang harus dilakukan user. Contohnya menjalankan ulang `bash scripts/autostart.sh install` kalau script berubah, atau `php artisan config:clear` setelah `.env` berubah.
