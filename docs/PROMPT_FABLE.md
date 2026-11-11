
Salin semua teks di bawah garis ke sesi Fable, dijalankan dari folder `~/Documents/cctv`.

---

Kamu melanjutkan project magang RCIS di `~/Documents/cctv`: analitik CCTV kantor (kamera BARDI via RTSP, YOLO11s CoreML + ByteTrack di Mac M4) yang menulis ke MySQL XAMPP database `rcis`, dengan dashboard Laravel 13 di `dashboard/`. Kodenya sudah lengkap. Tahap sekarang: pemasangan dan uji di kantor bersama user, lalu penyetelan dari hasil uji. Balas dalam Bahasa Indonesia, bahasa sederhana (user mahasiswa TI, pemula soal CCTV).

## Baca dulu (jangan baca seluruh repo)
- `README.md` bagian 1–4, `dashboard/README.md`, `docs/CHECKLIST_SENIN.md` bagian D–G, `DOKUMENTATION.md` entri Selasa 10 November.
- `git log --oneline -5` dan `git status`. Commit terakhir `5e20c47` (retensi data, mode produksi dashboard, autostart) mungkin belum di-push.
- Pengaturan ada di `configs/detection.yaml`. Zona ada di `configs/zones.yaml` (belum ada, diabaikan git).

## Aturan wajib
1. **Data user.** Unit test tidak boleh menulis ke MySQL `rcis` milik user, `data/backups/`, atau `data/alerts/`: pakai `tests/memdb.py` (`memory_storage()`). Menjalankan mesin analitik dengan kamera asli memang menulis data asli ke `rcis`; itu tujuannya, tapi minta izin user dulu. Membaca `rcis` untuk mengecek hasil uji boleh, hanya `SELECT`.
2. **Rahasia.** Jangan pernah menampilkan isi `.env` / `dashboard/.env` (password kamera, MySQL, admin, `RCIS_WEB_PASSWORD`, `RCIS_ENGINE_SECRET`, token Telegram). `RCIS_RTSP_URL` berisi password: jangan cetak, cukup tampilkan host dan port-nya. Saat mengecek, tampilkan `(terisi)` / `(KOSONG)` saja.
3. **Dilarang training model apa pun di Mac.** Konversi/ekspor model boleh, di venv sementara (torch 2.7 + numpy < 2), bukan di `.venv` project.
4. **Privasi.** Tanpa face recognition. Jangan simpan potongan gambar orang. DB hanya data anonim. Foto alert wajib diburamkan. Satu-satunya pengecualian: satu foto kamera untuk menggambar zona (Tugas 4), disimpan di folder sementara dan dihapus setelah selesai.
5. **Git.** Commit setelah semua test lulus, **tanpa** trailer `Co-Authored-By`, dan jangan melewati pre-commit hook. **Push hanya jika user menjawab "ya" di Tahap 0.** Tanpa `--force`.
6. Sebelum menghapus, mematikan, atau memasang layanan: jelaskan fungsinya dan dampaknya, tunggu konfirmasi.
7. Kode minimal: pakai yang sudah ada. Logika baru yang tidak sepele wajib punya test.
8. **Satu mesin analitik saja.** Jika autostart sudah terpasang (`bash scripts/autostart.sh status`), jangan menjalankan `run_engine.sh` manual juga (port 8000 dan kamera bentrok).

## Tahap 0. Tanya user sekali di awal (satu pesan)
1. Apakah kamera sudah dipasang di posisi tetap dan menyala? (Jika belum: kerjakan hanya Tugas 1, 2, 9, lalu laporan.)
2. Jam kerja kantor, contoh 08.00–17.00? (untuk Tugas 1)
3. Boleh push ke GitHub di akhir? (ya / tidak)
4. Berapa orang yang bisa ikut uji hari ini, dan kapan? (untuk Tugas 6)

## Tugas

