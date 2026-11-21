# Fitur RCIS

Daftar semua fitur yang bisa dipilih restoran, per lokasi. Diperbarui 21 November 2026. Cara memilih fitur ada di `RANCANGAN.md` bagian 3.

Keterangan dalam kurung:

- kode fitur, dipakai restoran saat memilih (contoh: R6);
- persiapan, kalau ada: zona, training, atau alat (lihat `RANCANGAN.md` bagian 5).

---

## Versi 1: fitur umum (dikerjakan dulu)

Dipilih supaya ringan dan semuanya memakai pelacakan orang atau kendaraan yang sudah ada. Fitur lain di bawah menyusul setelah versi 1 stabil.

### Semua kamera

1. Hitung orang yang lewat dan orang di area sekarang
2. Kamera mati, peringatan Telegram (U3)
3. Rekap harian Telegram (U5) dan unduh Excel (U6)

### Ruang makan

1. Jumlah pengunjung dan grafik per jam (R1) ✅
2. Orang di dalam sekarang (R2) ✅
3. Denah meja: kosong, terisi, menunggu makanan (R4) ✅
4. Waktu tunggu makanan (R6) ✅
5. Lama duduk (R7) ✅
6. Ukuran rombongan per meja (R11) ✅ data ada, belum tampil
8. Lama meja dibersihkan setelah tamu pergi (R14) ✅ sejak 21 Nov, di Laporan; belum diuji di kamera
7. Jenis kelamin dan kelompok usia pengunjung (R28) ✅ sejak 21 Nov, di Laporan; lansia masih lemah

### Dapur

1. Jumlah pegawai di dapur sekarang (D1) ✅
2. Dapur kosong di jam buka (D2) ✅ sejak 21 Nov
3. Piring keluar per jam (D4) ✅ sejak 21 Nov; piring dari detektor restoran sampai model dapur di-training
4. Lama piring menunggu diantar (D3) ✅ sejak 21 Nov; idem

Lama masak per makanan tidak masuk versi 1: kamera tidak tahu kapan sebuah pesanan mulai dimasak. Perlu tablet dapur atau kasir (D7).

### Parkiran (antisipasi restoran yang punya parkiran)

1. Kendaraan di parkiran sekarang: motor, mobil, bus/truk (P8) ✅ sejak 20 Nov
2. Mobil dan motor masuk/keluar per jam (P1) ✅ sejak 21 Nov; garis gerbang digambar sekali. Motor yang melintas terdeteksi YOLO bawaan; motor parkir rapat lebih baik dengan `MODEL = "parkir"`
3. Slot parkir terisi atau kosong (P2) ✅ sejak 21 Nov; slot digambar sekali
4. Peringatan parkir penuh (P3) ✅ sejak 21 Nov

---

## Paket dasar (selalu ikut)

### Sudah jalan

1. Login, akun admin dan petugas (U1)
2. Video kamera langsung per tab (U2)
3. Tanda kamera mati, dengan peringatan Telegram (U3)
4. Bot Telegram: /status, /tugas, /rekap, /meja, /diam (U4)
5. Rekap harian Telegram jam 17:30 (U5)
6. Unduh rekap Excel (U6)
7. Orang masuk area terlarang (U7, zona)
8. Gerakan di luar jam buka (U8)

### Belum dibuat

1. Perbandingan per minggu (U9)

---

## Ruang makan

### Sudah jalan

1. Jumlah pelanggan dan grafik per jam (R1)
2. Orang di dalam sekarang (R2)
3. Denah meja langsung: kosong, menunggu, makan (R4)
4. Papan tugas: meja menunggu makanan, merah kalau lewat 20 menit (R5)
5. Waktu tunggu makanan (R6)
6. Lama duduk dan perputaran meja (R7)
7. Meja paling sering dipakai (R8)
8. Riwayat per meja, untuk komplain (R9)
9. Pisahkan pelayan dan tamu (R10; pelayan tanpa seragam perlu zona area staf)
10. Meja dibersihkan: lama dari tamu pergi sampai piring sisa hilang dari meja (R14; dibuat 21 Nov, belum diuji di kamera. Yang dilihat hanya piring/makanan, gelas kosong belum)
11. Kelompok usia dan jenis kelamin per kunjungan, di Laporan (R28; dibuat 21 Nov. Lansia masih sering tidak tertebak, F1 0,132)

### Sebagian

1. Masuk dan keluar per pintu (R3, zona). Garis pintu belum digambar.

### Data ada, disembunyikan dari web

1. Ukuran rombongan: sendiri, berdua, 3–4, 5+ (R11)
2. Heatmap area ramai (R12)

### Belum dibuat

