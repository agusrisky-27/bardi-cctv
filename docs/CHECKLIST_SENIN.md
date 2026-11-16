# Checklist Uji Coba Alur Restoran di Kantor

Tujuan: memasang kamera BARDI di ruang kantor, menggambar pintu, lalu membuktikan bahwa meja, rombongan, waktu tunggu makanan, dan hitungan orang cocok dengan hitungan manual.

**Data uji bersifat sementara:** uji memakai database sementara, jadi data uji tidak masuk database `rcis` asli. Bilang ke Claude "mau mulai uji", lalu Claude menyiapkan database sementara, menjalankan mesin analitik dan dashboard ke database itu, dan menghapusnya setelah selesai.

Syarat: `models/restaurant_detector.pt` hasil training Colab sudah ada di folder `models/`.

## A. Dibawa dari rumah

- [ ] MacBook + charger
- [ ] Kamera BARDI + adaptor listrik + kabel (colokan 5V, bukan port USB laptop)
- [ ] HP (untuk app BARDI, membuka dashboard, dan sebagai **hotspot cadangan**)
- [ ] Jarum SIM atau tusuk gigi (tombol reset kamera)
- [ ] Kain lensa atau tisu kacamata
- [ ] Penyangga kamera: tripod kecil, tumpukan buku, atau lakban (kamera perlu **tinggi**, sekitar 2 m)
- [ ] Stopwatch (bisa dari HP) dan kertas/HP untuk mencatat hasil uji
- [ ] 1 teman untuk uji (total 2 orang)

Sebelum berangkat, di rumah:
- [ ] File `.env` ada dan password kamera sudah diisi
- [ ] Tes cepat: `PYTHONPATH=src .venv/bin/python -m pytest -q` lulus
- [ ] Mac punya internet di kantor, karena grafik dashboard (Chart.js) dimuat dari CDN

## B. Menyambungkan kamera di kantor

1. [ ] Nyalakan **MySQL Database** di XAMPP.
2. [ ] Sambungkan Mac ke Wi-Fi kantor.
3. [ ] Cek band Wi-Fi: tahan **Option (⌥)** lalu klik ikon Wi-Fi. Baris **Channel** harus 1–13 (2.4 GHz). Kamera tidak bisa memakai 5 GHz.
4. [ ] Colok kamera. Tunggu sampai berputar dan lampu menyala.
5. [ ] Jika kamera masih mengenal Wi-Fi lain, **pairing ulang**:
   - tahan tombol reset sekitar 5–10 detik (di bawah lensa, dekat slot microSD) sampai lampu **biru berkedip**
   - app BARDI → **+** → IP Camera → pilih Wi-Fi kantor → scan QR dari jarak 20–30 cm
6. [ ] Lampu biru **diam** = tersambung.
7. [ ] Di app: kamera → ⚙️ → **Onvif** → pastikan switch **menyala**, lalu catat **IP address**-nya.
8. [ ] Jika IP berbeda dari yang di `.env`, ganti **hanya bagian IP**. Stream yang dipakai adalah stream utama `101`:
   ```
   RCIS_RTSP_URL=rtsp://admin:PASSWORD@IP_KAMERA:8554/Streaming/Channels/101
   ```
9. [ ] Tes: `nc -zv IP_KAMERA 8554` harus menjawab `succeeded`.

Kalau `Connection refused` padahal kamera online di app, Wi-Fi kantor mungkin memblokir antar-perangkat (client isolation). Pakai **hotspot HP**:
- iPhone: Pengaturan → Hotspot Pribadi → nyalakan **Maksimalkan Kompatibilitas**
- Android: Hotspot → Band AP → **2.4 GHz**
- Pairing ulang kamera ke hotspot itu, sambungkan Mac ke hotspot yang sama, lalu ulangi langkah 7–9.

## C. Memasang kamera (lakukan sekali, jangan digeser lagi)

