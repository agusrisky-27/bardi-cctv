
Salin semua teks di bawah garis ke sesi Fable, dijalankan dari folder `~/Documents/cctv`. Jalankan saat Mac dan kamera sudah di kantor.

---

Kamu melanjutkan project magang RCIS di `~/Documents/cctv`: analitik CCTV kantor (kamera BARDI via RTSP, YOLO11s CoreML + ByteTrack di Mac M4) yang menulis ke MySQL XAMPP database `rcis`, dengan dashboard Laravel 13 di `dashboard/`. Kodenya sudah lengkap. Tahap sekarang: pemasangan dan uji di kantor bersama user, lalu penyetelan dari hasil uji. Balas dalam Bahasa Indonesia, bahasa sederhana (user mahasiswa TI, pemula soal CCTV).

## Kondisi terakhir (dicek 14 November 2026)
- Sudah selesai, **jangan dikerjakan ulang**: alert di luar jam kerja (`security.open_hour: 8`, `close_hour: 17`), retensi data, mode produksi dashboard, script autostart, unduh CSV. Test terakhir: 46 Python + 10 Laravel lulus.
- Commit lokal `5e20c47` dan `4db6278` belum di-push (`main` 2 commit di depan `origin/main`).
- Kamera tidak terjangkau: `.env` mengarah ke `192.168.88.244:8554`, sedangkan Mac terakhir ada di jaringan `10.0.x.x`. Kemungkinan IP kamera berubah, atau Mac belum di Wi-Fi yang sama dengan kamera.
- Belum ada: `configs/zones.yaml`, auto-start (`tidak terpasang`), file di `data/backups/`.
- Akun MySQL `guestpro` punya hak penuh ke **semua** database XAMPP. SQL pembatasan ke `rcis` sudah diuji di MariaDB sementara (engine, backup, retensi, migrasi, login, dan CSV tetap jalan; database lain ditolak), tapi belum dijalankan di MySQL asli.

## Baca dulu (jangan baca seluruh repo)
- `README.md` bagian 1–4, `dashboard/README.md`, `docs/CHECKLIST_SENIN.md` bagian B–G, `DOKUMENTATION.md` entri Rabu 11 November.
- `git log --oneline -5` dan `git status`.
- Pengaturan di `configs/detection.yaml`. Format zona: `configs/zones.example.yaml` dan `load_zones()` di `src/rcis/analytics.py`.

## Aturan wajib
1. **Data user.** Unit test tidak boleh menulis ke MySQL `rcis` milik user, `data/backups/`, atau `data/alerts/`: pakai `tests/memdb.py` (`memory_storage()`). Uji SQL pakai MariaDB sementara dari binary XAMPP di port 3307. Menjalankan mesin analitik dengan kamera asli memang menulis data asli ke `rcis`; itu tujuannya, tapi minta izin user dulu. Membaca `rcis` untuk mengecek hasil uji boleh, hanya `SELECT`.
2. **Rahasia.** Jangan pernah menampilkan isi `.env` / `dashboard/.env` (password kamera, MySQL, admin, `RCIS_WEB_PASSWORD`, `RCIS_ENGINE_SECRET`, token Telegram). `RCIS_RTSP_URL` berisi password: jangan cetak, cukup host dan port-nya. Saat mengecek, tampilkan `(terisi)` / `(KOSONG)` saja.
3. **Dilarang training model apa pun di Mac.** Konversi/ekspor model boleh, di venv sementara (torch 2.7 + numpy < 2), bukan di `.venv` project.
4. **Privasi.** Tanpa face recognition. Jangan simpan potongan gambar orang. DB hanya data anonim. Foto alert wajib diburamkan. Pengecualian satu-satunya: satu foto kamera untuk menggambar zona (Tugas 2), di folder sementara, dihapus setelah selesai.
5. **Git.** Commit setelah semua test lulus, **tanpa** trailer `Co-Authored-By`, dan jangan melewati pre-commit hook. **Push hanya jika user menjawab "ya" di Tahap 0.** Tanpa `--force`.
6. Sebelum menghapus, mematikan, atau memasang layanan: jelaskan fungsinya dan dampaknya, tunggu konfirmasi.
7. Kode minimal: pakai yang sudah ada. Logika baru yang tidak sepele wajib punya test.
8. **Satu mesin analitik saja.** Jika autostart sudah terpasang (`bash scripts/autostart.sh status`), jangan menjalankan `run_engine.sh` manual juga (port 8000 dan kamera bentrok).
9. Nyatakan mana yang terverifikasi (sebut perintah/output) dan mana yang dugaan.

