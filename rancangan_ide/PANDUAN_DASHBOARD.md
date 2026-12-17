# Panduan dashboard RCIS

Untuk pengguna dashboard dan untuk menjelaskan sistem ke mentor. Isinya: cara kerja sistem, isi tiap halaman, cara membaca Laporan, cara mengatur CCTV (termasuk jadwal bersih meja), dan di mana setiap fitur tampil. Daftar fitur lengkap dan statusnya ada di `FITUR.md`.

## 1. Cara kerja singkat

```
CCTV (RTSP / rekaman)  →  mesin analitik Python (Mac)  →  MySQL rcis  →  dashboard Laravel (browser / HP)
                                         └→ bot Telegram (peringatan + rekap harian)
```

1. **Mesin analitik** membaca video. Setiap frame: cari orang (YOLO11), lacak orang yang sama dari frame ke frame (ByteTrack), cari meja, piring berisi makanan, dan pelayan (model restoran hasil training dengan rekaman Baba Bistro).
2. Dari situ mesin menghitung: siapa tamu dan siapa pelayan, meja mana yang terisi, kapan pesanan (makanan atau minuman) datang, berapa lama tamu duduk, kapan meja dibersihkan.
3. **Yang disimpan hanya angka dan jam** (misalnya "meja_3 duduk 12:05, pesanan datang 12:17"). Video tidak disimpan, tidak ada pengenalan wajah.
4. **Dashboard** membaca angka itu: Beranda untuk kondisi sekarang, Laporan untuk rekap per hari/minggu/bulan.
5. **Bot Telegram** mengirim peringatan saat ada masalah (makanan terlambat, ruang makan penuh, tanpa pelayan, dan lain-lain) dan rekap harian.

## 2. Beranda (kondisi sekarang)

Beranda dibagi per lokasi: **Ruang makan**, **Dapur**, dan **Parkiran** (alamat `/beranda/ruang-makan`, `/beranda/dapur`, `/beranda/parkiran`). Di laptop pilihannya ada di menu samping di bawah Beranda; di HP ada di bagian atas halaman. Lokasi yang belum punya CCTV tidak ditampilkan.

Di tiap lokasi ada **tombol CCTV** (misalnya CCTV 1 · Lantai utama). Tiap CCTV menampilkan hanya fitur yang dicentang untuk CCTV itu. CCTV yang belum diatur muncul di semua lokasi supaya admin bisa memilih lokasinya.

**Sejak 27 November hanya fitur yang diperkirakan 80–100% benar yang tampil.** Untuk ruang makan:
1. R2 orang di dalam,
2. R4 meja kosong/terisi,
3. R7 lama duduk,
4. R11 jumlah orang per meja (1 orang / 2 orang / 3 orang atau lebih).

Fitur lain berstatus **"Sedang dikembangkan"** (lihat bagian 4). Bagiannya di daftar bawah tetap dicatat, dan muncul lagi setelah fiturnya lolos uji.

1. **Perlu ditangani sekarang (sedang dikembangkan)**: Kartu meja yang menunggu pesanan. Merah = lewat 20 menit
   1. Fitur: R6
2. **Angka sekarang**: Orang di dalam, meja terisi, meja kosong (ruang makan; pelayan dan menunggu pesanan sedang dikembangkan); pegawai, dapur kosong (dapur); motor, mobil, slot terisi (parkiran)
   1. Fitur: R2, R4, R6, D1, D2, P2, P8
3. **Hari ini (ruang makan)**: **Pelanggan duduk hari ini** (orang yang duduk di meja; orang bolak-balik tanpa duduk lagi tidak dihitung dua kali) dan **meja terlayani hari ini** (1 = satu kelompok tamu duduk sampai pergi). Tamu lewat pintu muncul setelah garis pintu digambar. Pria/wanita dan anak/dewasa hanya di Laporan
   1. Fitur: R11 (R1)
4. **Kamera**: Video langsung dari mesin. Label di atas kotak orang: ungu **PELAYAN**, hijau **tamu**
   1. Fitur: –
