# Panduan dashboard RCIS

Untuk pengguna dashboard dan untuk menjelaskan sistem ke mentor. Isinya: cara kerja sistem, isi tiap halaman, cara membaca Laporan, cara mengatur CCTV (termasuk jadwal bersih meja), dan di mana setiap fitur tampil. Daftar fitur lengkap dan statusnya ada di `FITUR.md`.

## 1. Cara kerja singkat

```
CCTV (RTSP / rekaman)  →  mesin analitik Python (Mac)  →  MySQL rcis  →  dashboard Laravel (browser / HP)
                                         └→ bot Telegram (peringatan + rekap harian)
```

1. **Mesin analitik** membaca video. Setiap frame: cari orang (YOLO11), lacak orang yang sama dari frame ke frame (ByteTrack), cari meja, piring berisi makanan, dan pelayan (model restoran hasil training dengan rekaman Baba Bistro).
2. Dari situ mesin menghitung: siapa tamu dan siapa pelayan, meja mana yang terisi, kapan makanan datang, berapa lama tamu duduk, kapan meja dibersihkan.
3. **Yang disimpan hanya angka dan jam** (misalnya "meja_3 duduk 12:05, makanan datang 12:17"). Video tidak disimpan, tidak ada pengenalan wajah.
4. **Dashboard** membaca angka itu: Beranda untuk kondisi sekarang, Laporan untuk rekap per hari/minggu/bulan.
5. **Bot Telegram** mengirim peringatan saat ada masalah (makanan terlambat, tamu belum disapa, dan lain-lain) dan rekap harian.

## 2. Beranda (kondisi sekarang)

Di bagian atas ada **tab CCTV 1, 2, 3**. Tiap tab menampilkan hanya fitur yang dicentang untuk CCTV itu.

| Bagian | Isi | Fitur |
|---|---|---|
| Perlu ditangani sekarang | Kartu meja yang menunggu makanan. Merah = lewat 20 menit, atau tamu belum disapa pelayan ≥ 5 menit | R6, R13 |
| Angka sekarang | Orang di dalam, **pelayan**, meja terisi, menunggu makanan, meja kosong (ruang makan); pegawai, piring menunggu (dapur); motor, mobil, slot terisi (parkiran) | R2, R4, R6, D1–D3, P2, P8 |
| Hari ini (ruang makan) | Pelanggan hari ini, pria vs wanita, anak vs dewasa dengan bar perbandingan dan kalimat "lebih banyak …". Usia dan jenis kelamin berlabel **perkiraan** | R1, R28 |
| Kamera | Video langsung dari mesin. Label di atas kotak orang: ungu **PELAYAN**, hijau **tamu** | – |
| Denah meja | Satu kartu per meja (2 kolom, urut nomor), warnanya = status: hijau kosong, kuning menunggu makanan, merah terlambat, biru sudah makan. Isi kartu: jumlah tamu dan lama duduk, atau "makanan datang setelah N mnt". Kalau meja banyak, geser ke atas/bawah | R4 |
| Parkiran | Kendaraan sekarang (motor, mobil, bus/truk) dan masuk/keluar hari ini per jenis, dihitung di garis gerbang. Slot dan peringatan penuh disembunyikan | P8, P1 |

Angka di Beranda diperbarui otomatis tiap beberapa detik. Kalau mesin mati, ada banner "Kamera belum aktif" dan denah jadi abu-abu.

## 3. Laporan (rekap)

### Cara pakai

1. Klik **Laporan** di menu kiri.
2. Pilih **tab lokasi** di atas: Ruang makan / Dapur / Parkiran (hanya lokasi yang punya CCTV).
3. Pilih **rentang waktu**: Hari ini, Kemarin, 7 hari terakhir, 30 hari terakhir. Semua angka dan grafik ikut berganti.
4. Klik **Unduh rekap** untuk file CSV (bisa dibuka di Excel).
5. Halaman menyegarkan diri tiap 30 detik.

### Isi tab Ruang makan