- [ ] Lap lensa.
- [ ] Letakkan **tinggi** (sekitar 2 m), serong dari atas, supaya seluruh meja, kursi, dan pintu terlihat jelas.
- [ ] Hindari jendela atau lampu terang di belakang area yang dipantau (siluet gelap membuat deteksi turun).
- [ ] Di app BARDI matikan **auto-tracking / patroli** kalau ada.
- [ ] Jika gambar terbalik, isi `RCIS_CAMERA_ROTATE=180` di `.env`.
- [ ] Tandai posisi kamera (foto atau lakban). Kalau bergeser, pintu harus digambar ulang. Meja tidak perlu.

## D. Menggambar pintu (meja tidak digambar)

Mesin analitik harus berhenti dulu.

```bash
cd ~/Documents/cctv
source .venv/bin/activate
python scripts/draw_zones.py --source rtsp
```

- [ ] Tekan **l**, klik 2 titik melintang di ambang pintu, lalu ketik nama pintunya di Terminal (misalnya `pintu_depan`). Ulangi untuk pintu lain.
- [ ] Tekan **s** untuk menyimpan ke `configs/zones.yaml`. Salah klik: **u**; keluar tanpa menyimpan: **q**.
- [ ] Meja **tidak digambar**: dikenali otomatis oleh model, sekitar 15 detik setelah program jalan (5 putaran deteksi).

## E. Menjalankan

Disarankan otomatis (menyala sendiri saat Mac login, nyala ulang jika crash):

```bash
bash scripts/autostart.sh install
bash scripts/autostart.sh status
```

- [ ] Kedua layanan (`com.rcis.engine`, `com.rcis.dashboard`) berjalan.
- [ ] Di log engine (`~/Library/Logs/rcis-engine.log`) ada baris `doors: ['pintu_depan', ...]` dan `Restaurant detector loaded` (bukan `weights not found`).
- [ ] Di video live, meja diberi kotak berlabel `meja_1 ruangan`.
- [ ] Klik **Izinkan** saat macOS bertanya untuk `php` dan `python`.
- [ ] Buka `http://127.0.0.1:8080` di Mac, login, video live tampil.
- [ ] Buka `http://<IP-Mac>:8080` di HP (IP Mac: `ipconfig getifaddr en0`), login, video live tampil.

Untuk mencoba manual tanpa auto-start: `bash scripts/run_engine.sh` dan `bash scripts/run_dashboard.sh` di dua Terminal. Jangan menjalankan manual saat auto-start terpasang. Untuk **uji dengan data sementara**, minta Claude yang menjalankan (lihat atas).

Catatan membaca hasil:
- Kotak "Saat ini" langsung bergerak. Angka ringkasan dan grafik baru bertambah sekitar 5 detik setelah orang **keluar dari pandangan kamera** (kunjungan dicatat saat selesai).
- Orang yang keluar lalu masuk lagi dihitung sebagai kunjungan baru.

## F. Uji akurasi alur restoran dengan 2 orang (bukti untuk laporan)

Catat jam mulai dan selesai tiap skenario, isi kolom "manual" saat kejadian berlangsung, lalu bandingkan dengan program.

| # | Skenario | Manual | Program | Catatan |
|---|---|---|---|---|
| 1 | Meja terdeteksi setelah program jalan | jumlah meja di ruangan | | Kotak `meja_<n>` di video live |
| 2 | 2 orang masuk lewat pintu, duduk di satu meja 2 menit, lalu pergi | 2 masuk, 2 keluar, 1 rombongan "berdua" | | Grafik pintu, "Jenis rombongan" |
| 3 | 1 orang duduk sendiri di meja lain 2 menit | 1 rombongan "sendiri" | | Rombongan tercatat ±2 menit setelah meja ditinggal |
| 4 | Duduk, lalu setelah 1 menit piring berisi makanan diletakkan di meja | ±60 dtk tunggu | | "Tunggu makanan" di dashboard |
| 5 | Meja digeser ke tempat lain (kosong), tunggu 5 menit | meja tetap terdeteksi | | Nama meja bisa berganti (`meja_2`), itu normal |
| 6 | 1 orang keluar-masuk 3 kali | 3 kunjungan | | Bisa terhitung lebih jika ID berganti |
| 7 | Gender kedua orang, maks. orang bersamaan | | | Berapa `unknown`; kotak "Maks. orang bersamaan" |