5. **Denah meja**: Kanan kamera: denah posisi meja, di bawahnya status tiap meja (2 kolom, 1–4 kiri, 5–8 kanan). Sekarang hanya hijau kosong dan biru terisi. Kotak meja yang terisi menulis jumlah orang yang sedang duduk (misalnya "8 / 2 org"), kartu status menulis "Terisi · 2 org · 5 mnt". Kuning menunggu pesanan dan merah terlambat kembali setelah R6 siap. Admin punya tombol **Kenali ulang meja**
   1. Fitur: R4
6. **Parkiran**: Kendaraan sekarang (motor, mobil, bus/truk) dan masuk/keluar hari ini per jenis, dihitung di garis gerbang. Slot dan peringatan penuh disembunyikan
   1. Fitur: P8, P1

Angka di Beranda diperbarui otomatis tiap beberapa detik. Kalau mesin mati, ada banner "Kamera belum aktif" dan denah jadi abu-abu.

### Kenali ulang meja (kalibrasi cepat)

Meja dikenali otomatis oleh model dan dicek ulang tiap 5 menit. Kalau meja dipindah atau disatukan tamu, admin bisa menekan **Kenali ulang meja** di panel denah. Mesin membangun daftar meja dari beberapa detik berikutnya.
1. Meja yang hanya bergeser sedikit tetap memakai nomornya.
2. Meja yang pindah jauh mendapat nomor baru.
3. Dua meja yang disatukan bisa terbaca 1 meja besar atau tetap 2 meja. Kalau terbaca 2 meja, tamunya masih terhitung 2 meja terlayani; aturannya belum dibuat karena belum ada video untuk mengujinya.
4. Mesin CCTV itu harus menyala.

### 2.1 Membuka dashboard dari HP

1. Mac (atau PC restoran) dan HP harus tersambung ke Wi-Fi yang sama.
2. Di Mac, jalankan dashboard: `bash scripts/run_dashboard.sh`. Dashboard ini sudah menerima sambungan dari HP (alamat `0.0.0.0`, port 8080).
3. Supaya video CCTV ikut tampil di HP, isi `RCIS_WEB_PASSWORD` di `.env` dan isi `RCIS_ENGINE_SECRET` di `dashboard/.env` dengan nilai yang sama persis, lalu jalankan mesin: `bash scripts/run_engine.sh`. Tanpa password, mesin hanya melayani Mac itu sendiri.
4. Cari alamat Mac di Wi-Fi: jalankan `ipconfig getifaddr en0`. Hasilnya misalnya `192.168.1.10`.
5. Kalau macOS bertanya "izinkan koneksi masuk" untuk `php` atau `python`, pilih **Izinkan**. Kalau terlanjur ditolak: System Settings → Network → Firewall → Options, lalu ubah `php` dan `python` menjadi "Allow incoming connections".
6. Di HP, buka Chrome atau Safari, lalu ketik `http://192.168.1.10:8080` (ganti dengan alamat dari langkah 4). Masuk dengan akun dashboard.
7. Supaya terasa seperti aplikasi: di Safari tekan Bagikan → **Tambahkan ke Layar Utama**; di Chrome tekan menu ⋮ → **Tambahkan ke layar utama**.
8. Di HP, menu ada di bawah layar (Beranda, Laporan, Peringatan, Akun), dan pilihan lokasi ada di atas Beranda.
9. Kalau angka tampil tetapi video tidak: periksa langkah 3 (password harus sama) dan langkah 5 (`python` diizinkan firewall).
10. Dashboard ini hanya untuk Wi-Fi restoran (HTTP tanpa HTTPS). Jangan dibuka dari internet.

## 3. Laporan (rekap)

### Cara pakai

