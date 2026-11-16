# FABLE.md: tugas berikutnya untuk agen Fable

Salin semua teks di bawah garis ke sesi Fable, dijalankan dari folder `~/Documents/cctv`. Jalankan **setelah** user selesai training di Colab dan kamera menyala.

---

Kamu melanjutkan project RCIS (CCTV analitik restoran). Baca `CLAUDE.md` dulu: isinya konteks, aturan wajib, logika, dan perintah. Aturan di sana berlaku penuh, terutama: dilarang training di Mac, rahasia `.env` jangan ditampilkan, data uji tidak boleh masuk database `rcis` asli, commit tanpa co-author, push hanya jika user minta. Balas dalam Bahasa Indonesia sederhana.

Tujuan sesi ini: **uji coba alur restoran di ruangan user dengan data sementara**, lalu setel angka dari hasil uji.

## Tahap 0. Tanya user sekali (satu pesan)

1. Apakah `restaurant_detector.pt` sudah diunduh dari `MyDrive/cctv_resto/models/`? Kalau belum ditaruh di `models/`, minta user menaruhnya.
2. Apakah kamera sudah menyala dan dipasang tetap (sekitar 2 m, serong dari atas, auto-tracking BARDI mati)?
3. Berapa orang ikut uji (rencana: 2 orang), dan apakah ada piring + makanan untuk uji waktu tunggu?
4. Boleh push ke GitHub di akhir? (ya / tidak)

## Tugas

### 1. Cek model hasil training
- `models/restaurant_detector.pt` ada. Muat dengan `RestaurantDetector` dan cetak nama class-nya: harus ada `table`, `plate_food`, `waiter`. Kalau `table` tidak ada, berhenti dan laporkan (notebook perlu dijalankan ulang).
- Minta user menempel hasil evaluasi dari cell 9 notebook (mAP per class), lalu catat di `DOKUMENTATION.md`.

### 2. Sambungkan kamera
- Ambil host:port dari `RCIS_RTSP_URL` tanpa mencetak password. Cek `nc -z -G 3 <host> 8554`.
- Jika tertutup: IP kamera mungkin berubah. Scan port 8554 di subnet Mac (`ipconfig getifaddr en0`), atau minta user melihat IP di app BARDI. Ganti hanya bagian host di `.env` dengan script; backup `.env` dulu ke scratchpad.
- Login ditolak (401/406): password ONVIF berubah; user mengisi sendiri. Port tertutup padahal IP benar: user menyalakan ulang ONVIF di app.
- Selesai jika satu frame terbaca dengan OpenCV, tanpa menyimpan frame ke disk.

### 3. Gambar pintu
Pandu user menjalankan `python scripts/draw_zones.py --source rtsp` (engine mati): `l`, 2 klik di ambang pintu, ketik nama (`pintu_depan`), ulangi untuk pintu lain, lalu `s`. Meja tidak digambar.

### 4. Siapkan uji dengan database sementara
Ikuti resep "MariaDB sementara" di `CLAUDE.md`:
- Folder di scratchpad, port 3307, impor `dashboard/database/rcis.sql`.
- Salinan `configs/detection.yaml` dengan `exports_dir`/`alerts_dir` di folder sementara.
- Telegram dikosongkan, `RCIS_BACKUP_DIR` sementara.
- Engine: `--rtsp --web --detection-config <salinan>` di latar belakang, log ke file sementara.
- Dashboard: `php artisan serve --host=0.0.0.0 --port=8080` dengan `DB_PORT=3307`, admin sementara via `db:seed --force`. Tampilkan password admin sementara ke user, karena database ini dihapus setelah uji.
- Pastikan dulu port 8000/8080 kosong dan auto-start tidak jalan (`bash scripts/autostart.sh status`). Kalau ada proses lain, jelaskan dan minta izin sebelum mematikan.
- Cek log: `Restaurant detector loaded ... table ids [...]`, `doors: [...]`. Sekitar 15 detik kemudian meja muncul di video live (`meja_1 ruangan`).

### 5. Uji akurasi bersama user
Untuk tiap skenario: catat jam mulai dan selesai, user mengisi angka manual, kamu membaca angka program dengan `SELECT` ke database sementara. Hitung `akurasi = 1 - |program - manual| / manual`.

