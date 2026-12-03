# Bot Telegram RCIS

Panduan singkat: apa yang dilakukan bot Telegram, pesan apa yang dikirim, dan kapan. Semua angka di sini diambil dari kode (dicek 3 Des 2026). Kalau angka di kode berubah, perbarui file ini.

## 1. Bot ini untuk apa

1. Bot memberi kabar ke HP pemilik/manajer tanpa harus membuka dashboard.
2. Bot punya dua cara kerja:
   1. **Menjawab perintah** yang diketik di chat (misalnya `/status`).
   2. **Mengirim pesan sendiri** saat ada hal yang perlu diurus (misalnya makanan terlambat).
3. Bot hanya melayani chat yang terdaftar di `TELEGRAM_CHAT_ID` (`.env`). Chat lain diabaikan.
4. Pesan dari bot dikirim ke semua chat yang terdaftar (boleh lebih dari satu, dipisah koma).
5. Setiap pesan otomatis juga dicatat di menu **Peringatan** di dashboard, jadi riwayatnya bisa dilihat lagi.

## 2. Siapa yang mengirim pesan

Ada dua pengirim, keduanya memakai bot yang sama:

1. **Dashboard Laravel** (`php artisan rcis:bot`): menjawab perintah dan mengirim pesan berupa teks (tanpa foto). Dicek kira-kira tiap 20 detik.
2. **Mesin CCTV Python**: mengirim pesan **dengan foto** saat terjadi kejadian di kamera. Wajah di foto diburamkan; foto parkiran diburamkan seluruhnya supaya plat nomor tidak terbaca.

## 3. Perintah yang bisa diketik

1. `/status`: kondisi sekarang di CCTV 1 ruang makan.
   1. Jumlah orang di dalam.
   2. Meja terisi berapa dari berapa.
   3. Jumlah meja yang menunggu makanan.
   4. Mesin online atau offline (offline = tidak ada kabar dari mesin 5 menit).
2. `/tugas`: daftar meja yang sedang menunggu makanan, yang paling lama di atas.
   1. 🟠 = menunggu, belum terlambat.
   2. 🔴 = sudah menunggu 20 menit atau lebih.
3. `/rekap`: rekap hari ini sampai jam sekarang.
   1. Pengunjung hari ini dan hari yang sama minggu lalu, plus jam tersibuk.
   2. Pelanggan duduk (jumlah orang dan jumlah kunjungan meja).
   3. Berapa kali meja dipakai.
   4. Rata-rata waktu tunggu makanan.
   5. Meja yang paling sering dipakai.
4. `/meja 2`: riwayat meja 2 hari ini (jam duduk, lama tunggu makanan, jam pergi, jumlah orang).
5. `/bersih`: meja yang sudah terdeteksi dibersihkan hari ini (fitur R15, masih dikembangkan).
6. `/diam 30`: matikan pesan peringatan selama 30 menit (bisa 1 sampai 720 menit). Rekap harian tetap dikirim.
7. `/bantuan`: daftar perintah. Pesan yang tidak dikenal juga dijawab dengan daftar ini.

## 4. Pesan otomatis dari dashboard (teks)

1. **Makanan terlambat** (fitur R6, ruang makan)
   1. Dikirim saat sebuah meja sudah menunggu makanan **20 menit** (`RCIS_FOOD_LATE_MINUTES`).
   2. Contoh: "⚠️ meja_3: menunggu makanan 21 menit."
   3. Hanya **sekali per meja** selama meja itu masih menunggu. Kalau makanan datang lalu meja menunggu lagi, bisa dikirim lagi.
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

## 5. Pesan otomatis dari mesin CCTV (dengan foto)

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
4. **Piring menunggu diantar** (CCTV dapur, fitur D3, "uji coba")
   1. Dikirim saat piring di meja saji **belum diambil 5 menit** (`plate_late_minutes`).
   2. Sekali per piring.
   3. Di video demo dapur, wajan/panci kosong ikut terbaca piring, jadi pesan ini bisa salah.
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

## 6. Yang tidak dikirim bot

1. Tidak ada nama atau identitas orang. Bot hanya mengirim angka, nama meja, nama CCTV, dan jam.
2. Fitur yang masih "Sedang dikembangkan" tidak mengirim pesan dari dashboard.
3. Tidak ada pesan untuk jumlah pengunjung per jam atau per menit (cukup lewat `/rekap` dan rekap 22:30).

## 7. Cara menyalakan

1. Isi `TELEGRAM_TOKEN` dan `TELEGRAM_CHAT_ID` di `.env` utama.
2. Jalankan `bash scripts/uji.sh` (kamera) atau `bash scripts/uji.sh demo`. Bot ikut menyala otomatis.
3. Kirim `/bantuan` ke bot untuk mengecek bot sudah jalan.
4. Untuk uji tanpa Telegram, kosongkan keduanya di depan perintah: `TELEGRAM_TOKEN= TELEGRAM_CHAT_ID= bash scripts/uji.sh demo`.

## 8. Angka yang bisa diubah

1. `RCIS_FOOD_LATE_MINUTES` (bawaan 20): batas makanan terlambat.
2. `RCIS_NO_STAFF_MINUTES` (bawaan 5): batas tanpa pelayan.
3. `RCIS_OFFLINE_MINUTES` (bawaan 5): batas mesin offline.
4. `RCIS_OPEN_HOUR` dan `RCIS_CLOSE_HOUR` (bawaan 7 dan 22): jam buka untuk pesan offline. Samakan dengan `open_hour`/`close_hour` di `configs/detection.yaml`.
5. `RCIS_REPORT_AT` (bawaan 22:30): jam rekap harian.
6. Di `configs/detection.yaml` bagian analitik: `kitchen_empty_minutes` dan `plate_late_minutes` (bawaan 5 menit). Isi 0 untuk mematikan.