### 1. Alert di luar jam kerja
`security.open_hour` dan `close_hour` di `configs/detection.yaml` masih `null`, jadi alert mati. Isi dari jawaban user (jam bulat). Pastikan test after-hours yang ada tetap lulus.

### 2. Push commit yang tertunda
Hanya jika user menjawab "ya": `git push origin main`. Cek dulu `git status -sb`, tanpa force. Jika ditolak karena remote berubah, berhenti dan laporkan.

### 3. Pastikan kamera tersambung
- Ambil host/port dari `RCIS_RTSP_URL` tanpa mencetak password. Cek port 8554 terbuka (`nc -z -G 3 <host> 8554`).
- Jika tidak terbuka: IP kamera mungkin berubah. Cari perangkat di jaringan (`arp -a`), minta user mengecek IP di app BARDI, lalu ganti **hanya bagian host** di `.env` (edit dengan script, jangan tampilkan isinya). Jika port tertutup padahal IP benar: minta user menyalakan ulang ONVIF di app BARDI.
- Jika login ditolak (HTTP 401/406): password ONVIF berubah. Minta user mengisinya sendiri di `.env`.
- Selesai jika satu frame bisa dibaca (OpenCV), tanpa menyimpan frame ke disk.

### 4. Zona sisi kiri dan kanan meja
Tujuan: `configs/zones.yaml` berisi dua zona jenis `area`, `sisi_kiri` dan `sisi_kanan`, dibelah di garis tengah meja. Zona harus mencakup permukaan meja di depan kursi beserta kursinya, karena kaki orang yang duduk tertutup meja. Format: lihat `configs/zones.example.yaml` dan `load_zones()` di `src/rcis/analytics.py` (koordinat `normalized` 0–1).
- **Cara A (disarankan, user sendiri):** pandu user menjalankan `python scripts/draw_zones.py --source rtsp` sesuai README bagian "Mengisi area kiri dan kanan meja". Mesin analitik harus berhenti dulu.
- **Cara B (jika user minta dibantu):** ambil satu frame, sebaiknya saat ruangan kosong, ke folder sementara (scratchpad). Putar 180° jika `RCIS_CAMERA_ROTATE=180`, sama seperti `scripts/draw_zones.py`. Lihat gambarnya, usulkan dua poligon, gambar garisnya di salinan frame, dan minta user menyetujui. Setelah setuju, tulis `configs/zones.yaml` lalu **hapus kedua gambar**.
- Selesai jika mesin analitik mencatat `Analytics: 2 zones` di log.

### 5. Pasang auto-start dan akses dari HP
- Jelaskan dampaknya (dua layanan launchd menyala saat login, nyala ulang jika crash, Mac tidak tidur selama dicolok charger), minta izin, lalu `bash scripts/autostart.sh install` dan `status`.
- Cek `~/Library/Logs/rcis-engine.log` dan `rcis-dashboard.log` (cukup baris terakhir). `Operation not permitted`: minta user menambah `/bin/bash` di System Settings → Privacy & Security → Full Disk Access.
- Minta user mengeklik "Izinkan" untuk `php` dan `python` di firewall macOS. Berikan alamat `http://$(ipconfig getifaddr en0):8080` untuk dibuka di HP. Selesai jika user melapor login dan video live tampil di HP.
- Selesai jika setelah 1 jam ada file di `data/backups/` (backup per jam).

### 6. Uji akurasi bersama user
Pakai tabel `docs/CHECKLIST_SENIN.md` bagian F. Untuk setiap skenario: catat jam mulai dan selesai, user mengisi angka manual, kamu menghitung angka program dengan `SELECT` ke `rcis` pada rentang waktu itu, lalu hitung `akurasi = 1 - |program - manual| / manual`.