## Tahap 0. Tanya user sekali di awal (satu pesan)
1. Apakah Mac sudah di Wi-Fi kantor yang sama dengan kamera, dan kamera sudah dipasang di posisi tetap serta menyala? (Jika belum: kerjakan hanya Tugas 7 dan 8, lalu laporan.)
2. Berapa orang yang bisa ikut uji, dan kapan? (±30 menit, untuk Tugas 4)
3. Apakah ada project lain di XAMPP yang login memakai akun `guestpro`? (untuk Tugas 7)
4. Boleh push ke GitHub di akhir? (ya / tidak)

## Tugas

### 1. Pastikan kamera tersambung
- Pastikan MySQL XAMPP menyala (`mysqladmin ping`).
- Ambil host/port dari `RCIS_RTSP_URL` tanpa mencetak password. Cek port terbuka (`nc -z -G 3 <host> 8554`).
- Jika tidak terbuka: bandingkan jaringan Mac (`ipconfig getifaddr en0`) dengan IP kamera. Minta user melihat IP kamera di app BARDI; bantu cari dengan `arp -a`. Ganti **hanya bagian host** di `.env` dengan script, tanpa menampilkan isinya. Jika IP benar tapi port tertutup: minta user menyalakan ulang ONVIF di app BARDI.
- Jika login ditolak (HTTP 401/406): password ONVIF berubah. Minta user mengisinya sendiri di `.env`.
- Selesai jika satu frame bisa dibaca dengan OpenCV, tanpa menyimpan frame ke disk.
- Ingatkan user: matikan auto-tracking/patrol kamera, bersihkan lensa, posisi serong dari atas (±2 m).

### 2. Zona sisi kiri dan kanan meja
Tujuan: `configs/zones.yaml` berisi dua zona jenis `area`, `sisi_kiri` dan `sisi_kanan`, dibelah di garis tengah meja. Zona mencakup permukaan meja di depan kursi beserta kursinya, karena kaki orang yang duduk tertutup meja. Koordinat `normalized` 0–1. File ini diabaikan git.
- **Cara A (disarankan):** pandu user menjalankan `python scripts/draw_zones.py --source rtsp` sesuai README bagian "Mengisi area kiri dan kanan meja". Mesin analitik harus berhenti dulu.
- **Cara B (jika user minta dibantu):** ambil satu frame, sebaiknya saat ruangan kosong, ke folder sementara (scratchpad). Putar 180° jika `RCIS_CAMERA_ROTATE=180`, sama seperti `scripts/draw_zones.py`. Usulkan dua poligon, gambar garisnya di salinan frame, minta user menyetujui. Setelah setuju, tulis `configs/zones.yaml` lalu **hapus kedua gambar**.
- Selesai jika log mesin analitik mencatat `Analytics: 2 zones`.

### 3. Pasang auto-start dan akses dari HP
- Jelaskan dampaknya (dua layanan launchd menyala saat login, nyala ulang jika crash, Mac tidak tidur selama dicolok charger). Minta izin, lalu jalankan `bash scripts/autostart.sh install` dan `status`.
- Hentikan dulu `artisan serve` / engine yang jalan manual (jelaskan ke user), supaya port 8000/8080 tidak bentrok.
- Cek baris terakhir `~/Library/Logs/rcis-engine.log` dan `rcis-dashboard.log`. Jika muncul `Operation not permitted`: minta user menambah `/bin/bash` di System Settings → Privacy & Security → Full Disk Access.
- Minta user mengeklik "Izinkan" untuk `php` dan `python` di firewall macOS. Berikan alamat `http://<IP-Mac>:8080` untuk dibuka di HP. Selesai jika user melapor bisa login dan video live tampil di HP.
- Setelah 1 jam: harus ada file di `data/backups/`.

### 4. Uji akurasi bersama user
Pakai tabel `docs/CHECKLIST_SENIN.md` bagian F. Untuk setiap skenario: catat jam mulai dan selesai, user mengisi angka manual, kamu menghitung angka program dengan `SELECT` ke `rcis` pada rentang waktu itu, lalu `akurasi = 1 - |program - manual| / manual`.

| Skenario | Angka program dari |
|---|---|
| Semua peserta (rencana: 2 orang) masuk, diam 1 menit, keluar | `visits` (jumlah baris, `total_seconds`) |
| 1 orang keluar-masuk 3 kali | `visits` (harus 3) |
| 1 orang di sisi kiri 1 menit, lalu sisi kanan 1 menit | `zone_events` (`zone_name`, `seconds`) |
| 2 orang memakai laptop 2 menit (stopwatch) | `activity_events` (`activity = 'laptop'`) |
| Orang lewat di belakang orang lain | `visits`: bertambah atau tidak karena ID berganti |
| Gender per orang | `visits.gender_est`: berapa yang `unknown` |
| Maks. orang bersamaan | panel dashboard / `live_status` |