Melihat data mentah: Claude membaca tabel `visits`, `line_crossings`, `table_sessions` di database sementara.

Hitung selisihnya: `akurasi = 1 - |program - manual| / manual`. Catat juga kasus yang meleset (terhalang, cahaya buruk, orang di tepi gambar), karena itu bahan pembahasan di laporan.

Setelah uji, biarkan program jalan **minimal 1 jam**:
- [ ] FPS di log engine tetap ≥ 8
- [ ] `pmset -g therm` tidak menunjukkan peringatan suhu
- [ ] Ada file backup baru di `data/backups/`

## G. Masalah yang sering muncul

| Gejala | Kemungkinan penyebab | Tindakan |
|---|---|---|
| `Connection refused` ke kamera | Kamera offline, IP berubah, ONVIF mati, atau client isolation | Cek status di app, cek IP dan switch di menu Onvif, coba hotspot HP |
| Login kamera ditolak (401/406) | Password ONVIF berubah | Isi password baru di `.env` |
| Lampu biru berkedip terus | Belum tersambung ke Wi-Fi | Reset 5–10 detik, pairing ulang, pastikan Wi-Fi 2.4 GHz |
| `MySQL tidak bisa dihubungi` | MySQL XAMPP mati | Nyalakan MySQL Database di XAMPP |
| Orang tidak terdeteksi | Gelap, backlight, atau lensa kotor | Ubah posisi, lap lensa, hindari jendela |
| Meja tidak pernah muncul | Model restoran belum ada, atau meja tidak mirip foto restoran di dataset | Cek log `Restaurant detector loaded`; ubah sudut kamera; jika tetap gagal, catat untuk training ulang |
| Orang duduk tapi rombongan tidak tercatat | Kaki di luar kotak meja yang diperlebar, atau duduk < 30 detik | Naikkan `table_margin` (mis. 0.4) di `configs/detection.yaml` |
| Rombongan baru muncul lama | Sesi meja ditutup 2 menit setelah meja kosong | Normal; untuk uji boleh turunkan `table_merge_gap_seconds` |
| Pelayan dihitung sebagai tamu | Model `waiter` dilatih dengan seragam restoran | Normal saat uji di kantor; catat sebagai keterbatasan |
| Zona meleset setelah beberapa waktu | Kamera bergeser atau berputar | Matikan auto-tracking, gambar ulang zona |
| Gender sering "Tidak diketahui" | Orang terlihat terlalu kecil di gambar (kurang dari 25% tinggi gambar) | Dekatkan kamera; atau turunkan `gender_min_height_ratio` |
| Dashboard tidak terbuka dari HP | Firewall macOS atau beda Wi-Fi | Izinkan `php`/`python` di Firewall, pastikan HP di Wi-Fi yang sama |
| Autostart: `Operation not permitted` di log | macOS melindungi folder Documents | System Settings → Privacy & Security → Full Disk Access → tambahkan `/bin/bash` |
| Grafik kosong, video ada | Mac tidak punya internet (grafik dari CDN) | Sambungkan internet |

## H. Selesai

- [ ] Screenshot dashboard (video + grafik) dan tabel uji untuk laporan
- [ ] Isi hasil uji di `DOKUMENTATION.md`
- [ ] Pastikan database sementara sudah dihapus (data uji tidak ikut ke `rcis`)
- [ ] Beri tahu orang di ruangan bahwa ada kamera dan analitik anonim (contoh teks papan ada di README)
