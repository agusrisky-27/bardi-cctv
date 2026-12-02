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

**Sejak 27 November hanya fitur yang diperkirakan 80–100% benar yang tampil.** Untuk ruang makan:
- R2 orang di dalam,
- R4 meja kosong/terisi,
- R7 lama duduk,
- R11 ukuran kunjungan meja (sendiri / berdua / rombongan 3+).

Fitur lain berstatus **"Sedang dikembangkan"** (lihat bagian 4). Bagiannya di tabel bawah tetap dicatat, dan muncul lagi setelah fiturnya lolos uji.

| Bagian | Isi | Fitur |
|---|---|---|
| Perlu ditangani sekarang (sedang dikembangkan) | Kartu meja yang menunggu makanan. Merah = lewat 20 menit, atau tamu belum disapa pelayan ≥ 5 menit | R6, R13 |
| Angka sekarang | Orang di dalam, meja terisi, meja kosong (ruang makan; pelayan dan menunggu makanan sedang dikembangkan); pegawai, piring menunggu (dapur); motor, mobil, slot terisi (parkiran) | R2, R4, R6, D1–D3, P2, P8 |
| Hari ini (ruang makan) | **Pelanggan duduk hari ini** (orang yang duduk di meja; orang bolak-balik tanpa duduk lagi tidak dihitung dua kali) dan **kunjungan meja hari ini**. Tamu lewat pintu muncul setelah garis pintu digambar. Pria/wanita dan anak/dewasa hanya di Laporan | R11 (R1) |
| Kamera | Video langsung dari mesin. Label di atas kotak orang: ungu **PELAYAN**, hijau **tamu** | – |
| Denah meja | Kanan kamera: denah posisi meja, di bawahnya status tiap meja (2 kolom, 1–4 kiri, 5–8 kanan). Sekarang hanya hijau kosong dan biru terisi. Kotak meja yang terisi menulis jumlah orang yang sedang duduk (misalnya "8 / 2 org"), kartu status menulis "Terisi · 2 org · 5 mnt". Kuning menunggu makanan dan merah terlambat kembali setelah R6 siap. Admin punya tombol **Kenali ulang meja** | R4 |
| Parkiran | Kendaraan sekarang (motor, mobil, bus/truk) dan masuk/keluar hari ini per jenis, dihitung di garis gerbang. Slot dan peringatan penuh disembunyikan | P8, P1 |

Angka di Beranda diperbarui otomatis tiap beberapa detik. Kalau mesin mati, ada banner "Kamera belum aktif" dan denah jadi abu-abu.

### Kenali ulang meja (kalibrasi cepat)

Meja dikenali otomatis oleh model dan dicek ulang tiap 5 menit. Kalau meja dipindah atau disatukan tamu, admin bisa menekan **Kenali ulang meja** di panel denah. Mesin membangun daftar meja dari beberapa detik berikutnya.
- Meja yang hanya bergeser sedikit tetap memakai nomornya.
- Meja yang pindah jauh mendapat nomor baru.
- Dua meja yang disatukan bisa terbaca 1 meja besar atau tetap 2 meja. Kalau terbaca 2 meja, rombongannya masih terhitung 2 kali; aturannya belum dibuat karena belum ada video untuk mengujinya.
- Mesin CCTV itu harus menyala.

## 3. Laporan (rekap)

### Cara pakai

1. Klik **Laporan** di menu kiri.
2. Pilih **tab lokasi** di atas: Ruang makan / Dapur / Parkiran (hanya lokasi yang punya CCTV).
3. Pilih **rentang waktu**: Hari ini, Kemarin, 7 hari terakhir, 30 hari terakhir. Semua angka dan grafik ikut berganti.
4. **Unduh Excel**: file CSV (langsung terbuka di Excel), isinya sama dengan yang tampil di Laporan: ringkasan, per jam/hari, ukuran kunjungan meja, per area, dan **daftar setiap kunjungan meja** (meja, jam duduk, jam pergi, jumlah orang, lama) untuk dicocokkan dengan catatan pesanan restoran. Fitur yang sedang dikembangkan tidak ikut.
   **Simpan PDF** (tab Ruang makan): membuka tab baru berisi **laporan berbentuk dokumen** (seperti Excel yang tertata): 1. Ringkasan (nilai, periode sebelumnya, selisih), 2. Yang perlu diketahui, 3. Pelanggan duduk per jam, 4. Datang berapa orang, 5. Per meja, 6. Daftar kunjungan meja, dan cara menghitung. Warnanya mengikuti tema layar. Dialog cetak terbuka otomatis: pilih "Simpan sebagai PDF" (centang "Background graphics" kalau warnanya hilang).
