# Fitur RCIS

Satu-satunya daftar fitur RCIS: cara restoran memilih fitur per CCTV, lalu semua fitur per lokasi dengan statusnya. Diperbarui 27 November 2026 (fitur di bawah 80% jadi "Dikembangkan"). Menggantikan `PILIH_FITUR_CCTV.md` (digabung ke sini).

Kode fitur (R6, D3, P2, ...) dipakai di dashboard (`dashboard/config/rcis.php`), di `PEMBAGIAN_TUGAS.md`, dan di `DATA.md`.

Status:

1. **Jalan**: sudah dibuat dan lulus test. Catatan menyebut kalau belum diuji di kamera asli.
2. **Sebagian**: sebagian sudah jalan, sisanya disebut di catatan.
3. **Dikembangkan** (sejak 27 Nov): kodenya ada, tapi belum diperkirakan 80–100% benar di rekaman asli. Di form CCTV tampil dengan tanda "Sedang dikembangkan" dan tidak bisa dicentang. Tidak tampil di Beranda/Laporan dan tidak mengirim Telegram. Centang lama tetap tersimpan. Diatur dengan `'ready' => false` di `dashboard/config/rcis.php`. Kembali tampil setelah lolos uji ground truth (lihat `DATA.md` bagian 1, Prioritas 27 November).

Bagian 2 = fitur yang sudah ada. Bagian 3 = rekomendasi fitur berikutnya (belum dibuat), urut dari yang paling layak dikerjakan dulu.

"Tampil di" = tempat pemilik melihat fitur itu setelah dicentang: Beranda (tab CCTV), Laporan, atau Telegram. Tanpa "Tampil di" berarti tidak bisa dicentang (selalu ikut).

---

## 1. Cara memilih fitur per CCTV

Disepakati dengan user 20 November 2026.

1. Tim memasang kamera dan memasukkan alamatnya (`RCIS_RTSP_URL`, `RCIS_RTSP_URL_2`, ... di `.env`). Pemilik tidak mengetik alamat kamera karena berisi password.
2. Beranda punya tab CCTV 1, CCTV 2, dan seterusnya. Jumlah awal dari `RCIS_CAMERAS` di `dashboard/.env` (bawaan 2); CCTV lain bisa ditambah dari web.
3. Tab yang belum diatur menampilkan form: pilih lokasi (Ruang makan / Dapur / Parkiran), lalu centang fitur. Hanya fitur lokasi itu yang muncul.
4. Setelah disimpan, tab hanya menampilkan yang dicentang, dan namanya jadi "CCTV 1 · Ruang makan". Tombol "Ubah pengaturan" untuk mengubahnya lagi.
5. Hanya admin yang boleh mengatur. Petugas melihat "CCTV ini belum diatur, minta admin".
6. Video kamera selalu tampil di tiap tab.

Cara kerja teknis:

1. Tabel `cameras`: `id` (nomor CCTV), `name`, `enabled`, `location`, `features` (JSON daftar kode), `cleaning` (jadwal R15).
2. Mesin dijalankan per CCTV: `python -m rcis.cli --camera N`. Mesin menulis `live_status` baris N dan menyiarkan video di port `8000 + N − 1`.
3. Mesin membaca centangan saat mulai, supaya lebih ringan:
   1. detektor meja/piring/pelayan hanya dimuat kalau ada fitur meja (R4, R6, R7, R11, R14, R15, R18, R19);
   2. model jenis kelamin dan usia hanya kalau R28 dicentang;
   3. CCTV dapur/parkiran hanya menulis angka live, peringatan, piring dapur, dan kendaraan; bukan kunjungan atau sesi meja;
   4. CCTV yang belum diatur: semua aktif.
4. Demo 4 CCTV: `bash scripts/uji.sh demo` (1 ruang makan Baba Bistro, 2 ruang makan Social Monkey, 3 dapur, 4 parkiran; sejak 3 Des). D3, D4, P2, P3 tampil sebagai "uji coba".

Belum: paket harga (batas jumlah fitur), dibahas di rapat.