1. Klik **Laporan** di menu kiri.
2. Pilih **tab lokasi** di atas: Ruang makan / Dapur / Parkiran (hanya lokasi yang punya CCTV).
3. Pilih **rentang waktu**: Hari ini, Kemarin, 7 hari terakhir, 30 hari terakhir. Semua angka dan grafik ikut berganti.
4. **Unduh Excel**: file CSV (langsung terbuka di Excel), isinya sama dengan yang tampil di Laporan: ringkasan, per jam/hari, ukuran kelompok, per area, dan **daftar setiap meja terlayani** (meja, jam duduk, jam pergi, jumlah orang, lama) untuk dicocokkan dengan catatan pesanan restoran. Fitur yang sedang dikembangkan tidak ikut.
   **Simpan PDF** (tab Ruang makan): membuka tab baru berisi **laporan berbentuk dokumen** (seperti Excel yang tertata): 1. Ringkasan, 2. Yang perlu diketahui, 3. Pelanggan duduk per jam, 4. Datang berapa orang, 5. Per meja, 6. Daftar meja terlayani, dan cara menghitung. Warnanya mengikuti tema layar. Dialog cetak terbuka otomatis: pilih "Simpan sebagai PDF" (centang "Background graphics" kalau warnanya hilang).
5. Halaman menyegarkan diri tiap 30 detik.

### Isi tab Ruang makan (sejak 28 November)

**Pelanggan = orang yang duduk di meja** (duduk ≥ 20 detik, bukan pelayan). Ini sama dengan cara restoran mencatat (jumlah orang per pesanan), jadi bisa dibandingkan. Orang yang keluar lalu kembali tanpa duduk lagi tidak dihitung lagi. Yang tidak terhitung: pesan bawa pulang dan yang hanya berdiri di bar.

1. **Ringkasan**: **Pelanggan duduk**, **meja terlayani** (1 = satu kelompok tamu duduk sampai pergi), **orang per meja**, **rata-rata lama duduk**, dan **perputaran meja** (rata-rata tiap meja dipakai berapa kali; makin tinggi = meja makin sering berganti tamu). Tanpa perbandingan dengan minggu lalu (keputusan user 3 Des)
2. **Yang perlu diketahui**: Kalimat otomatis dari angka di halaman: jam paling ramai (+ tombol "Lihat mejanya"), jumlah orang per meja yang paling sering, meja paling sering dipakai. Kalau meja terlayani < 5, ada peringatan "data masih sedikit"
3. **Pelanggan duduk per jam**: Batang biru = orang, oranye = meja terlayani. **Klik batang** → daftar meja di jam itu (meja, jam duduk, jam pergi, jumlah orang, lama). Ini bukti di balik setiap angka
4. **Datang berapa orang**: Angka biasa: berapa meja berisi 1 orang, 2 orang, atau 3 orang atau lebih, tanpa persen. Dihitung per meja terlayani, apa pun ukurannya
5. **Pelanggan (sedang dikembangkan)**: Angka biasa: pria, wanita, anak, dewasa, tidak terbaca. Muncul setelah lolos cek akurasi
6. **Meja dan riwayatnya**: Daftar meja (berapa kali dipakai, rata-rata lama duduk). Klik meja → jam duduk dan jam pergi

Jam di Laporan dan denah: di kamera sungguhan = jam Mac saat gambar diterima. Di demo = jam rekaman DVR (dari nama klip, sama dengan jam di pojok video).

Bagian yang muncul lagi setelah fiturnya siap: makanan (R6), meja dibersihkan (R14), pelanggan pria/wanita/anak/dewasa (R28).

**Pengunjung datang** (kartu pertama ringkasan, bila R1 dicentang) = semua orang yang masuk pada rentang itu; "perkiraan" sampai garis pintu digambar. Skor layanan dihapus 2 Des.

**Dapur:** pegawai per jam (D1), menit dapur kosong (D2), beban dapur per jam = pelanggan duduk per pegawai dapur (D13). **Parkiran:** kendaraan masuk dan keluar per jam per jenis (P1).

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

