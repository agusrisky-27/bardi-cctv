# RCIS — CCTV Analitik Restoran

[![Python](https://img.shields.io/badge/Python-3.12-blue.svg)](https://www.python.org/)
[![Ultralytics](https://img.shields.io/badge/YOLO-v11-yellow.svg)](https://github.com/ultralytics/ultralytics)
[![Laravel](https://img.shields.io/badge/Laravel-13-red.svg)](https://laravel.com/)

Panduan pribadi untuk memahami dan memakai project ini. File lain: `DOKUMENTATION.md` (catatan harian per minggu), `CLAUDE.md` (konteks untuk Claude), `AGY.md` (tugas berikutnya untuk agen agy/Claude).

---

## 1. Tentang Project

RCIS (*Restaurant CCTV Intelligence System*) adalah project magang yang mengubah video CCTV menjadi **angka statistik untuk pemilik restoran**, tanpa mengenali siapa pun.

1. **Ruang makan:** tamu yang duduk, meja kosong/terisi, lama duduk, jumlah orang per meja, waktu pesanan datang, pelayan vs tamu
2. **Dapur:** jumlah pegawai, dapur kosong di jam buka, jam tersibuk, orang di luar jam buka, beban dapur per jam
3. **Parkiran:** kendaraan masuk/keluar per jenis, kendaraan sekarang, jam teramai, kendaraan di luar jam buka, slot dan parkir penuh (uji coba), orang yang lewat di depan restoran (uji coba)

Setiap CCTV dipilih lokasinya (ruang makan, dapur, parkiran) dan fiturnya di dashboard. Semua berjalan di **satu MacBook**, tanpa cloud. Video tidak direkam dan tidak dikirim ke mana pun; yang disimpan hanya angka.

Dikerjakan tim magang 4 orang di PT GuestPro Teknologi Indonesia: Risky (ruang makan + fondasi), Ryan (dapur), Atha (parkiran), Fajar (data rekaman). Rincian: `rancangan_ide/PEMBAGIAN_TUGAS.md`.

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

1. **Mesin analitik** (Python): Membaca kamera, mendeteksi, menghitung, menulis ke MySQL, mengirim video live
   1. Alamat: port 8000
2. **Dashboard** (Laravel): Login, angka dan grafik, unduh CSV, kelola akun
   1. Alamat: port 8080

Keduanya bertemu di MySQL: Python menulis, Laravel membaca.

### Cara sistem menilai

1. **Kunjungan**: Satu orang dari pertama terlihat sampai hilang > 20 detik. Keluar lalu masuk lagi = kunjungan baru, karena sistem tidak mengenali wajah. Nomor yang hilang sebentar lalu muncul lagi di dekatnya tetap dianggap orang yang sama
2. **Masuk / keluar, pintu**: Orang melintasi garis pintu yang Anda gambar sekali (misalnya `pintu_depan`). Tanpa garis pintu: sisi gambar tempat orang pertama terlihat
3. **Meja**: Dikenali otomatis oleh model, **tidak perlu digambar**, jadi meja boleh dipindah. Muncul sekitar 15 detik setelah program jalan, lalu dicek ulang tiap 5 menit. Meja yang sedang ditempati tidak hilang walau tertutup orang
4. **Bagian ruangan**: Gambar dibagi otomatis: `area_grid: [1, 1]` = satu ruangan, `[3, 3]` = depan/tengah/belakang × kiri/tengah/kanan ("depan" = paling dekat kamera)
5. **Duduk (pelanggan)**: Kotak orang menempel di meja ≥ 20 detik dan bukan pelayan. Pelanggan = orang yang duduk di meja
6. **Jumlah orang per meja**: Satu "meja terlayani" = meja terisi sampai kosong lagi ≥ 60 detik. Jumlah orangnya = orang terbanyak yang duduk bersamaan, dikelompokkan 1 orang / 2 orang / 3 orang atau lebih; dua kotak pada satu badan dihitung satu. Tidak menebak hubungan
7. **Tunggu makanan**: Dari mulai duduk sampai piring makanan terlihat di meja ≥ 3 detik. Piring yang sudah ada sebelum duduk tidak dihitung
8. **Pelayan**: Gabungan zona bar, kotak `waiter` dari model restoran, dan model pembeda pelayan/tamu per restoran. Tamu yang sudah duduk lama tetap tamu. Tidak dihitung sebagai tamu
9. **Gender dan usia**: Tebakan per meja dari beberapa gambar tubuh; `unknown` jika ragu. Masih **uji coba** (akurasi < 80%)
10. **Alert**: Orang di luar jam buka 07–22 atau di zona terlarang, makanan > 20 menit, ruang makan penuh, tanpa pelayan ≥ 5 menit. Foto disimpan setelah kepala diburamkan, lalu dikirim ke Telegram

Semua angka batas bisa diubah di `configs/detection.yaml`.

### Prinsip privasi

1. Tidak ada pengenalan wajah dan tidak ada identitas. Nomor orang hanya sementara.
2. Tidak ada foto/video pengunjung yang disimpan, kecuali foto alert yang kepalanya diburamkan. Video live bisa diburamkan juga (`security.live_blur`); sekarang dimatikan selama uji dan demo.
3. Database hanya berisi angka anonim. Data lama dihapus otomatis: event dan foto alert setelah 30 hari, kunjungan setelah 1 tahun.
4. Pasang papan di lokasi: *"Area ini diawasi CCTV dan analitik anonim. Kamera digunakan untuk keamanan dan statistik pengunjung. Tidak ada pengenalan wajah. Tidak ada data identitas yang disimpan."*

---

## 2. Progres Saat Ini (per 14 Desember 2026)

1. **Demo 4 CCTV** dari rekaman asli: Baba Bistro (ruang makan), Social Monkey (ruang makan), dapur, parkiran. Perintah: `bash scripts/uji.sh demo`
2. **Model terpasang** (CoreML di Mac): pendeteksi orang khusus CCTV, model restoran v7 (meja, piring, pelayan; mAP50 0,903), model pembeda pelayan/tamu per restoran, gender, usia
3. **Ruang makan**: meja otomatis, tamu duduk, jumlah orang per meja, waktu makanan, pelayan vs tamu. Pelayan CCTV 1 tepat 91,9%; jumlah tamu duduk di rekaman uji sama dengan hitungan manual. Piring baru ±71% ditemukan
4. **Dapur**: hitung pegawai 95% benar (40 cuplikan); dapur kosong, jam tersibuk, orang di luar jam buka, beban dapur per jam
5. **Parkiran**: kendaraan masuk/keluar, kendaraan sekarang, jam teramai, di luar jam buka. Slot, parkir penuh, dan corong depan restoran (P10) masih uji coba
6. **Dashboard Laravel**: Beranda per CCTV, Laporan (Excel/PDF), Peringatan, Akun; bisa dibuka dari HP di Wi-Fi yang sama. Bot Telegram dengan perintah per CCTV dan rekap harian 22.30
7. **Fitur hanya ditampilkan bila terbukti ≥ 80% benar**; sisanya berlabel "uji coba" (status lengkap: `rancangan_ide/FITUR.md`)
8. **Test otomatis**: 220 Python + 76 Laravel lulus
9. **Lisensi**: AGPL-3.0 (file `LICENSE`)

---

## 3. Rencana

Target sampai 31 Desember: `rancangan_ide/STATUS.md`.

1. Uji model dan logika di rekaman restoran baru (1 jam uji dipisah, tidak dipakai training), sebelum dan sesudah training.
2. Siap pasang: auto-start setelah Mac/mini PC menyala, skrip pasang satu perintah, uji 24 jam tanpa henti.
3. Uji lapangan 3–5 hari di restoran asli: gambar garis pintu, cek meja, bandingkan tamu duduk dengan catatan kasir.
4. Panduan pasang untuk teknisi dan panduan singkat untuk pemilik restoran.

---

## 4. Kelebihan dan Kekurangan

### Kelebihan
1. **Privasi terjaga:** tanpa pengenalan wajah, video tidak keluar dari Mac, foto alert diburamkan, tanpa tebakan hubungan antar-tamu.
2. **Meja boleh dipindah:** dikenali otomatis oleh model; bisa dirapikan dari editor meja di dashboard.
3. **Lokal:** tanpa server, cloud, atau langganan.
4. **Ringan:** semua model berjalan di Neural Engine Mac (CoreML).
5. **Tahan gangguan:** kamera putus tersambung ulang, data ditahan di memori saat MySQL putus, backup tiap jam, data lama dihapus otomatis.
6. **Banyak CCTV dan pengguna:** lokasi dan fitur dipilih per CCTV; akun admin dan petugas, bisa dibuka dari HP.
7. **Angka jujur:** fitur yang belum terbukti tidak ditampilkan atau diberi label "uji coba".

### Kekurangan
1. **Belum diuji di restoran baru:** model restoran dilatih dari dua restoran; restoran lain mungkin butuh label dan training ulang (±1 minggu).
2. **Piring yang dibawa pelayan hampir tidak terdeteksi**; piring di meja ±71%.
3. **Pelayan berbaju gelap** (seperti di Social Monkey) masih sulit dibedakan dari tamu.
4. **Nomor orang bisa berganti** saat tertutup orang lain; satu kelompok yang duduk di dua meja terhitung dua meja terlayani.
5. **Gender dan usia masih uji coba**: hanya 36% tamu yang bisa ditebak, anak belum dikenali.
6. **Mac harus menyala terus**; auto-start dan jalur mini PC non-Mac belum ada.
7. **Dashboard tanpa HTTPS:** hanya untuk jaringan lokal.
8. **Lisensi jika dijual:** RCIS berlisensi AGPL-3.0 (lihat bagian Lisensi). Menjual jasa pasang dan perawatan boleh; menjual kode tertutup perlu lisensi Enterprise Ultralytics atau mengganti YOLO dan tracker. Dataset meja CC BY 4.0 (wajib mencantumkan sumber).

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
1. **Database:** nyalakan **MySQL Database** di XAMPP → phpMyAdmin (`http://localhost/phpmyadmin`) → tab **Import** → `dashboard/database/rcis.sql` → **Go**.
2. **Isi `.env`** (rahasia, jangan dibagikan):
   1. `.env`: `RCIS_RTSP_URL`, `RCIS_MYSQL_*`, `RCIS_WEB_PASSWORD`, `TELEGRAM_TOKEN`, `TELEGRAM_CHAT_ID`.
   2. `dashboard/.env`: `DB_*` (akun MySQL yang sama), `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`, `RCIS_ENGINE_SECRET` (sama persis dengan `RCIS_WEB_PASSWORD`).
3. **Akun admin pertama:** `cd dashboard && php artisan db:seed` (jawab `yes`). PHP yang dipakai adalah PHP Homebrew (8.3+), bukan PHP XAMPP.
4. **Database lama** cukup diperbarui dengan `cd dashboard && php artisan migrate`.
5. **Kamera BARDI:**
   1. Di app BARDI aktifkan **ONVIF**, lalu catat IP dan password-nya. Username `admin`.
   2. URL kamera: `rtsp://admin:PASSWORD@IP_KAMERA:8554/Streaming/Channels/101`. Tes dulu di VLC, lalu isi di `RCIS_RTSP_URL`.
   3. Kamera hanya bisa memakai Wi-Fi **2.4 GHz**. Foto kamera dan tombolnya: `docs/images/`.
6. **Telegram:** buat bot di **@BotFather** dan isi token-nya. Kirim "halo" ke bot, jalankan `python scripts/telegram_test.py` untuk melihat chat id, lalu isi `TELEGRAM_CHAT_ID`.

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

1. Buka `http://127.0.0.1:8080` di Mac, atau `http://<IP-Mac>:8080` di HP (IP Mac: `ipconfig getifaddr en0`). Pertama kali, klik **Izinkan** untuk `php` dan `python` di firewall macOS.
2. Di dashboard: pilih hari ini / kemarin / 7 hari / 30 hari, **Unduh rekap (CSV)**, dan **Kelola akun** (khusus admin).
3. Log auto-start ada di `~/Library/Logs/rcis-engine.log` dan `rcis-dashboard.log`.
4. Mencoba tanpa kamera: `python -m rcis.cli --video data/videos/sample.mp4 --loop --web`, atau `--webcam 0`.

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

1. Buka `training/colab/train_restaurant_detector.ipynb` di [colab.research.google.com](https://colab.research.google.com), lalu pilih Runtime → **T4 GPU**.
2. Simpan `ROBOFLOW_API_KEY` di Colab Secrets (ikon kunci), lalu **Run all**. Kalau terputus, Run all lagi: training lanjut dari checkpoint.
3. Unduh `MyDrive/cctv_resto/models/restaurant_detector.pt` ke folder `models/` di Mac.
4. Model gender dilatih dengan cara yang sama dari `training/colab/train_gender_classifier.ipynb`.

## Lampiran E. Uji coba

Nyalakan MySQL di XAMPP, lalu satu perintah:

```bash
bash scripts/uji.sh                  # kamera
bash scripts/uji.sh video FILE.mp4   # atau video
```

Perintah ini menyalakan dashboard (port 8080), bot Telegram, dan mesin CCTV. Data masuk database **`rcis` asli**, jadi bisa dipantau di dashboard dan phpMyAdmin. Berhenti: `Ctrl+C`.

**Bot Telegram** (token dan chat id dari `.env`):

1. **`/status`**: Orang di dalam, meja terisi, menunggu pesanan, mesin online/offline
2. **`/tugas`**: Meja yang menunggu pesanan, yang paling lama di atas
3. **`/rekap`**: Rekap hari ini
4. **`/meja 2`**: Riwayat meja 2 hari ini (duduk, makanan, pergi)
5. **`/diam 30`**: Matikan peringatan 30 menit

Bot juga mengirim sendiri: makanan belum datang > 20 menit, mesin offline > 5 menit di jam buka, dan rekap harian jam 22:30. Batasnya bisa diubah di `dashboard/.env` (`RCIS_FOOD_LATE_MINUTES`, `RCIS_OFFLINE_MINUTES`, `RCIS_REPORT_AT`).

**Bawa:** Mac + charger, kamera + adaptor 5V, HP (app BARDI, hotspot cadangan), tusuk gigi (tombol reset), kain lensa, penyangga kamera setinggi ±2 m, 1 teman, piring + makanan, stopwatch.

**Pasang kamera:** lap lensa, letakkan tinggi dan serong ke bawah supaya meja, kursi, dan pintu terlihat, hindari jendela terang di belakang, dan matikan auto-tracking/patroli di app BARDI.

**Kamera pindah Wi-Fi:**
1. Tahan reset 5–10 detik sampai lampu biru berkedip.
2. Di app BARDI: **+** → IP Camera → pilih Wi-Fi 2.4 GHz → scan QR. Lampu biru diam = tersambung.
3. Nyalakan **Onvif** lagi, lalu catat IP baru.

**Skenario (isi angka manual, Claude membaca angka program):**

1. **1**: Program jalan, ruangan siap
   1. Yang diharapkan: Semua meja muncul di video live
2. **2**: 2 orang masuk, duduk di satu meja 2 menit, lalu pergi
   1. Yang diharapkan: 2 masuk, 2 keluar, meja terisi ±5 detik setelah duduk, kosong ±1 menit setelah pergi
3. **3**: 1 orang duduk sendiri di meja lain 2 menit
   1. Yang diharapkan: 1 meja terlayani berisi 1 orang
4. **4**: Duduk, setelah ±1 menit piring makanan diletakkan
   1. Yang diharapkan: Tunggu makanan ±60 detik
5. **5**: Meja kosong digeser, tunggu 5 menit
   1. Yang diharapkan: Meja tetap terdeteksi
6. **6**: 1 orang keluar-masuk 3 kali
   1. Yang diharapkan: 3 kunjungan
7. **7**: Gender dan maks. orang bersamaan
   1. Yang diharapkan: Sesuai jumlah orang

`akurasi = 1 - |program - manual| / manual`. Catat juga yang meleset untuk bahan laporan.

## Lampiran F. Masalah yang sering muncul

1. **Kamera `Connection refused`**: Cek status di app, cek IP dan switch Onvif; Wi-Fi mungkin memblokir antar-perangkat, jadi coba hotspot HP (iPhone: Maksimalkan Kompatibilitas)
2. **Login kamera ditolak (401/406)**: Password ONVIF berubah: isi yang baru di `.env`
3. **`MySQL tidak bisa dihubungi`**: Nyalakan MySQL di XAMPP
4. **Orang tidak terdeteksi**: Lap lensa, ubah sudut, hindari backlight
5. **Meja tidak muncul**: Cek log `Restaurant detector loaded`; tanpa `models/restaurant_detector.pt` fitur meja mati
6. **Duduk tapi meja terlayani tidak tercatat**: Naikkan `table_margin` (mis. 0.4)
7. **Meja terlayani muncul lama**: Normal: dicatat 60 detik setelah meja kosong
8. **Gender sering "Tidak diketahui"**: Orang terlalu kecil di gambar; dekatkan kamera
9. **Dashboard tidak terbuka dari HP**: Izinkan `php`/`python` di firewall macOS; HP harus di Wi-Fi yang sama
10. **Autostart `Operation not permitted`**: System Settings → Privacy & Security → Full Disk Access → tambah `/bin/bash`
11. **Grafik kosong, video ada**: Mac butuh internet (grafik dimuat dari CDN)

## Lampiran G. Isi folder

1. **`src/rcis/`**: Mesin analitik Python: kamera (`video/`), deteksi (`detection/`), tracking (`tracking/`), analitik (`analytics.py`), model restoran (`restaurant.py`), gender, alert (`security.py`), database (`storage.py`), video live (`web/`)
2. **`configs/detection.yaml`**: Semua angka batas. `configs/zones.yaml` berisi pintu hasil gambar (tidak masuk git)
3. **`dashboard/`**: Web Laravel. `database/rcis.sql` untuk impor phpMyAdmin
4. **`scripts/`**: Menjalankan program, auto-start, gambar pintu, cek kamera, tes Telegram, cek dataset
5. **`training/`**: Notebook training, `colab/` (Google Colab) dan `kaggle/` (Kaggle)
6. **`models/`**: Model: `yolo11s.mlpackage` (dipakai), `yolo11s.pt` (cadangan), `gender_classifier.pt`, nanti `restaurant_detector.pt`
7. **`data/`**: `backups/` (.sql), `alerts/` (foto terburam). Tidak masuk git
8. **`tests/`**: Test otomatis (`PYTHONPATH=src pytest -q`, `cd dashboard && php artisan test`)

**Sumber data training:** dataset "Restaurant Tables" oleh insper-erh3j di Roboflow Universe (CC BY 4.0), dan PA-100K gender split (4TU / Figshare, CC0).

---

## Lisensi

1. RCIS berlisensi **GNU AGPL-3.0** (file `LICENSE`), sama dengan Ultralytics YOLO dan BYTETracker yang dipakainya.
2. Artinya: siapa pun boleh memakai, mengubah, dan menjalankan RCIS. Kalau RCIS (atau versi ubahannya) diberikan ke orang lain atau dipakai orang lain lewat jaringan (misalnya dashboard), kode sumbernya juga harus diberikan dengan lisensi yang sama.
3. Data dan model hasil training tidak ikut repo ini. Sumber dataset publik: "Restaurant Tables" oleh insper-erh3j di Roboflow Universe (CC BY 4.0, wajib mencantumkan sumber) dan PA-100K (4TU / Figshare, CC0).