| Bagian | Artinya |
|---|---|
| 6 angka ringkasan | Pelanggan datang, jam paling ramai, rata-rata makanan datang, rata-rata lama duduk, rata-rata meja dibersihkan, **skor layanan 0–100**. Di bawah tiap angka: naik/turun dibanding periode sebelumnya (hari ini vs hari yang sama minggu lalu sampai jam yang sama; 7/30 hari vs 7/30 hari sebelumnya). Hijau = membaik, merah = memburuk |
| Pelanggan per jam | Grafik masuk dan keluar per jam (per hari untuk 7/30 hari). Staf tidak dihitung |
| Makanan | Berapa meja dapat makanan, berapa belum terlihat, rata-rata, tercepat, terlama |
| Meja dan riwayatnya | Daftar meja (berapa kali dipakai, rata-rata lama duduk dan makanan datang). Klik satu meja → riwayatnya (jam duduk, makanan datang, jam pergi) terbuka tepat di bawah baris itu; klik lagi untuk menutup. Berguna saat ada komplain |
| Jenis kelamin dan kelompok usia | Total pria/wanita dan anak/dewasa (tebakan dari bentuk badan, bukan wajah) |
| Komposisi tamu per jam | Kapan anak dan dewasa datang, untuk jam promo menu |

**Skor layanan** = tunggu makanan 40% (≤ 10 mnt = 100, ≥ 30 mnt = 0) + tamu disapa ≤ 5 mnt 30% + meja dibersihkan 30% (≤ 5 mnt = 100, ≥ 20 mnt = 0). Bagian tanpa data dilewati.

**Dapur:** piring keluar per jam (D4). **Parkiran:** kendaraan masuk dan keluar per jam per jenis (P1).

Bagian Laporan hanya tampil kalau fiturnya dicentang di CCTV lokasi itu.

## 4. Menu CCTV (pengaturan, khusus admin)

Di tab CCTV yang belum diatur muncul form **Atur CCTV N**. Untuk CCTV yang sudah diatur, buka **Ubah pengaturan CCTV N** di bawah tab.

1. **Lokasi:** ruang makan, dapur, atau parkiran. Daftar fitur menyesuaikan lokasi.
2. **Nama** (boleh kosong) dan **Aktif** (dimatikan = tab disembunyikan dan mesin CCTV itu tidak dinyalakan).
3. **Centang fitur.** Label "Di Laporan" = angkanya ada di Laporan, bukan di Beranda.
4. **Simpan.** Tampilan langsung berganti. Perhitungan di mesin baru berlaku setelah mesin CCTV itu dinyalakan ulang.

### Jadwal bersih meja (fitur R15)

**Saat ini disembunyikan** dari daftar fitur dan form, karena belum diuji dengan video bersih meja sungguhan. Cara kerjanya tetap dicatat di sini untuk nanti.

Untuk restoran yang punya jadwal bersih meja (misalnya sebelum buka dan setelah makan siang). Bisa diisi sampai 3 jadwal.

| Kolom | Arti |
|---|---|
| Nama | Nama jadwal, misalnya "Bersih pagi" |
| Mulai | Jam mulai memantau |
| Batas | Jam paling lambat harus selesai. Contoh: Mulai 07:00, Batas 08:00. Kalau jadwalnya lewat tengah malam (Mulai 23:00, Batas 01:00), 01:00 dibaca sebagai jam 1 dini hari berikutnya |
| Min. meja (%) | Persen meja yang harus terlihat dibersihkan, misalnya 80 |

Cara mesin menilai: di antara jam Mulai dan Batas, orang yang berdiri di meja ≥ 20 detik dan tangannya bergerak menyapu meja ≥ 10 detik dihitung "membersihkan meja itu". Foto bukti disimpan dengan kepala diburamkan.

- Kalau persen meja tercapai → Telegram: "bersih meja selesai" (sekali).
- Kalau sampai jam Batas belum tercapai → Telegram: "belum terdeteksi", plus catatan kalau kamera mati lebih dari 20% waktu jadwal.
- Status hari ini bisa dicek kapan saja dengan perintah `/bersih` di Telegram.