| # | Skenario | Manual | Sumber angka program |
|---|---|---|---|
| 1 | Meja terdeteksi | jumlah meja di ruangan | `analytics.tables`, kotak di video live |
| 2 | 2 orang masuk lewat pintu, duduk di satu meja 2 menit, lalu pergi | 2 masuk, 2 keluar, 1 rombongan berdua | `line_crossings`, `table_sessions.party_size` (tercatat ±2 menit setelah meja kosong) |
| 3 | 1 orang duduk sendiri di meja lain 2 menit | 1 rombongan sendiri | `table_sessions` |
| 4 | Duduk, lalu setelah ±1 menit piring berisi makanan diletakkan | ±60 dtk | `table_sessions.wait_seconds` |
| 5 | Meja kosong digeser, tunggu 5 menit | meja tetap terdeteksi (nama boleh berganti) | `analytics.tables` |
| 6 | 1 orang keluar-masuk 3 kali | 3 kunjungan | `visits` |
| 7 | Gender, maks. orang bersamaan | | `visits.gender_est`, dashboard |

Untuk uji, `table_merge_gap_seconds` boleh diturunkan sementara di salinan config, supaya rombongan cepat tercatat. Catat nilainya.

Cek juga dashboard di Mac dan di HP (`http://<IP-Mac>:8080`). Jika diminta, user mengeklik **Izinkan** untuk `php`/`python` di firewall. Cek tombol unduh CSV.

### 6. Ukur performa minimal 1 jam
Script kecil di latar belakang, tiap 10 menit mencatat ke scratchpad:
- FPS dari baris `Frame N | FPS:` di log engine.
- CPU% dan RAM proses engine (`ps -o %cpu,rss -p <pid>`).
- `pmset -g therm`.

Batas aman: FPS ≥ 8 dan tidak ada warning suhu.

### 7. Setel angka (hanya jika ada bukti)
Ubah satu angka setiap kali, ulangi skenario terkait, catat sebelum/sesudah.

| Gejala | Ubah di `configs/detection.yaml` |
|---|---|
| Meja tidak muncul / sering hilang | `models.restaurant_conf` 0.35 → 0.25; `table_min_presence` 0.5 → 0.3 |
| Kotak meja palsu | `restaurant_conf` naik ke 0.45 |
| Orang duduk tapi tidak tercatat | `table_margin` 0.25 → 0.4; `sitting_min_seconds` 30 → 20 |
| Satu rombongan pecah jadi dua | `table_merge_gap_seconds` naik |
| Piring tidak terdeteksi | `restaurant_conf` turun; catat untuk training ulang dengan foto kamera sendiri |
| Kunjungan ganda (ID berganti) | `relink_max_distance` 0.2 → 0.3 |
| FPS < 8 atau warning suhu | `restaurant_every_n` 3 → 5, lalu `frame_stride` 2 → 3 dengan `lost_track_buffer_frames` 50 → 33 |

Setelah setiap perubahan `pytest` harus tetap lulus. Mengganti model atau `input_size` butuh izin user.

### 8. Bersihkan, catat, commit
- Matikan engine, dashboard, script performa, dan MariaDB sementara; hapus folder sementara. Cek `pgrep` dan port 3307/8000/8080 kosong.
- Pastikan `rcis` asli tidak berubah (jumlah baris `visits` sama seperti sebelum uji) dan `data/backups/`, `data/alerts/`, `data/exports/` tidak bertambah.
- `pytest` dan `php artisan test` lulus; laporkan angka asli.
- Tulis entri hari ini di `DOKUMENTATION.md` (Dikerjakan / Hasil / Kendala, plus tabel akurasi dan performa). Perbarui bagian Progres, Rencana, dan Kekurangan di `README.md`, serta bagian Status di `CLAUDE.md`. Jangan membuat file `.md` baru.
- Tulis ulang `FABLE.md` dengan tugas berikutnya.
- Commit lokal. Push hanya jika user menjawab "ya" di Tahap 0.

## Di luar cakupan
Training di Mac, HTTPS, multi-kamera, alert kapasitas, integrasi kasir, dan menebak usia/hubungan pengunjung.

## Laporan akhir ke user
Singkat: per tugas selesai/dilewati/gagal dengan bukti, tabel akurasi dan performa (angka asli), angka yang diubah, apa yang belum diverifikasi, dan langkah user berikutnya.
