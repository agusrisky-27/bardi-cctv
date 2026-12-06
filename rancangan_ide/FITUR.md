# Fitur RCIS

Satu-satunya daftar fitur RCIS: cara restoran memilih fitur per CCTV, lalu semua fitur per lokasi dengan statusnya. Diperbarui 27 November 2026 (fitur di bawah 80% jadi "Dikembangkan"). Menggantikan `PILIH_FITUR_CCTV.md` (digabung ke sini).

Kode fitur (R6, D3, P2, ...) dipakai di dashboard (`dashboard/config/rcis.php`), di `PEMBAGIAN_TUGAS.md`, dan di `NOTULEN.md`.

Status:

1. **Jalan**: sudah dibuat dan lulus test. Catatan menyebut kalau belum diuji di kamera asli.
2. **Sebagian**: sebagian sudah jalan, sisanya disebut di catatan.
3. **Dikembangkan** (sejak 27 Nov): kodenya ada, tapi belum diperkirakan 80–100% benar di rekaman asli. Di form CCTV tampil dengan tanda "Sedang dikembangkan" dan tidak bisa dicentang. Tidak tampil di Beranda/Laporan dan tidak mengirim Telegram. Centang lama tetap tersimpan. Diatur dengan `'ready' => false` di `dashboard/config/rcis.php`. Kembali tampil setelah lolos uji ground truth (lihat `NOTULEN.md` bagian Prioritas 27 November).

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
   3. Catatan: Tanpa garis pintu = dari jejak orang (`visits`), tercatat setelah orang keluar, ganti ID > 20 dtk bisa dobel; garis pintu (`draw_zones.py`) = hitungan pintu, langsung. Reset otomatis 00:00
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
   3. Catatan: 27 Nov: Piring yang dibawa pelayan hampir tidak terdeteksi; butuh data (`NOTULEN.md`). Laporan: panel Makanan (meja dapat makanan, belum terlihat, rata-rata, tercepat, terlama; 26 Nov)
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
11. **R11**: Jumlah orang per meja (nama sejak 6 Des; dulu "ukuran rombongan"): sendiri, berdua, rombongan 3+ (28 Nov; dulu 3–4 dan 5+ dipisah)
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
   1. Status: Dikembangkan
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
3. **D3**: Piring menunggu di meja saji terlalu lama
   1. Status: Dikembangkan (29 Nov: belum ada video meja saji untuk uji)
   2. Tampil di: Beranda, Telegram
   3. Catatan: `plate_late_minutes` 5. Meja saji = zona `pass`; tanpa zona = seluruh gambar
4. **D4**: Piring keluar per jam dan per hari
   1. Status: Dikembangkan (sama dengan D3)
   2. Tampil di: Laporan
5. **D11**: Jam dapur paling sibuk
   1. Status: Jalan (3 Des)
   2. Tampil di: Laporan
   3. Catatan: Jam dengan rata-rata pegawai tertinggi (dari `kitchen_staff`, per jam dalam rentang yang dipilih). Demo: `data/videos/dapur_demo` (jam simulasi dari `scripts/buat_klip_demo.py`): rata-rata orang per klip (YOLO11s, 10 frame) 07 1,8 / 09 1,7 / 11 3,7 / **12 5,4** / 13 3,7 / 15 1,6 / 18 3,7 / 21 1,7
6. **D5**: Lama piring menunggu diambil pelayan
   1. Status: Sedang dikembangkan (3 Des, user)
   2. Catatan: Tampil di form CCTV, belum bisa dicentang. Butuh deteksi piring meja saji yang benar (D3)

Piring dapur sementara dikenali detektor restoran (`plate_food`). Model khusus dapur (`MODEL = "dapur"`) dipakai otomatis begitu `models/kitchen_detector.pt` ada.

### 2.4 Parkiran

CCTV "Parkiran" mendeteksi kendaraan, bukan orang. Bawaan: YOLO bawaan (mobil, motor, bus, truk), lebih bagus untuk kamera rendah/dekat. Untuk kamera tinggi yang melihat ke bawah, isi `parking_model_path: models/vehicle_detector.pt` di `configs/detection.yaml`. Semua baru diuji dengan video, belum dengan kamera parkir asli.

1. **P1**: Mobil dan motor masuk/keluar per jam
   1. Status: Jalan
   2. Tampil di: Laporan
   3. Catatan: Garis gerbang = `doors` di `configs/zones_cctv3.yaml`
2. **P2**: Slot parkir terisi atau kosong
   1. Status: Disembunyikan
   2. Tampil di: Beranda
   3. Catatan: Slot = zona `slot`, digambar sekali. **2 Des (user): dengan sudut kamera seperti video demo (miring, mobil saling menutupi) slot sangat sulit; pertimbangkan lagi saat ada kamera parkiran asli (sebaiknya tinggi, menghadap slot dari atas/depan)**
3. **P3**: Peringatan parkir penuh
   1. Status: Disembunyikan
   2. Tampil di: Beranda, Telegram
   3. Catatan: Tanpa slot: `parking_capacity`. Foto diburamkan seluruhnya. Ikut catatan sudut kamera P2 (2 Des)
4. **P8**: Kendaraan di parkiran sekarang
   1. Status: Jalan
   2. Tampil di: Beranda
5. **P9**: Jam parkir paling ramai
   1. Status: Jalan (3 Des)
   2. Tampil di: Laporan
   3. Catatan: Jam dengan kendaraan masuk (P1) terbanyak