5. Halaman menyegarkan diri tiap 30 detik.

### Isi tab Ruang makan (sejak 28 November)

**Pelanggan = orang yang duduk di meja** (duduk ≥ 20 detik, bukan pelayan). Ini sama dengan cara restoran mencatat (jumlah orang per pesanan), jadi bisa dibandingkan. Orang yang keluar lalu kembali tanpa duduk lagi tidak dihitung lagi. Yang tidak terhitung: pesan bawa pulang dan yang hanya berdiri di bar.

| Bagian | Artinya |
|---|---|
| Ringkasan | **Pelanggan duduk**, **kunjungan meja**, **orang per meja**: masing-masing dengan perbandingan angka asli, misalnya "▲ 6 dari minggu lalu (31)". Lalu **rata-rata lama duduk** dan **tiap meja dipakai** (rombongan dibagi meja yang terpakai). Arahkan kursor ke judul angka untuk cara hitungnya |
| Yang perlu diketahui | Kalimat otomatis dari angka di halaman: jam paling ramai (+ tombol "Lihat mejanya"), naik/turun pelanggan dibanding minggu lalu, ukuran rombongan terbanyak, meja paling sering dipakai. Kalau rombongan < 5, ada peringatan "data masih sedikit" |
| Pelanggan duduk per jam | Batang biru = orang, abu-abu = kunjungan meja. **Klik batang** → daftar meja di jam itu (meja, jam duduk, jam pergi, jumlah orang, lama). Ini bukti di balik setiap angka |
| Datang berapa orang | Angka biasa: sendiri (1), berdua (2), rombongan (3 orang atau lebih di satu meja), dengan persennya. "Kunjungan meja" = setiap kali meja diduduki, apa pun ukurannya |
| Pelanggan (sedang dikembangkan) | Angka biasa: pria, wanita, anak, dewasa, tidak terbaca. Muncul setelah lolos cek akurasi |
| Meja dan riwayatnya | Daftar meja (berapa kali dipakai, rata-rata lama duduk). Klik meja → jam duduk dan jam pergi |

Jam di Laporan dan denah: di kamera sungguhan = jam Mac saat gambar diterima. Di demo = jam rekaman DVR (dari nama klip, sama dengan jam di pojok video).

Bagian yang muncul lagi setelah fiturnya siap: tamu lewat pintu (R1), makanan (R6), skor layanan (R24), meja dibersihkan (R14), pelanggan pria/wanita/anak/dewasa (R28).

**Skor layanan** = tunggu makanan 40% (≤ 10 mnt = 100, ≥ 30 mnt = 0) + tamu disapa ≤ 5 mnt 30% + meja dibersihkan 30% (≤ 5 mnt = 100, ≥ 20 mnt = 0). Bagian tanpa data dilewati.

**Dapur:** piring keluar per jam (D4). **Parkiran:** kendaraan masuk dan keluar per jam per jenis (P1).

Bagian Laporan hanya tampil kalau fiturnya dicentang di CCTV lokasi itu.

### Peringatan (menu kiri, sejak 1 Desember)

Riwayat semua peringatan yang dikirim ke Telegram, untuk admin dan petugas. Saringan: rentang (hari ini, kemarin, 7 hari, 30 hari), CCTV, dan jenis. Tiap baris: jam, CCTV, jenis peringatan, meja/area, dan foto buram (klik = pop-up di halaman yang sama, tutup dengan tombol "✕ Tutup", Esc, atau klik di luar foto). Foto diambil dari folder `data/alerts` di Mac, jadi tetap bisa dibuka walau mesin mati. Peringatan dari bot (makanan terlambat, belum disapa, restoran penuh, tanpa pelayan, mesin offline/online) tidak punya foto. Disimpan 30 hari. Tabel peringatan di Laporan dipindah ke sini.

## 4. Menu CCTV (pengaturan, khusus admin)

Di tab CCTV yang belum diatur muncul form **Atur CCTV N**. Untuk CCTV yang sudah diatur, buka **Ubah pengaturan CCTV N** di bawah tab.

1. **Lokasi:** ruang makan, dapur, atau parkiran. Daftar fitur menyesuaikan lokasi.
2. **Nama** (boleh kosong) dan **Aktif** (dimatikan = tab disembunyikan dan mesin CCTV itu tidak dinyalakan).
3. **Centang fitur.** Label "Di Laporan" = angkanya ada di Laporan, bukan di Beranda. Fitur bertanda **"Sedang dikembangkan"** belum bisa dicentang; centangan lama tetap tersimpan dan aktif lagi begitu fiturnya siap.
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