1. Tamu belum disapa pelayan (R13, zona)
2. Cek pagi siap buka jam 09:00, foto buram ke Telegram (R15)
3. Tamu menunggu meja di pintu (R16, zona)
4. Tamu pergi tanpa duduk (R17, zona)
5. Peringatan restoran penuh (R18)
6. Ruang makan tanpa pelayan 5 menit atau lebih (R19, zona)
7. Tamu memanggil dengan angkat tangan (R20, model pose siap pakai)
8. Antrean kasir dan lama antre (R21, zona)
9. Coffee shop: dari pesan sampai minuman diterima (R22, mungkin training)
10. Saran meja untuk tamu baru (R23, butuh R14)
11. Skor layanan harian (R24, butuh R6, R13, R14)
12. Kursi terbuang: meja besar diisi 1–2 orang (R25, butuh data 2 minggu)
13. Saran jumlah pelayan per jam (R26, butuh data 4 minggu)
14. Perkiraan ramai besok (R27, butuh data 4 minggu)
15. Komposisi tamu per jam dan per hari: usia dan jenis kelamin (R29, butuh R28)
16. Usia dan jenis kelamin per meja / rombongan (R30, butuh R28)
17. Hubungkan usia dan jenis kelamin dengan menu yang dipesan (R31, butuh R28 + alat: kasir/POS)

---

## Dapur

Kamera di atas meja saji. Area masak tidak dianalisis karena tertutup badan pegawai.

### Sudah jalan (21 Nov; diuji dengan video, belum dengan kamera dapur asli)

1. Jumlah pegawai di dapur sekarang (D1)
2. Dapur kosong di jam buka, dengan peringatan Telegram (D2; batas `kitchen_empty_minutes` 5)
3. Piring menunggu di meja saji terlalu lama, dengan peringatan Telegram (D3; batas `plate_late_minutes` 5). Meja saji = zona jenis `pass` di `configs/zones_cctv2.yaml`; tanpa zona = seluruh gambar
4. Piring keluar per jam dan per hari (D4, di Laporan)

Piring sementara dikenali oleh detektor restoran (`plate_food`). Model khusus dapur (`MODEL = "dapur"`) dipakai otomatis begitu `models/kitchen_detector.pt` ada.

### Belum dibuat

1. Rata-rata waktu pelayan mengambil piring (D5, model sama dengan D3)
2. Piring kotor menumpuk di area cuci (D6, training)
3. Lama masak per menu (D7, alat: tablet atau POS)
4. Status pesanan untuk pembeli di restoran karcis (D8, butuh D7 + layar)
5. Asap atau api (D9, training, prioritas rendah)

---

## Parkiran

CCTV yang diatur "Parkiran" mendeteksi kendaraan, bukan orang. Bawaan: YOLO bawaan (mobil, motor, bus, truk), lebih bagus untuk kamera rendah/dekat. Untuk kamera tinggi yang melihat ke bawah, `parking_model_path: models/vehicle_detector.pt` di `configs/detection.yaml` (model training kita) lebih bagus. Diuji 20 Nov, lihat `DATA_TRAINING.md`.

### Sudah jalan (21 Nov; diuji dengan video, belum dengan kamera parkir asli)

1. Mobil dan motor masuk/keluar per jam (P1, di Laporan). Garis gerbang = `doors` di `configs/zones_cctv3.yaml`
2. Slot parkir terisi atau kosong sekarang (P2). Slot = zona jenis `slot`, digambar sekali dengan `scripts/draw_zones.py --out configs/zones_cctv3.yaml`
3. Peringatan parkir penuh (P3): semua slot terisi, atau `parking_capacity` kendaraan bila slot tidak digambar. Foto Telegram diburamkan seluruhnya (plat nomor dan orang tidak terbaca)

### Belum dibuat

1. Rata-rata lama parkir (P4, butuh P2)
2. Tamu baru tiba di parkiran, supaya pelayan siap menyambut (P5, butuh P1)
3. Kendaraan menghalangi jalan masuk atau pintu darurat (P6, zona)
4. Orang atau kendaraan di parkiran di luar jam buka (P7, zona)

Catatan: kamera luar ruang kena hujan dan gelap malam, dan motor yang parkir rapat bisa terhitung kurang. Uji dengan video lokasi sebelum dijanjikan ke restoran.

---

## Tidak disediakan

1. Baca plat nomor. Plat menunjuk ke pemilik kendaraan (data pribadi, UU PDP).
2. Pengenalan wajah dan absensi per karyawan. Privasi; absensi sudah ditangani alat sidik jari atau QR.
3. Nilai kinerja per pelayan. Privasi; sistem tidak mengenali orang.
4. Tebakan hubungan tamu (keluarga, pasangan, teman).
5. Cek alat pelindung dapur (topi, masker). Pegawai sering membelakangi kamera.
6. Hitung masakan per menu dari kamera. Makanan tertutup dan bentuknya mirip; pakai D7.
7. Orang jatuh. Mudah salah, misalnya orang membungkuk atau mengepel.