## 5. Telegram

| Perintah | Isi |
|---|---|
| `/status` | Kondisi sekarang: orang, meja terisi, menunggu makanan |
| `/tugas` | Meja yang perlu ditangani (menunggu makanan, belum disapa) |
| `/rekap` | Rekap hari ini + skor layanan |
| `/meja N` | Riwayat meja N hari ini |
| `/bersih` | Status jadwal bersih meja hari ini |
| `/diam N` | Matikan peringatan otomatis N menit |
| `/bantuan` | Daftar perintah |

Pesan otomatis (sekali per kejadian): makanan > 20 mnt, tamu belum disapa ≥ 5 mnt (R13), restoran penuh (R18), ruang makan tanpa pelayan ≥ 5 mnt saat ada tamu (R19), mesin offline > 5 mnt di jam buka, parkir penuh (P3), dan rekap harian jam 17:30.

## 6. Fitur dan tempat tampilnya

| Kode | Fitur | Tampil di |
|---|---|---|
| R2 | Orang di dalam sekarang | Beranda (angka) |
| R4 | Status meja | Beranda (denah + daftar meja) |
| R6 | Waktu tunggu makanan + papan tugas | Beranda (papan tugas, angka) + Laporan (Makanan) |
| R13 | Tamu belum disapa | Beranda (papan tugas) + Telegram |
| R1 | Pengunjung per jam | Beranda (pelanggan hari ini) + Laporan (grafik) |
| R7 | Lama duduk | Laporan (angka) |
| R11 | Ukuran rombongan | Laporan |
| R14 | Meja dibersihkan setelah tamu pergi | Laporan (angka, data masih lemah) |
| R28 | Jenis kelamin + usia (perkiraan) | Beranda (hari ini) + Laporan (total + per jam) |
| R15 | Bersih meja sesuai jadwal | Disembunyikan sampai diuji dengan video |
| R18, R19 | Restoran penuh, tanpa pelayan | Telegram |
| R24 | Skor layanan | Laporan + rekap Telegram |
| U9 | Banding periode sebelumnya | Laporan (di bawah tiap angka) |
| D1–D3 | Pegawai, dapur kosong, piring menunggu | Beranda tab dapur |
| D4 | Piring keluar per jam | Laporan tab Dapur |
| P8 | Kendaraan sekarang | Beranda tab parkiran |
| P2, P3 | Slot, parkir penuh | Disembunyikan (cukup hitung kendaraan) |
| P1 | Kendaraan masuk/keluar per jam | Beranda (hari ini) + Laporan tab Parkiran |

## 7. Batasan yang perlu disampaikan

- Pelayan dikenali dari seragam (model hasil training). Tamu berbaju mirip seragam (misalnya gaun biru, mirip polo barista) kadang masih dikira pelayan; perbaikannya lewat data training berikutnya.
- Piring yang sedang dibawa pelayan hampir tidak terdeteksi; waktu makanan dihitung saat piring sudah diam di meja ≥ 3 detik.
- Tamu yang hanya minum tetap berstatus "menunggu makanan", karena sistem tidak tahu pesanannya.
- Usia dan jenis kelamin adalah tebakan kasar dari bentuk badan, terutama di cahaya malam.
- Dapur dan parkiran di demo memakai rekaman CCTV publik dari YouTube, sampai rekaman asli dari restoran tersedia.

## 8. Demo hemat panas

`bash scripts/uji.sh demo` menyalakan 3 CCTV, tapi **hanya CCTV yang sedang dilihat yang jalan**; yang lain dibekukan (0% CPU) dan lanjut dari posisi terakhir saat dilihat lagi. Pindah CCTV = klik tab CCTV di Beranda, atau tab Dapur/Parkiran di Laporan. Kamera sungguhan (tanpa `demo`) tidak pernah dibekukan.