---

## 2. Fitur yang sudah ada

### 2.1 Semua kamera (selalu ikut)

1. **U1**: Login, akun admin dan petugas
   1. Status: Jalan
2. **U2**: Video kamera langsung per tab
   1. Status: Jalan
   2. Tampil di: Beranda
3. **U3**: Tanda kamera mati + peringatan Telegram
   1. Status: Jalan
   2. Tampil di: Beranda, Telegram
   3. Catatan: Hanya di jam buka
4. **U4**: Bot Telegram: `/status /tugas /rekap /meja /diam /bersih /bantuan`
   1. Status: Jalan
   2. Tampil di: Telegram
5. **U5**: Rekap harian Telegram (17:30)
   1. Status: Jalan
   2. Tampil di: Telegram
   3. Catatan: `RCIS_REPORT_AT`
6. **U6**: Unduh rekap Excel
   1. Status: Jalan
   2. Tampil di: Laporan
7. **U7**: Orang masuk area terlarang
   1. Status: Jalan
   2. Tampil di: Telegram
   3. Catatan: Perlu zona `restricted`
8. **U8**: Gerakan di luar jam buka
   1. Status: Jalan
   2. Tampil di: Telegram
   3. Catatan: `open_hour`–`close_hour`
9. **U9**: Perbandingan dengan periode sebelumnya
   1. Status: Disembunyikan (3 Des, keputusan user: tanda naik/turun dari minggu lalu tidak perlu; hitungan tetap ada di `StatsService::previous`)
   2. Tampil di: -
   3. Catatan: 25 Nov. Hari ini/kemarin vs hari yang sama minggu lalu, 7/30 hari vs 7/30 hari sebelumnya, dipotong di jam yang sama

### 2.2 Ruang makan

1. **R2**: Orang di dalam sekarang
   1. Status: Jalan
   2. Tampil di: Beranda
2. **R1**: Pengunjung hari ini: semua orang yang masuk sejak 00:00, termasuk yang tidak duduk (2 Des)
   1. Status: Jalan, **perkiraan**
   2. Tampil di: Beranda saja (bukan Laporan/PDF/Excel)
   3. Catatan: Tanpa garis pintu = tamu yang duduk di meja (jumlah `party_size`, sejak 12 Des; jejak `visits` dobel ±2× karena ganti ID); garis pintu (`draw_zones.py`) = hitungan pintu, langsung, harus di pintu masuk asli. Reset otomatis 00:00
3. **R3**: Masuk dan keluar per pintu
   1. Status: Sebagian
   2. Tampil di: Laporan
   3. Catatan: Garis pintu belum digambar (`scripts/draw_zones.py`)
4. **R4**: Denah meja: kosong atau terisi
   1. Status: Jalan
   2. Tampil di: Beranda
   3. Catatan: Meja dikenali model, tidak digambar. Tombol admin "Kenali ulang meja" (27 Nov) setelah meja dipindah/disatukan. Status menunggu makanan dan sedang makan kembali setelah R6 siap. Meja yang sudah dapat makanan menampilkan "makanan datang setelah N mnt" (26 Nov)
5. **R5**: Papan tugas: meja menunggu makanan, merah setelah 20 menit
   1. Status: Dikembangkan
   2. Tampil di: Beranda
   3. Catatan: 27 Nov: Ikut R6.
6. **R6**: Waktu tunggu makanan
   1. Status: Dikembangkan
   2. Tampil di: Beranda, Laporan
   3. Catatan: 27 Nov: Piring yang dibawa pelayan hampir tidak terdeteksi; butuh data (`DATA.md`). Laporan: panel Makanan (meja dapat makanan, belum terlihat, rata-rata, tercepat, terlama; 26 Nov)
7. **R7**: Lama duduk dan perputaran meja
   1. Status: Jalan
   2. Tampil di: Laporan
8. **R8**: Meja paling sering dipakai
   1. Status: Jalan
   2. Tampil di: Laporan