1. **Nama**: Nama jadwal, misalnya "Bersih pagi"
2. **Mulai**: Jam mulai memantau
3. **Batas**: Jam paling lambat harus selesai. Contoh: Mulai 07:00, Batas 08:00. Kalau jadwalnya lewat tengah malam (Mulai 23:00, Batas 01:00), 01:00 dibaca sebagai jam 1 dini hari berikutnya
4. **Min. meja (%)**: Persen meja yang harus terlihat dibersihkan, misalnya 80

Cara mesin menilai: di antara jam Mulai dan Batas, orang yang berdiri di meja ≥ 20 detik dan tangannya bergerak menyapu meja ≥ 10 detik dihitung "membersihkan meja itu". Foto bukti disimpan dengan kepala diburamkan.

1. Kalau persen meja tercapai → Telegram: "bersih meja selesai" (sekali).
2. Kalau sampai jam Batas belum tercapai → Telegram: "belum terdeteksi", plus catatan kalau kamera mati lebih dari 20% waktu jadwal.
3. Status hari ini bisa dicek kapan saja dengan perintah `/bersih` di Telegram.

## 5. Telegram

Panduan singkat: apa yang dilakukan bot Telegram, pesan apa yang dikirim, dan kapan. Semua angka di sini diambil dari kode (dicek 3 Des 2026). Kalau angka di kode berubah, perbarui bagian ini. (Dulu file `TELEGRAM.md`, digabung ke sini 6 Desember 2026.)

### 5.1 Bot ini untuk apa

1. Bot memberi kabar ke HP pemilik/manajer tanpa harus membuka dashboard.
2. Bot punya dua cara kerja:
   1. **Menjawab perintah** yang diketik di chat (misalnya `/status`).
   2. **Mengirim pesan sendiri** saat ada hal yang perlu diurus (misalnya makanan terlambat).
3. Bot hanya melayani chat yang terdaftar di `TELEGRAM_CHAT_ID` (`.env`). Chat lain diabaikan.
4. Pesan dari bot dikirim ke semua chat yang terdaftar (boleh lebih dari satu, dipisah koma).
5. Setiap pesan otomatis juga dicatat di menu **Peringatan** di dashboard, jadi riwayatnya bisa dilihat lagi.

### 5.2 Siapa yang mengirim pesan

Ada dua pengirim, keduanya memakai bot yang sama:

1. **Dashboard Laravel** (`php artisan rcis:bot`): menjawab perintah dan mengirim pesan berupa teks (tanpa foto). Dicek kira-kira tiap 20 detik.
2. **Mesin CCTV Python**: mengirim pesan **dengan foto** saat terjadi kejadian di kamera. Wajah di foto diburamkan; foto parkiran diburamkan seluruhnya supaya plat nomor tidak terbaca.

### 5.3 Perintah yang bisa diketik

1. `/status`: kondisi sekarang di CCTV 1 ruang makan.
   1. Jumlah orang di dalam.
   2. Meja terisi berapa dari berapa.
   3. Jumlah meja yang menunggu pesanan.
   4. Mesin online atau offline (offline = tidak ada kabar dari mesin 5 menit).
2. `/tugas`: daftar meja yang sedang menunggu pesanan, yang paling lama di atas.
   1. 🟠 = menunggu, belum terlambat.
   2. 🔴 = sudah menunggu 20 menit atau lebih.
3. `/rekap`: rekap hari ini sampai jam sekarang.
   1. Pengunjung hari ini dan hari yang sama minggu lalu, plus jam tersibuk.
   2. Pelanggan duduk (jumlah orang dan jumlah kunjungan meja).
   3. Berapa kali meja dipakai.
   4. Rata-rata waktu tunggu pesanan.
   5. Meja yang paling sering dipakai.
4. `/meja 2`: riwayat meja 2 hari ini (jam duduk, lama tunggu pesanan, jam pergi, jumlah orang).
5. `/bersih`: meja yang sudah terdeteksi dibersihkan hari ini (fitur R15, masih dikembangkan).
6. `/diam 30`: matikan pesan peringatan selama 30 menit (bisa 1 sampai 720 menit). Rekap harian tetap dikirim.
7. `/bantuan`: daftar perintah. Pesan yang tidak dikenal juga dijawab dengan daftar ini.