6. **P7**: Kendaraan di parkiran di luar jam buka
   1. Status: Jalan (3 Des)
   2. Tampil di: Beranda (banner), Telegram (foto buram), Laporan (berapa kali)
   3. Catatan: Jam buka = `open_hour`/`close_hour` 07–22 di `configs/detection.yaml` (pola umum restoran/kafe Bali, dicek 3 Des). Pesan dikirim setiap ada kendaraan baru yang diam ≥ `slot_confirm_seconds` (3 dtk) saat tutup; mobil yang sama tidak dikirim ulang. Belum mendeteksi orang di parkiran

Kamera luar ruang kena hujan dan gelap malam, dan motor yang parkir rapat bisa terhitung kurang. Uji dengan video lokasi sebelum dijanjikan ke restoran.

---

## 3. Rekomendasi fitur (belum dibuat)

Prioritas: **Tinggi** = data dan model sudah ada, kerja kecil, langsung berguna untuk manajer. **Sedang** = perlu zona, data beberapa minggu, atau fitur lain dulu. **Rendah** = perlu training baru atau alat tambahan.

### 3.1 Ruang makan

1. **R30**: Usia dan jenis kelamin per meja / rombongan
   1. Prioritas: Tinggi
   2. Kenapa berguna: Tahu tipe rombongan yang datang, misalnya keluarga dengan anak
   3. Butuh: R28 (sudah ada)
2. **R23**: Saran meja untuk tamu baru
   1. Prioritas: Sedang
   2. Kenapa berguna: Pelayan langsung tahu meja bersih yang kosong
   3. Butuh: R4, R14 (sudah ada)
3. **R16**: Tamu menunggu meja di pintu
   1. Prioritas: Sedang
   2. Kenapa berguna: Tamu tidak dibiarkan berdiri lama saat penuh
   3. Butuh: Zona pintu
4. **R17**: Tamu pergi tanpa duduk
   1. Prioritas: Sedang
   2. Kenapa berguna: Menghitung pelanggan yang hilang karena penuh/tidak dilayani
   3. Butuh: Zona pintu, R3
5. **R21**: Antrean kasir dan lama antre
   1. Prioritas: Sedang
   2. Kenapa berguna: Tahu kapan kasir perlu tambahan orang
   3. Butuh: Zona kasir
6. **R25**: Kursi terbuang: meja besar diisi 1–2 orang
   1. Prioritas: Sedang
   2. Kenapa berguna: Atur ulang susunan meja
   3. Butuh: Data 2 minggu
7. **R26**: Saran jumlah pelayan per jam
   1. Prioritas: Sedang
   2. Kenapa berguna: Jadwal shift sesuai ramainya restoran
   3. Butuh: Data 4 minggu
8. **R27**: Perkiraan ramai besok
   1. Prioritas: Sedang
   2. Kenapa berguna: Siapkan bahan dan pegawai
   3. Butuh: Data 4 minggu
9. **R20**: Tamu memanggil dengan angkat tangan
   1. Prioritas: Rendah
   2. Kenapa berguna: Pelayan cepat datang
   3. Butuh: Model pose siap pakai, mudah salah
10. **R22**: Coffee shop: dari pesan sampai minuman diterima
   1. Prioritas: Rendah
   2. Kenapa berguna: Lama layanan untuk kafe
   3. Butuh: Mungkin training
11. **R31**: Usia dan jenis kelamin dengan menu yang dipesan
   1. Prioritas: Rendah
   2. Kenapa berguna: Menu laris per kelompok tamu
   3. Butuh: R28 + kasir/POS

### 3.2 Dapur

1. **D5**: Rata-rata waktu pelayan mengambil piring
   1. Prioritas: Tinggi
   2. Kenapa berguna: Makanan tidak dingin di meja saji
   3. Butuh: Model sama dengan D3 (sudah ada)
2. **D6**: Piring kotor menumpuk di area cuci
   1. Prioritas: Rendah
   2. Kenapa berguna: Tahu kapan area cuci perlu bantuan
   3. Butuh: Training + video area cuci
3. **D7**: Lama masak per menu
   1. Prioritas: Rendah
   2. Kenapa berguna: Menu yang lama dimasak terlihat
   3. Butuh: Tablet dapur atau POS: kamera tidak tahu kapan pesanan mulai dimasak
4. **D8**: Status pesanan untuk pembeli di restoran karcis
   1. Prioritas: Rendah
   2. Kenapa berguna: Pembeli tidak bolak-balik bertanya
   3. Butuh: D7 + layar
5. **D9**: Asap atau api
   1. Prioritas: Rendah
   2. Kenapa berguna: Peringatan dini kebakaran
   3. Butuh: Training
6. **D10**: Kepatuhan seragam dapur: topi koki dan masker
   1. Prioritas: Sedang
   2. Kenapa berguna: SOP kebersihan (standar sistem AI dapur 明厨亮灶 di China)
   3. Butuh: Training dataset publik topi koki/masker; video demo `uji_18` sudah memperlihatkannya

### 3.3 Parkiran

1. **P4**: Rata-rata lama parkir
   1. Prioritas: Sedang
   2. Kenapa berguna: Tahu perputaran parkir, dan motor/mobil yang dititip lalu ditinggal lama (3 Des, user: catat saja dulu)
   3. Butuh: P2 (slot) yang andal
2. **P6**: Kendaraan menghalangi jalan masuk atau pintu darurat
   1. Prioritas: Rendah
   2. Kenapa berguna: Keamanan, jalur darurat tetap kosong
   3. Butuh: Zona larangan; 3 Des (user): sangat sulit dengan sudut CCTV seperti sekarang
3. **P5**: Tamu baru tiba di parkiran
   1. Prioritas: Sedang
   2. Kenapa berguna: Pelayan siap menyambut
   3. Butuh: P1 (sudah ada)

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