9. **R9**: Riwayat per meja, untuk komplain
   1. Status: Jalan
   2. Tampil di: Laporan
10. **R10**: Pisahkan pelayan dan tamu
   1. Status: Sebagian
   2. Catatan: Dipakai fitur lain. Label PELAYAN/tamu di video tetap tampil; angka pelayan di Beranda disembunyikan (ikut R19). Tamu bergaun atau berbaju putih di dekat bar masih dikira pelayan (A5 12 Jul); perlu contoh negatif di training berikutnya
11. **R11**: Jumlah orang per meja (nama sejak 6 Des; dulu "ukuran rombongan"): 1 orang, 2 orang, 3 orang atau lebih (istilah sejak 14 Des; 28 Nov: dulu 3–4 dan 5+ dipisah)
   1. Status: Jalan
   2. Tampil di: Beranda, Laporan
   3. Catatan: 28 Nov: juga **pelanggan duduk** (= orang yang duduk di meja, dasar perbandingan dengan catatan pesanan restoran) dan rombongan per jam; jumlah orang disimpan sejak duduk
12. **R14**: Lama meja dibersihkan setelah tamu pergi
   1. Status: Dikembangkan
   2. Tampil di: Laporan
   3. Catatan: 27 Nov: Bergantung pada piring sisa; belum diuji di kamera. Dilihat dari piring sisa, gelas belum. Belum diuji di kamera
13. **R15**: Laporan bersih meja sesuai jadwal, dengan foto bukti
   1. Status: Dikembangkan
   2. Tampil di: Telegram
   3. Catatan: 27 Nov: Belum ada video bersih meja sungguhan. `/bersih`, pose bawaan tanpa training
14. **R18**: Peringatan ruang makan penuh, per CCTV (nama CCTV, mis. "Floor A penuh: 8 dari 8 meja")
   1. Status: Jalan (1 Des)
   2. Tampil di: Telegram, menu Peringatan
   3. Catatan: Semua meja yang terbaca terisi ≥ 2 menit, sekali per masa penuh. Catatan: meja yang tidak terbaca model tidak ikut dihitung (A5 12 Jul: 8 dari ±10 meja)