### 5.4 Pesan otomatis dari dashboard (teks)

1. **Pesanan terlambat** (fitur R6, ruang makan)
   1. Dikirim saat sebuah meja sudah menunggu pesanan **20 menit** (`RCIS_FOOD_LATE_MINUTES`).
   2. Contoh: "⚠️ meja_3: menunggu pesanan 21 menit."
   3. Hanya **sekali per meja** selama meja itu masih menunggu. Kalau pesanan datang lalu meja menunggu lagi, bisa dikirim lagi.
2. **Ruang makan penuh** (fitur R18, per CCTV ruang makan yang mencentang R18)
   1. Dikirim saat **semua meja terisi selama 2 menit** berturut-turut. Tamu yang berdiri sebentar tidak membuat ruangan dianggap tidak penuh.
   2. Contoh: "🈵 Floor A penuh: 8 dari 8 meja terisi."
   3. Hanya **sekali per masa penuh**. Setelah ada meja kosong lalu penuh lagi, dikirim lagi.
3. **Tidak ada pelayan** (fitur R19, per CCTV ruang makan yang mencentang R19)
   1. Dikirim saat ada tamu duduk tetapi **tidak ada pelayan terlihat 5 menit** (`RCIS_NO_STAFF_MINUTES`).
   2. Pelayan yang hanya diam di area bar tidak dihitung sebagai pelayan yang melayani.
   3. Contoh: "🧑‍🍳 Floor A tanpa pelayan 5 menit, padahal ada tamu duduk."
   4. Hanya **sekali per masa** sampai pelayan terlihat lagi.
4. **Mesin atau kamera offline** (semua CCTV yang aktif)
   1. Dikirim saat sebuah CCTV **tidak mengirim kabar 5 menit** (`RCIS_OFFLINE_MINUTES`), hanya di **jam buka 07:00 sampai 22:00**.
   2. Setelah bot baru dinyalakan, ada masa tunggu 5 menit dulu supaya mesin sempat mulai.
   3. Contoh: "🔌 CCTV 3: mesin/kamera offline sejak 14:02. Cek MacBook dan kamera."
   4. Saat mesin hidup lagi: "✅ CCTV 3: mesin online lagi."
   5. Hanya sekali per kejadian offline.
5. **Rekap harian**
   1. Dikirim **sekali sehari pukul 22:30** (`RCIS_REPORT_AT`), setelah restoran tutup. Isinya sama dengan `/rekap`.
   2. Kalau bot baru dinyalakan setelah 22:30, rekap hari itu langsung dikirim sekali.
   3. Tetap dikirim walau `/diam` sedang aktif.

### 5.5 Pesan otomatis dari mesin CCTV (dengan foto)

Pesan ini diawali "ALERT:" dan diakhiri jam kejadian.

1. **Orang di zona terlarang** (semua CCTV kecuali parkiran)
   1. Dikirim saat orang yang bukan staf masuk zona jenis `restricted` (digambar dengan `draw_zones.py`).
   2. Paling sering **sekali per menit** untuk zona yang sama.
   3. Saat ini belum ada zona terlarang yang digambar, jadi pesan ini belum pernah muncul.
2. **Ada orang di luar jam buka** (semua CCTV kecuali parkiran)
   1. Dikirim saat ada orang terlihat **di luar jam 07:00 sampai 22:00** (`open_hour`/`close_hour` di `configs/detection.yaml`; jam umum restoran/kafe di Bali).
   2. Paling sering **sekali per 10 menit**.
3. **Dapur kosong** (CCTV dapur, fitur D2)
   1. Dikirim saat **tidak ada orang di dapur 5 menit** (`kitchen_empty_minutes`) di jam buka.
   2. Sekali per masa kosong. Setelah ada orang lagi lalu kosong lagi, dikirim lagi.