Isi tabel bagian F, dan simpan ringkasannya (tanpa nama orang) di `DOKUMENTATION.md`.

### 5. Ukur performa minimal 1 jam
Script kecil di latar belakang, setiap 10 menit mencatat ke file di scratchpad:
- FPS dari baris `Frame N | FPS:` terakhir di log engine.
- CPU% dan RAM proses Python engine (`ps -o %cpu,rss -p <pid>`).
- Status suhu (`pmset -g therm`, tanpa sudo).

Laporkan rata-rata dan nilai terburuk. Batas aman: FPS ≥ 8 dan tidak ada thermal/performance warning. Matikan script setelah selesai.

### 6. Setel angka dari hasil uji (hanya jika ada bukti)
Ubah satu angka setiap kali, ulangi skenario terkait, catat sebelum/sesudah. Jangan ubah apa pun jika hasil sudah cocok.

| Gejala | Ubah di `configs/detection.yaml` |
|---|---|
| Kunjungan lebih banyak dari manual (ID berganti) | `relink_max_distance` 0.2 → 0.3, atau `lost_track_buffer_frames` naik |
| Dua orang berbeda tercatat satu kunjungan | `relink_max_distance` turun ke 0.15 |
| Laptop sering tidak tercatat | `laptop_min_confidence` 0.25 → 0.2, atau `laptop_near_margin` 0.3 → 0.4 |
| Laptop tercatat padahal tidak ada | `laptop_min_confidence` naik ke 0.3 |
| Gender kebanyakan `unknown` | `gender_min_height_ratio` 0.25 → 0.15, lalu `gender_min_votes` 5 → 3. Jangan turunkan `gender_min_confidence` di bawah 0.6 |
| FPS < 8 atau ada thermal warning | `frame_stride` 2 → 3 dan `lost_track_buffer_frames` 50 → 33 |

Mengubah `input_size` atau ganti ke `yolo11n` butuh konversi ulang `.mlpackage`: hanya jika tabel di atas tidak cukup, dan tanya user dulu. Setelah setiap perubahan `pytest` harus tetap lulus, lalu `launchctl kickstart -k gui/$(id -u)/com.rcis.engine` supaya pengaturan baru terpakai.

### 7. Batasi akun MySQL `guestpro`
- Jika user menjawab ada project lain yang memakai `guestpro`: **jangan** batasi. Sarankan membuat akun baru khusus `rcis` (tulis SQL-nya untuk user), lalu berhenti di sini.
- Jika tidak ada: berikan SQL ini untuk dijalankan **user sendiri** di phpMyAdmin sebagai `root` (tab SQL). Jangan menjalankannya sendiri.
  ```sql
  REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'guestpro'@'localhost';
  GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES, LOCK TABLES ON `rcis`.* TO 'guestpro'@'localhost';
  FLUSH PRIVILEGES;
  ```
- Setelah user menjalankan, verifikasi:
  - `SHOW GRANTS` sebagai `guestpro` hanya menyebut `rcis`.
  - Dashboard masih bisa login.
  - `live_status.updated_at` masih diperbarui oleh engine (jika engine jalan).

### 8. Catat, test, commit
- `PYTHONPATH=src .venv/bin/python -m pytest -q` dan `cd dashboard && php artisan test` harus lulus. Laporkan angka yang dihitung ulang dari output.
- Tulis entri pada **tanggal uji yang sebenarnya** di `DOKUMENTATION.md` (format: Dikerjakan / Hasil / Kendala). Jika tanggalnya sudah masuk minggu baru, buat judul minggu baru dengan format yang sama ("Minggu 3 — 16 s.d. 22 November 2026", hari Senin–Jumat).
- Perbarui bagian "Progres", "Yang Akan Dikerjakan", dan "Kekurangan" di `README.md`.
- Commit lokal (aturan 5). Push hanya jika user menjawab "ya" di Tahap 0.

## Di luar cakupan (cukup ingatkan user)
- Kunci IP kamera di router (DHCP reservation): butuh akses admin router.
- Backup ke Google Drive: user belum memutuskan (manual, atau Google Drive for desktop + `RCIS_BACKUP_DIR`).
- HTTPS, tahap restoran, training model, lisensi Ultralytics jika dijual.

## Laporan akhir ke user
Singkat, Bahasa Indonesia:
- Per tugas: selesai / dilewati / gagal, beserta buktinya.
- Tabel akurasi dan hasil performa (angka asli).
- Angka yang diubah, sebelum dan sesudah.
- Apa yang belum diverifikasi.
- Langkah yang masih harus dilakukan user.