Pesan otomatis (sekali per kejadian): mesin offline > 5 mnt di jam buka dan rekap harian jam 17:30 (meja dipakai, meja paling sering). Pesan makanan > 20 mnt (R6), tamu belum disapa (R13), restoran penuh (R18), tanpa pelayan (R19), serta pengunjung dan skor di rekap **tidak dikirim selama fiturnya sedang dikembangkan**. `/status` dan `/tugas` juga melewati bagian itu. Setiap pesan otomatis yang terkirim juga tercatat di menu **Peringatan** (rekap harian tidak).

## 6. Fitur dan tempat tampilnya

"Tampil di" berlaku setelah fiturnya siap. Ruang makan yang tampil sekarang hanya R2, R4 (kosong/terisi), R7, R11; status lengkap ada di `FITUR.md`.

| Kode | Fitur | Tampil di |
|---|---|---|
| R2 | Orang di dalam sekarang | Beranda (angka) |
| R4 | Status meja | Beranda (denah + daftar meja) |
| R6 | Waktu tunggu makanan + papan tugas | Beranda (papan tugas, angka) + Laporan (Makanan) |
| R13 | Tamu belum disapa | Beranda (papan tugas) + Telegram |
| R1 | Pengunjung hari ini (semua yang masuk, reset 00:00; "perkiraan" sampai garis pintu digambar) | Beranda |
| R7 | Lama duduk | Laporan (angka) |
| R11 | Ukuran kunjungan meja + pelanggan duduk | Beranda (hari ini) + Laporan |
| R14 | Meja dibersihkan setelah tamu pergi | Laporan (angka, data masih lemah) |
| R28 | Jenis kelamin + usia (perkiraan) | Beranda (hari ini) + Laporan (total + per jam) |
| R15 | Bersih meja sesuai jadwal | Disembunyikan sampai diuji dengan video |
| R18, R19 | Ruang makan penuh (≥ 2 menit) dan tanpa pelayan (≥ 5 menit), per CCTV dengan nama CCTV | Telegram + menu Peringatan |
| R24 | Skor layanan | Laporan + rekap Telegram |
| U9 | Banding periode sebelumnya | Laporan (di bawah tiap angka) |
| D1–D3 | Pegawai, dapur kosong, piring menunggu | Beranda tab dapur |
| D4 | Piring keluar per jam | Laporan tab Dapur |
| P8 | Kendaraan sekarang | Beranda tab parkiran |
| P2, P3 | Slot, parkir penuh | Disembunyikan (cukup hitung kendaraan) |
| P1 | Kendaraan masuk/keluar per jam | Beranda (hari ini) + Laporan tab Parkiran |

## 7. Batasan yang perlu disampaikan

- Pelayan dikenali dari seragam (model hasil training). Tamu berbaju mirip seragam (gaun panjang, kaos putih) kadang masih dikira pelayan. Diuji 27 Nov di 20 klip 12 Juli: tamu bergaun dikira pelayan ±74% waktunya, karena model memberinya skor 0,9 dan detektor orang menggabungkan dia dengan pelayan di depannya. Mengubah aturan tidak cukup; perbaikannya lewat contoh negatif di training berikutnya (`NOTULEN.md`).
- Piring yang sedang dibawa pelayan hampir tidak terdeteksi; waktu makanan dihitung saat piring sudah diam di meja ≥ 3 detik.
- Tamu yang hanya minum tetap berstatus "menunggu makanan", karena sistem tidak tahu pesanannya.
- Usia dan jenis kelamin adalah tebakan kasar dari bentuk badan, terutama di cahaya malam.
- Dapur dan parkiran di demo memakai rekaman CCTV publik dari YouTube, sampai rekaman asli dari restoran tersedia.

## 8. Demo hemat panas

Video demo ruang makan diputar seperti waktu nyata: jeda antar klip DVR ≤ 1 menit ditunggu sungguhan (gambar diam), jeda lebih lama dipotong dengan tulisan "Lompat ke HH:MM (tidak ada rekaman)" di video. `bash scripts/uji.sh demo` menyalakan 3 CCTV, tapi **hanya CCTV yang sedang dilihat yang jalan**; yang lain dibekukan (0% CPU) dan lanjut dari posisi terakhir saat dilihat lagi. Pindah CCTV = klik tab CCTV di Beranda, atau tab Dapur/Parkiran di Laporan. Kamera sungguhan (tanpa `demo`) tidak pernah dibekukan.