4. **Orang di dapur di luar jam buka** (CCTV dapur, fitur D12)
   1. Sama dengan pesan nomor 2, tetapi di CCTV dapur hanya dikirim kalau D12 dicentang.
5. **Kendaraan di parkiran di luar jam buka** (CCTV parkiran, fitur P7)
   1. Dikirim saat restoran tutup (di luar 07:00 sampai 22:00) dan ada kendaraan di parkiran yang diam minimal 3 detik.
   2. Contoh: "ALERT: Ada 2 kendaraan di parkiran di luar jam buka (23:14:05)", dengan foto parkiran yang diburamkan seluruhnya (plat tidak terbaca).
   3. Mobil yang sama tidak dikirim ulang. Kalau datang kendaraan baru (jumlahnya bertambah), dikirim lagi.
   4. Selama ada kendaraan saat tutup, Beranda tab parkiran juga menampilkan banner merah "Kendaraan di luar jam buka".
   5. Hitungan ulang dimulai lagi setiap restoran buka.
6. **Parkir penuh** (CCTV parkiran, fitur P3, "uji coba")
   1. Dikirim saat semua slot parkir yang digambar terisi (mobil di slot minimal 3 detik).
   2. Sekali per masa penuh. Foto diburamkan seluruhnya.
7. **Bersih meja** (fitur R15, masih dikembangkan, belum aktif di demo)
   1. "✅ ... selesai": saat cukup banyak meja terdeteksi dibersihkan di jendela jadwal.
   2. "⚠️ ... belum terdeteksi": di jam batas jadwal kalau meja yang dibersihkan belum cukup. Kalau kamera aktif kurang dari 80% waktu jadwal, ada catatan "hasil belum pasti".

### 5.6 Yang tidak dikirim bot

1. Tidak ada nama atau identitas orang. Bot hanya mengirim angka, nama meja, nama CCTV, dan jam.
2. Fitur yang masih "Sedang dikembangkan" tidak mengirim pesan dari dashboard.
3. Tidak ada pesan untuk jumlah pengunjung per jam atau per menit (cukup lewat `/rekap` dan rekap 22:30).

### 5.7 Cara menyalakan

1. Isi `TELEGRAM_TOKEN` dan `TELEGRAM_CHAT_ID` di `.env` utama.
2. Jalankan `bash scripts/uji.sh` (kamera) atau `bash scripts/uji.sh demo`. Bot ikut menyala otomatis.
3. Kirim `/bantuan` ke bot untuk mengecek bot sudah jalan.
4. Untuk uji tanpa Telegram, kosongkan keduanya di depan perintah: `TELEGRAM_TOKEN= TELEGRAM_CHAT_ID= bash scripts/uji.sh demo`.

### 5.8 Angka yang bisa diubah

1. `RCIS_FOOD_LATE_MINUTES` (bawaan 20): batas makanan terlambat.
2. `RCIS_NO_STAFF_MINUTES` (bawaan 5): batas tanpa pelayan.
3. `RCIS_OFFLINE_MINUTES` (bawaan 5): batas mesin offline.
4. `RCIS_OPEN_HOUR` dan `RCIS_CLOSE_HOUR` (bawaan 7 dan 22): jam buka untuk pesan offline. Samakan dengan `open_hour`/`close_hour` di `configs/detection.yaml`.
5. `RCIS_REPORT_AT` (bawaan 22:30): jam rekap harian.
6. Di `configs/detection.yaml` bagian analitik: `kitchen_empty_minutes` (bawaan 5 menit). Isi 0 untuk mematikan.

## 6. Fitur dan tempat tampilnya

"Tampil di" berlaku setelah fiturnya siap. Ruang makan yang tampil sekarang hanya R2, R4 (kosong/terisi), R7, R11; status lengkap ada di `FITUR.md`.

1. **R2**: Orang di dalam sekarang
   1. Tampil di: Beranda (angka)
2. **R4**: Status meja
   1. Tampil di: Beranda (denah + daftar meja)