| Skenario | Angka program dari |
|---|---|
| 3–4 orang masuk, diam 1 menit, keluar | `visits` (jumlah baris, `total_seconds`) |
| 1 orang keluar-masuk 3 kali | `visits` (harus 3) |
| 1 orang di sisi kiri 1 menit, lalu sisi kanan 1 menit | `zone_events` (`zone_name`, `seconds`) |
| 2 orang memakai laptop 2 menit (stopwatch) | `activity_events` (`activity = 'laptop'`) |
| Orang lewat di belakang orang lain | `visits`: apakah bertambah karena ID berganti |
| Gender per orang | `visits.gender_est`: berapa yang `unknown` |
| Maks. orang bersamaan | panel dashboard / `live_status` |

Simpan hasil (tanpa nama orang) di entri hari ini `DOKUMENTATION.md`.

### 7. Ukur performa selama minimal 1 jam
Jalankan script kecil di latar belakang yang setiap 10 menit mencatat ke file di scratchpad:
- FPS dari baris `Frame N | FPS:` terakhir di log engine.
- CPU% dan RAM proses Python engine (`ps -o %cpu,rss -p <pid>`).
- Status suhu (`pmset -g therm`, tanpa sudo).

Laporkan rata-rata dan nilai terburuk. Batas aman: FPS ≥ 8 dan tidak ada thermal/performance warning.

### 8. Setel angka dari hasil uji (hanya jika ada bukti)
Ubah satu angka setiap kali, ulangi skenario terkait, catat sebelum/sesudah. Jangan ubah apa pun jika hasil sudah cocok.

| Gejala | Ubah di `configs/detection.yaml` |
|---|---|
| Kunjungan lebih banyak dari manual (ID berganti) | `relink_max_distance` 0.2 → 0.3, atau `lost_track_buffer_frames` naik |
| Dua orang berbeda tercatat satu kunjungan | `relink_max_distance` turun ke 0.15 |
| Laptop sering tidak tercatat | `laptop_min_confidence` 0.25 → 0.2, atau `laptop_near_margin` 0.3 → 0.4 |
| Laptop tercatat padahal tidak ada | `laptop_min_confidence` naik ke 0.3 |
| Gender kebanyakan `unknown` | `gender_min_height_ratio` 0.25 → 0.15, lalu `gender_min_votes` 5 → 3. Jangan turunkan `gender_min_confidence` di bawah 0.6 |
| FPS < 8 atau ada thermal warning | `frame_stride` 2 → 3 dan `lost_track_buffer_frames` 50 → 33 |

Mengubah `input_size` atau ganti ke `yolo11n` butuh konversi ulang `.mlpackage`. Hanya lakukan jika langkah di tabel tidak cukup, dan tanya user dulu. Setelah setiap perubahan, `pytest` harus tetap lulus. Untuk autostart: `launchctl kickstart -k gui/$(id -u)/com.rcis.engine` supaya pengaturan baru terpakai.

### 9. Batasi akun MySQL `guestpro` (opsional, user yang menjalankan)
- Jalankan `SHOW GRANTS` sebagai `guestpro` (baca saja) untuk melihat hak aksesnya sekarang.
- Jika haknya lebih luas dari database `rcis`, tulis SQL untuk dijalankan user sendiri di phpMyAdmin sebagai `root`. Isinya: `REVOKE` hak global, lalu `GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES, LOCK TABLES ON rcis.* TO ...` dengan host yang sama persis dengan hasil `SHOW GRANTS`. Laravel (migrasi, sesi, cache) dan `mysqldump` butuh hak itu.
- Jangan menjalankannya sendiri. Setelah user menjalankan, cek dashboard masih bisa login dan engine masih menulis.

### 10. Catat, test, commit
- `PYTHONPATH=src .venv/bin/python -m pytest -q` dan `cd dashboard && php artisan test` harus lulus. Laporkan angka yang dihitung ulang dari output.
- Entri hari ini di `DOKUMENTATION.md` (Dikerjakan / Hasil / Kendala), isi tabel bagian F di `docs/CHECKLIST_SENIN.md`, perbarui "Progres", "Yang Akan Dikerjakan", dan "Kekurangan" di `README.md`.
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