15. **R19**: Ruang makan tanpa pelayan ≥ 5 menit, per CCTV
   1. Status: Jalan (1 Des)
   2. Tampil di: Telegram, menu Peringatan
   3. Catatan: `RCIS_NO_STAFF_MINUTES` (5), hanya saat ada tamu duduk, staf di zona `staff` (bar) tidak dihitung. Akurasi ikut pengenalan pelayan (issue #3)
16. **R28**: Jenis kelamin dan kelompok usia pengunjung
   1. Status: Uji coba (12 Des, issue #2: uji label buta 28 Nov jenis kelamin hanya terbaca 36% orang, anak 0 dari 7; di bawah aturan 80%)
   2. Tampil di: Laporan
   3. Catatan: 27 Nov: Akurasi di kamera belum diukur (validasi 75–81%). Usia hanya anak / dewasa sejak 26 Nov (keputusan user: lansia terlalu sulit; peluang lansia dari model ditambahkan ke dewasa). 6 Des: Sekarang dihitung **per sesi meja** (bukan per kunjungan) memakai kolom `table_sessions.composition` (JSON hitungan saat meja paling penuh; staf tidak dihitung; tamu bolak-balik tidak dobel).
17. **R29**: Komposisi tamu per jam dan per hari (usia, jenis kelamin)
   1. Status: Dikembangkan
   2. Tampil di: Laporan
   3. Catatan: 27 Nov: Ikut R28. 25 Nov. Ikut centangan R28

R12 (heatmap area ramai) dihapus 23 Nov karena tidak dipakai dashboard.

### 2.3 Dapur

Kamera di atas meja saji. Area masak tidak dianalisis karena tertutup badan pegawai. Semua baru diuji dengan video, belum dengan kamera dapur asli.

1. **D1**: Jumlah pegawai di dapur sekarang
   1. Status: Jalan
   2. Tampil di: Beranda
2. **D2**: Dapur kosong di jam buka
   1. Status: Jalan
   2. Tampil di: Beranda, Telegram
   3. Catatan: `kitchen_empty_minutes` 5
3. **D11**: Jam dapur paling sibuk
   1. Status: Jalan (3 Des)
   2. Tampil di: Laporan
   3. Catatan: Jam dengan rata-rata pegawai tertinggi (dari `kitchen_staff`, per jam dalam rentang yang dipilih). Demo: `data/videos/dapur_demo` (jam simulasi dari `scripts/buat_klip_demo.py`): rata-rata orang per klip (YOLO11s, 10 frame) 07 1,8 / 09 1,7 / 11 3,7 / **12 5,4** / 13 3,7 / 15 1,6 / 18 3,7 / 21 1,7
4. **D12**: Orang di dapur di luar jam buka
   1. Status: Jalan (6 Des)
   2. Tampil di: Telegram (foto buram), menu Peringatan
   3. Catatan: Peringatan "di luar jam buka" yang sama dengan ruang makan; di CCTV dapur hanya dikirim bila D12 dicentang (`camera.after_hours_people`)
5. **D13**: Beban dapur per jam
   1. Status: Jalan (6 Des)
   2. Tampil di: Laporan
   3. Catatan: Pelanggan duduk (semua CCTV ruang makan) ÷ rata-rata pegawai dapur (D1) di jam yang sama. Hanya bermakna bila CCTV ruang makan dan dapur di restoran yang sama (demo: dapur = video YouTube)

Piring di meja saji (D3, D4, D5) dihapus 6 Des 2026 (keputusan Risky, tanpa video meja saji untuk bukti). Arsip + cara menghidupkan lagi: `~/Documents/RANCANGAN_RCIS/FITUR_DIHAPUS.md`.

### 2.4 Parkiran

CCTV "Parkiran" mendeteksi kendaraan, bukan orang. Bawaan: YOLO bawaan (mobil, motor, bus, truk), lebih bagus untuk kamera rendah/dekat. Untuk kamera tinggi yang melihat ke bawah, kembalikan `models/backup/vehicle_detector_2026-11-20_tidak_dipakai.pt` ke `models/vehicle_detector.pt` (dipindah ke backup 12 Des karena tidak dipakai), lalu isi `parking_model_path: models/vehicle_detector.pt` di `configs/detection.yaml`. Semua baru diuji dengan video, belum dengan kamera parkir asli.

1. **P1**: Mobil dan motor masuk/keluar per jam
   1. Status: Jalan
   2. Tampil di: Laporan
   3. Catatan: Garis gerbang = `doors` di `configs/zones_cctv3.yaml`
2. **P2**: Slot parkir terisi atau kosong
   1. Status: Uji coba (3 Des), dipertahankan dan diperbaiki (6 Des, Risky)
   2. Tampil di: Beranda
   3. Catatan: Slot = zona `slot`, digambar sekali. **2 Des (user): dengan sudut kamera seperti video demo (miring, mobil saling menutupi) slot sangat sulit; pertimbangkan lagi saat ada kamera parkiran asli (sebaiknya tinggi, menghadap slot dari atas/depan)**
3. **P3**: Peringatan parkir penuh
   1. Status: Uji coba (3 Des), dipertahankan (6 Des, Risky: pemilik perlu tahu parkiran penuh). Tanpa garis slot pun bisa: isi `parking_capacity` (jumlah kendaraan saat penuh)
   2. Tampil di: Beranda, Telegram
   3. Catatan: Tanpa slot: `parking_capacity`. Foto diburamkan seluruhnya. Ikut catatan sudut kamera P2 (2 Des)
4. **P8**: Kendaraan di parkiran sekarang
   1. Status: Jalan
   2. Tampil di: Beranda
   3. Catatan: Hanya motor, mobil, bus/truk. Sepeda tidak dihitung (6 Des): YOLO bawaan ikut mendeteksi sepeda supaya kotak "motor" yang sebenarnya sepeda (skor sepeda lebih tinggi, IoU ≥ 0,5) dibuang, lalu semua sepeda dibuang (`camera.drop_bicycles`). Belum diukur di kamera parkir asli
5. **P9**: Jam parkir paling ramai
   1. Status: Jalan (3 Des)
   2. Tampil di: Laporan
   3. Catatan: Jam dengan kendaraan masuk (P1) terbanyak
6. **P7**: Kendaraan di parkiran di luar jam buka
   1. Status: Jalan (3 Des)
   2. Tampil di: Beranda (banner), Telegram (foto buram), Laporan (berapa kali)
   3. Catatan: Jam buka = `open_hour`/`close_hour` 07–22 di `configs/detection.yaml` (pola umum restoran/kafe Bali, dicek 3 Des). Pesan dikirim setiap ada kendaraan baru yang diam ≥ `slot_confirm_seconds` (3 dtk) saat tutup; mobil yang sama tidak dikirim ulang. Belum mendeteksi orang di parkiran
7. **P10**: Corong depan restoran (ide mentor 12 Des)
   1. Status: Uji coba (12 Des), belum diuji dengan video jalan asli
   2. Tampil di: Laporan
   3. Catatan: Kamera parkiran harus melihat jalan di depan restoran. Gambar garis pintu bernama `jalan` (atau `jalan_depan`) melintang jalan dengan `scripts/draw_zones.py`; garis lain tetap gerbang parkir. Tiap motor, mobil, atau pejalan kaki yang melintasi garis jalan = satu "lewat". "Menoleh" = model pose `yolo11n-pose` (tanpa training) melihat hidung di antara dua mata menghadap kamera minimal 2 kali; pengemudi mobil tidak terlihat, jadi persen menoleh hanya dari pengendara motor dan pejalan kaki. "Melambat" = kecepatan turun di bawah 40% kecepatan tercepatnya selama ≥ 1 detik. "Masuk" = kendaraan masuk gerbang (P1). Wajah tidak dikenali atau disimpan. Dengan P10, CCTV parkiran jalan di 12 FPS (bukan 5) supaya motor yang lewat tidak putus pelacakannya. Risiko: helm dan malam hari membuat titik wajah sulit terbaca

Kamera luar ruang kena hujan dan gelap malam, dan motor yang parkir rapat bisa terhitung kurang. Uji dengan video lokasi sebelum dijanjikan ke restoran.

---

## 3. Rekomendasi fitur (belum dibuat)

Tidak dikerjakan (keputusan Risky 6 Des 2026). Daftar ide lama (R16–R31, D5–D10, P4–P6) dipindah ke `~/Documents/RANCANGAN_RCIS/FITUR_DIHAPUS.md`.

---

## 4. Tidak disediakan

1. R24 Skor layanan harian: dihapus 2 Des (keputusan user). Gantinya kartu "Pengunjung datang" (R1) di ringkasan Laporan.
2. R13 Tamu belum disapa pelayan: dihapus 2 Des (keputusan user: arti "disapa" ambigu dari kamera, dan bergantung pada pengenalan pelayan yang belum andal). Dihapus dari dashboard, bot (`/tugas`, peringatan), dan mesin; kolom `table_sessions.greeted_at` dibiarkan (selalu kosong). Riwayat peringatan lama berjenis `not_greeted` tetap terbaca di menu Peringatan.



3. Baca plat nomor. Plat menunjuk ke pemilik kendaraan (data pribadi, UU PDP).
4. Pengenalan wajah dan absensi per karyawan. Privasi; absensi sudah ditangani alat sidik jari atau QR.
5. Nilai kinerja per pelayan. Privasi; sistem tidak mengenali orang.
6. Tebakan hubungan tamu (keluarga, pasangan, teman).
7. Cek alat pelindung dapur (topi, masker). Pegawai sering membelakangi kamera.
8. Hitung masakan per menu dari kamera. Makanan tertutup dan bentuknya mirip; pakai D7.
9. Orang jatuh. Mudah salah, misalnya orang membungkuk atau mengepel.