3. **R6**: Waktu tunggu pesanan + papan tugas
   1. Tampil di: Beranda (papan tugas, angka) + Laporan (Makanan)
4. **R1**: Pengunjung hari ini (semua yang masuk, reset 00:00; "perkiraan" sampai garis pintu digambar)
   1. Tampil di: Beranda
5. **R7**: Lama duduk
   1. Tampil di: Laporan (angka)
6. **R11**: Ukuran kunjungan meja + pelanggan duduk
   1. Tampil di: Beranda (hari ini) + Laporan
7. **R14**: Meja dibersihkan setelah tamu pergi
   1. Tampil di: Laporan (angka, data masih lemah)
8. **R28**: Jenis kelamin + usia (perkiraan)
   1. Tampil di: Beranda (hari ini) + Laporan (total + per jam)
9. **R15**: Bersih meja sesuai jadwal
   1. Tampil di: Disembunyikan sampai diuji dengan video
10. **R18, R19**: Ruang makan penuh (≥ 2 menit) dan tanpa pelayan (≥ 5 menit), per CCTV dengan nama CCTV
   1. Tampil di: Telegram + menu Peringatan
11. **U9**: Banding periode sebelumnya
   1. Tampil di: tidak ditampilkan sejak 3 Des (masih dihitung)
12. **D1, D2, D11**: Pegawai sekarang, dapur kosong, jam sibuk dapur
   1. Tampil di: D1 dan D2 Beranda tab dapur (D2 juga Telegram); rata-rata pegawai, menit kosong, dan D11 di Laporan tab Dapur
13. **D12, D13**: Orang di dapur di luar jam buka; beban dapur per jam
   1. Tampil di: D12 Telegram + menu Peringatan; D13 Laporan tab Dapur
14. **P8**: Kendaraan sekarang
   1. Tampil di: Beranda tab parkiran
15. **P2, P3**: Slot terisi, parkir penuh ("uji coba")
   1. Tampil di: Beranda tab parkiran + Telegram (P3)
16. **P1**: Kendaraan masuk/keluar per jam
   1. Tampil di: Beranda (hari ini) + Laporan tab Parkiran

## 7. Batasan yang perlu disampaikan

1. Pelayan dikenali dari seragam (model hasil training). Tamu berbaju mirip seragam (gaun panjang, kaos putih) kadang masih dikira pelayan. Diuji 27 Nov di 20 klip 12 Juli: tamu bergaun dikira pelayan ±74% waktunya, karena model memberinya skor 0,9 dan detektor orang menggabungkan dia dengan pelayan di depannya. Mengubah aturan tidak cukup; perbaikannya lewat contoh negatif di training berikutnya (`DATA.md`).
2. Piring yang sedang dibawa pelayan hampir tidak terdeteksi; waktu makanan dihitung saat piring sudah diam di meja ≥ 3 detik.
3. Model sekarang belum membedakan minuman: gelas tidak dihitung pesanan datang. Setelah model baru (kelas makanan + minuman) dipasang, makanan atau minuman yang datang sama-sama dihitung pesanan datang.
4. Usia dan jenis kelamin adalah tebakan kasar dari bentuk badan, terutama di cahaya malam.
5. Dapur dan parkiran di demo memakai rekaman CCTV publik dari YouTube, sampai rekaman asli dari restoran tersedia.

## 8. Demo hemat panas

Video demo ruang makan diputar seperti waktu nyata: jeda antar klip DVR ≤ 1 menit ditunggu sungguhan (gambar diam), jeda lebih lama dipotong dengan tulisan "Lompat ke HH:MM (tidak ada rekaman)" di video. `bash scripts/uji.sh demo` menyalakan 3 CCTV, tapi **hanya CCTV yang sedang dilihat yang jalan**; yang lain dibekukan (0% CPU) dan lanjut dari posisi terakhir saat dilihat lagi. Pindah CCTV = klik tab CCTV di Beranda, atau tab Dapur/Parkiran di Laporan. Kamera sungguhan (tanpa `demo`) tidak pernah dibekukan.
