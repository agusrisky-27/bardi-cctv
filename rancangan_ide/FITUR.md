# Fitur RCIS

Daftar semua fitur yang bisa dipilih restoran, per lokasi. Diperbarui 20 November 2026. Cara memilih fitur ada di `RANCANGAN.md` bagian 3.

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
7. Jenis kelamin dan kelompok usia pengunjung (R28) 🆕 model jenis kelamin ada, notebook usia siap (belum di-training)

### Dapur

1. Jumlah pegawai di dapur sekarang (D1) 🆕 tanpa training
2. Dapur kosong di jam buka (D2) 🆕 tanpa training
3. Piring keluar per jam (D4) 🆕 perlu data piring meja saji
4. Lama piring menunggu diantar (D3) 🆕 perlu data yang sama

Lama masak per makanan tidak masuk versi 1: kamera tidak tahu kapan sebuah pesanan mulai dimasak. Perlu tablet dapur atau kasir (D7).

### Parkiran (antisipasi restoran yang punya parkiran)

0. Kendaraan di parkiran sekarang: motor, mobil, bus/truk (P8) ✅ sejak 20 Nov
1. Mobil dan motor masuk/keluar per jam (P1) 🆕 perlu model kendaraan: YOLO bawaan melewatkan motor parkir, notebook `MODEL = "parkir"` siap
2. Slot parkir terisi atau kosong (P2) 🆕 slot digambar sekali
3. Peringatan parkir penuh (P3) 🆕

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

### Sebagian

1. Masuk dan keluar per pintu (R3, zona). Garis pintu belum digambar.

### Data ada, disembunyikan dari web

1. Ukuran rombongan: sendiri, berdua, 3–4, 5+ (R11)
2. Heatmap area ramai (R12)

### Belum dibuat

1. Tamu belum disapa pelayan (R13, zona)
2. Meja belum dibersihkan (R14)
3. Cek pagi siap buka jam 09:00, foto buram ke Telegram (R15)
4. Tamu menunggu meja di pintu (R16, zona)
5. Tamu pergi tanpa duduk (R17, zona)
6. Peringatan restoran penuh (R18)
7. Ruang makan tanpa pelayan 5 menit atau lebih (R19, zona)
8. Tamu memanggil dengan angkat tangan (R20, model pose siap pakai)
9. Antrean kasir dan lama antre (R21, zona)
10. Coffee shop: dari pesan sampai minuman diterima (R22, mungkin training)
11. Saran meja untuk tamu baru (R23, butuh R14)
12. Skor layanan harian (R24, butuh R6, R13, R14)
13. Kursi terbuang: meja besar diisi 1–2 orang (R25, butuh data 2 minggu)
14. Saran jumlah pelayan per jam (R26, butuh data 4 minggu)
15. Perkiraan ramai besok (R27, butuh data 4 minggu)
16. Kelompok usia dan jenis kelamin per kunjungan (R28, training model usia; model jenis kelamin sudah ada, akurasi 81%)
17. Komposisi tamu per jam dan per hari: usia dan jenis kelamin (R29, butuh R28)
18. Usia dan jenis kelamin per meja / rombongan (R30, butuh R28)
19. Hubungkan usia dan jenis kelamin dengan menu yang dipesan (R31, butuh R28 + alat: kasir/POS)

---

## Dapur

Kamera di atas meja saji. Area masak tidak dianalisis karena tertutup badan pegawai.

### Belum dibuat

1. Jumlah pegawai di dapur sekarang (D1, zona)
2. Dapur kosong di jam buka (D2, zona)
3. Piring menunggu di meja saji terlalu lama, dengan peringatan Telegram (D3, training + zona)
4. Piring keluar per jam dan per hari (D4, model sama dengan D3)
5. Rata-rata waktu pelayan mengambil piring (D5, model sama dengan D3)
6. Piring kotor menumpuk di area cuci (D6, training)
7. Lama masak per menu (D7, alat: tablet atau POS)
8. Status pesanan untuk pembeli di restoran karcis (D8, butuh D7 + layar)
9. Asap atau api (D9, training, prioritas rendah)

---

## Parkiran

CCTV yang diatur "Parkiran" mendeteksi kendaraan, bukan orang. Bawaan: YOLO bawaan (mobil, motor, bus, truk), lebih bagus untuk kamera rendah/dekat. Untuk kamera tinggi yang melihat ke bawah, `parking_model_path: models/vehicle_detector.pt` di `configs/detection.yaml` (model training kita) lebih bagus. Diuji 20 Nov, lihat `DATA_TRAINING.md`.

### Belum dibuat

1. Mobil dan motor masuk/keluar per jam (P1, zona garis masuk)
2. Slot parkir terisi atau kosong sekarang (P2, zona slot)
3. Peringatan parkir penuh (P3, butuh P2)
4. Rata-rata lama parkir (P4, butuh P2)
5. Tamu baru tiba di parkiran, supaya pelayan siap menyambut (P5, butuh P1)
6. Kendaraan menghalangi jalan masuk atau pintu darurat (P6, zona)
7. Orang atau kendaraan di parkiran di luar jam buka (P7, zona)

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
