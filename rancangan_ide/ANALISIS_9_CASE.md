# Analisis 9 case pengembangan RCIS (23 November 2026)

Dokumen ini berisi analisis saja. Belum ada yang diimplementasikan.

Setiap case dibahas dengan urutan yang sama:
1. Kondisi sekarang.
2. Masalah dan penyebabnya.
3. Solusi yang disarankan.
4. Model atau teknologi tambahan.
5. Data yang perlu disiapkan.
6. Tingkat kesulitan.

Urutan pengerjaan ada di bagian paling akhir.

## Fakta yang diukur dari sistem sekarang

Diukur pada 23 November dengan query baca-saja ke MySQL `rcis` dan pembacaan file video.

| Yang diukur | Hasil |
|---|---|
| Kunjungan di database `rcis` asli | 896 baris (19–23 Nov), semuanya dari demo atau uji coba |
| Kunjungan pelanggan dengan durasi < 30 detik | 470 dari 821 (57%) |
| Kunjungan tanpa estimasi usia | 815 dari 821 (99%) |
| Kunjungan tanpa estimasi jenis kelamin | 698 dari 821 (85%) |
| Data orang lewat pintu (`line_crossings`) | 0 baris, karena garis pintu belum pernah digambar |
| Durasi `uji_05` (video demo ruang makan) | 59 detik |
| Durasi `uji_13` (dapur) | 113 detik |
| Durasi `uji_15` (parkir) | 1677 detik (28 menit) |
| Durasi `uji_12` (ruang makan) | 594 detik (10 menit) |

Catatan: model usia baru dipasang tanggal 21 November. Sebagian kunjungan yang lebih lama memang tercatat sebelum model itu ada. Tetapi kunjungan sesudah 21 November juga hampir semuanya kosong.

---

## 1. Telegram: laporan kebersihan meja

### Kondisi sekarang

- Bot Telegram (Laravel, `TelegramBot.php`) hanya mengirim teks:
  - jawaban perintah `/status`, `/tugas`, dan lainnya;
  - peringatan makanan terlambat;
  - peringatan mesin offline;
  - rekap harian.
- Pengiriman foto hanya ada di mesin Python (`security.py`, `sendPhoto`). Dipakai untuk alert keamanan, dan wajah diburamkan dulu.
- Fitur R14 "meja dibersihkan" sudah ada, tetapi artinya berbeda. R14 mencatat kapan piring sisa hilang setelah tamu pergi. R14 tidak tahu jadwal, dan tidak mengenali gerakan membersihkan.
- Jam buka dan tutup hanya ada satu pasang (`open_hour` 8, `close_hour` 17). Belum ada konsep jadwal kebersihan.

### Masalah utama

Sistem harus bisa membedakan "pegawai membersihkan meja" dari "pegawai lewat di dekat meja". Deteksi orang biasa tidak bisa membedakan keduanya.

### Solusi: tiga lapis bukti

| Lapis | Syarat | Butuh apa | Keandalan |
|---|---|---|---|
| L1 Diam di meja | Satu orang berdiri di zona meja ≥ 20 detik berturut-turut (kotak badan menutupi meja ≥ 20%), di dalam jendela jadwal | Tidak ada model baru; logika zona meja sudah ada | Sedang. Lewat cepat tidak lolos, tetapi berdiri mengobrol di meja bisa lolos |
| L2 Gerakan tangan | Pergelangan tangan berada di atas permukaan meja dan bergerak bolak-balik selama ≥ 10 detik dari 20 detik itu | Model pose YOLO11n-pose (sudah terlatih COCO, tanpa training); hanya dijalankan selama jendela jadwal, dan hanya untuk orang di dekat meja | Baik. Ini yang membedakan mengelap dari sekadar berdiri |
| L3 Kondisi meja | Meja terlihat "kotor" di awal jendela dan "bersih" di akhir | Model `MODEL="meja"` (dirty/clean) di notebook Colab yang sudah ada, perlu training | Paling baik, tetapi butuh data |

Rekomendasi: mulai dari L1 + L2, lalu tambah L3 setelah ada data.

Ada satu kondisi yang sangat membantu. Sebelum restoran buka, semua orang di ruang makan pasti pegawai. Jadi pada jendela pagi tidak perlu membedakan tamu dan pelayan.

### Jadwal yang fleksibel

- Jadwal diatur dari dashboard dan disimpan di tabel baru `cleaning_schedules`. Isinya:
  - nomor CCTV;
  - nama jadwal, misalnya "Bersih pagi";
  - hari berlaku;
  - jam mulai dan jam batas;
  - syarat minimal, misalnya 80% meja atau meja tertentu.
- Restoran yang buka-tutup cukup punya satu jendela, misalnya 06:00–08:00.
- Restoran 24 jam bisa punya beberapa jendela, misalnya 05:00–06:00, 14:00–15:00, dan 22:00–23:00. Bisa juga memakai mode "setelah tiap tamu pergi", yaitu R14 yang sudah ada.
- Mesin Python membaca jadwal dari database, sama seperti membaca fitur per CCTV sekarang.

### Alur pesan Telegram

1. **Selama jendela:** setiap meja yang lolos L1 + L2 dicatat ke tabel baru `cleaning_events`. Isinya meja, jam mulai, jam selesai, dan path foto.
2. **Foto bukti:** satu frame diambil per meja, di tengah segmen dengan gerakan tangan paling jelas. Wajah diburamkan dengan `blur_faces` yang sudah ada. Foto beberapa meja digabung jadi satu gambar (maksimal 4).
3. **Saat syarat terpenuhi:** dikirim satu pesan, misalnya: "Bersih pagi selesai 07:12. Meja 1, 3, 4, 5 dibersihkan (4/5)", dengan foto gabungan.
4. **Saat jam batas lewat dan syarat belum terpenuhi:** dikirim pesan "Sampai 08:00 belum terdeteksi kegiatan membersihkan di meja 2 dan 6", dengan foto kondisi ruangan saat itu.
5. **Kamera mati atau gambar terlalu gelap** selama sebagian jendela: dikirim pesan "Tidak bisa dinilai: kamera mati 06:10–07:30". Ini sengaja bukan "pegawai tidak membersihkan".
6. **Perintah baru `/bersih`:** menampilkan status jendela hari ini.

### Cara menghindari laporan yang salah

- Lewat sebentar tidak dihitung, karena ada syarat diam ≥ 20 detik dan gerakan tangan ≥ 10 detik.
- Setiap meja dicatat sekali per jendela, jadi tidak ada pesan ganda.
- Kata yang dipakai adalah "belum terdeteksi", bukan "tidak dibersihkan". Kamera bisa saja tidak melihat.
- Pesan punya tombol "Sudah dicek manajer". Jawaban manajer dipakai untuk menyetel ambang.
- Sebelum dipakai sungguhan, sistem diuji dengan video:
  - 10 klip mengelap meja sungguhan;
  - 10 klip lewat atau berdiri saja.
  Targetnya: tidak ada klip "lewat" yang lolos, dan ≥ 8 dari 10 klip "mengelap" terdeteksi.

### Data yang perlu disiapkan

Rekaman kegiatan bersih-bersih pagi sebelum buka dari restoran asli, dengan sudut CCTV. Fajar bisa memasukkannya ke daftar video yang dicari.

### Kesulitan

Sedang.
- L1 + jadwal + pesan Telegram: sekitar 3 hari.
- L2 (pose): tambahan 2–3 hari.
- L3: setelah ada training.

---

## 2. Penyimpanan data, demo vs kamera, dan multi-CCTV

### Data disimpan di mana

| Data | Lokasi | Hilang saat restart? |
|---|---|---|
| Kunjungan, sesi meja, alert, piring dapur, kendaraan | MySQL XAMPP database `rcis` di Mac (`/Applications/XAMPP/xamppfiles/var/mysql`) | Tidak, tersimpan di disk |
| Status live (angka sekarang) | Tabel `live_status`, satu baris per CCTV, ditimpa tiap 5 detik | Ditimpa, bukan riwayat |
| Foto alert | `data/alerts/` (dihapus setelah 30 hari) | Tidak |
| Backup | `data/backups/` (`mysqldump` tiap jam, disimpan 14 hari, hanya oleh CCTV 1) | Tidak |
| Antrian saat MySQL mati | RAM mesin | Ya, jika mesin juga mati sebelum MySQL kembali |

Kunjungan disimpan 365 hari. Event lain disimpan 30 hari.

### Masalah

Sejak 19 November, mode demo menulis ke database **asli** `rcis`. Ini permintaan waktu itu, supaya data bisa dipantau. Akibatnya 896 kunjungan demo sekarang bercampur dengan data yang nanti datang dari kamera sungguhan. Laporan akan tercemar.

### Solusi data demo

- Demo memakai database terpisah, `rcis_demo`. `uji.sh demo` cukup mengganti nama database untuk mesin dan dashboard. Query tidak perlu diubah.
- Ditambah perintah "reset demo" untuk mengosongkan `rcis_demo`.
- Sebelum uji kamera asli, data demo di `rcis` dibersihkan. Langkah ini dibackup dulu dan perlu persetujuan karena menghapus data.

### Bedanya demo dan kamera asli

| | Demo | Kamera asli |
|---|---|---|
| Sumber | File MP4 dari disk (`--video ... --loop --realtime`) | `--rtsp`: membaca `RCIS_RTSP_URL` (`rtsp://user:pass@IP:554/...`) |
| Jalur | Tanpa jaringan | Langsung dari IP kamera lewat Wi-Fi/LAN yang sama dengan Mac, bukan lewat cloud EZVIZ/BARDI |
| Setelah frame didapat | Sama persis: deteksi, tracking, analitik, MySQL | Sama persis |

Jadi pengujian dengan kamera memang mengambil streaming langsung dari IP kamera.

### Multi-CCTV sekarang

- Satu proses mesin per kamera (`--camera N`).
- Alamat kamera di `.env`: `RCIS_RTSP_URL` untuk CCTV 1, `RCIS_RTSP_URL_N` untuk CCTV lain.
- Lokasi dan fitur di tabel `cameras`, diatur dari dashboard.
- Zona di `configs/zones_cctvN.yaml`.
- Status live di `live_status` baris N. Video di port 8000+N−1.
- Jumlah tab di dashboard diatur `RCIS_CAMERAS`.

### Kekurangan multi-CCTV

1. **Tabel data tidak punya kolom CCTV.** Ini berlaku untuk `visits`, `table_sessions`, `alerts`, `kitchen_plates`, `vehicle_crossings`, dan `line_crossings`. Sekarang masih aman karena hanya CCTV 1 yang menulis kunjungan, dan dapur/parkir menulis ke tabel masing-masing. Dua CCTV ruang makan akan tercampur.
2. **Kamera hanya dikenal lewat nomor.** Belum ada nama seperti "Ruang makan depan".
3. **Menambah kamera** berarti mengubah `.env` dan `RCIS_CAMERAS`, lalu menyalakan proses baru secara manual. Auto-start hanya untuk satu kamera.

### Solusi multi-CCTV

- Tabel `cameras` menjadi satu-satunya daftar kamera. Kolomnya:
  - `id` (A/B/C ditampilkan sebagai nama), `name`, `location`, `features`;
  - `rtsp_host`, `rtsp_path`, `enabled`.
- Password kamera tetap di `.env` (`RCIS_RTSP_URL_N`), tidak disimpan di database.
- Kolom `camera_id` ditambahkan ke semua tabel data. Migrasinya dibackup dulu, dan baris lama diisi 1.
- Skrip baru `scripts/run_all.sh` (bisa juga lewat launchd) menyalakan satu proses mesin untuk setiap kamera `enabled`. Proses yang mati dinyalakan ulang.
- Tab dashboard dibuat dari isi tabel `cameras`, bukan dari `RCIS_CAMERAS`.
- Hasilnya, menambah atau mengurangi kamera cukup dengan:
  1. tambah atau matikan satu baris di dashboard;
  2. tambah satu baris password di `.env`;
  3. gambar zona sekali.
  Tidak ada kode yang perlu diubah.
- Kapasitas: 3 CCTV sudah diukur (GPU 11%, CPU 73% dari 1 core). Untuk 4–5 kamera kemungkinan masih cukup, tetapi harus diukur dulu.

### Kesulitan

- Database demo terpisah: rendah, setengah hari.
- Daftar kamera + `camera_id` + `run_all`: sedang, 2–3 hari.

---

## 3. Akurasi penghitungan tamu

### Kondisi sekarang

- Angka "Pelanggan datang" di Laporan adalah jumlah baris `visits` dengan role customer (`StatsService.php` baris 53 dan 81).
- Satu baris `visits` sama dengan satu umur ID tracker: dari pertama terlihat sampai hilang lebih dari 5 detik.
- Jadi yang dihitung sebenarnya **jumlah potongan jejak (track), bukan jumlah orang**.
- Kode garis pintu (`doors`, tabel `line_crossings`) sudah ada, tetapi tidak pernah dipakai karena garisnya belum digambar.

### Kenapa angka demo terlalu tinggi

| Penyebab | Bukti | Dampak |
|---|---|---|
| Video 59 detik diulang | `uji.sh` baris 67: `--loop`; `uji_05` = 59 dtk | Orang yang sama dihitung lagi tiap putaran. Satu jam demo kira-kira 61 putaran |
| ID tracker putus lalu ganti | 57% kunjungan < 30 dtk. Di `uji_12`, orang di tepi gambar atau area gelap tidak terdeteksi di ±30% frame | Satu orang menjadi 2–5 kunjungan |
| Tidak ada konsep "masuk" | `line_crossings` = 0 | Orang lewat dan pelayan tanpa seragam ikut dihitung |
| Pelayan tanpa seragam | Model `waiter` dilatih untuk seragam | Pelayan dihitung sebagai tamu |

### Solusi yang disarankan

Urutannya dari dampak terbesar.

1. **Hitung di pintu, bukan dari umur ID.**
   - Pakai garis atau pita pintu dengan arah masuk/keluar.
   - Seseorang dihitung "masuk" hanya jika ID-nya bergerak dari sisi luar ke sisi dalam, lalu tetap di dalam ≥ 2 detik. Pita ini mencegah orang yang bolak-balik di garis terhitung dua kali.
   - Orang yang hanya lewat di luar tidak melintasi garis, jadi tidak terhitung.
   - Angka "Pelanggan datang" diganti menjadi jumlah "masuk" dikurangi staf.
   - `visits` tetap dipakai untuk lama tinggal.
   - Kodenya sebagian besar sudah ada.
2. **Posisi kamera pintu.**
   - Kamera tinggi yang menghadap ke bawah memperkecil orang yang saling menutupi.
   - Untuk rombongan yang rapat, lebih andal mendeteksi kepala daripada badan penuh. Kepala jarang tertutup dari atas. Pakai model kepala yang dilatih dataset CrowdHuman (cek lisensi).
   - Ini keputusan pemasangan kamera, bukan hanya kode.
3. **Tracker yang lebih tahan oklusi.**
   - Ganti ByteTrack dengan BoT-SORT + ReID (ada di Ultralytics). ReID mencocokkan penampilan pakaian, sehingga orang yang tertutup sebentar mendapat ID yang sama lagi.
   - Ditambah detektor orang khusus CCTV (`MODEL="orang"`, sudah direncanakan) untuk orang di tepi gambar atau area gelap.
4. **Keluar lalu masuk lagi.**
   - Ciri pakaian (embedding ReID) orang yang keluar disimpan di RAM selama 10–30 menit, tanpa nama, wajah, atau file.
   - Jika orang yang masuk cocok dengan orang yang baru keluar, ia tidak dihitung sebagai tamu baru.
   - **Perlu keputusan mentor.** Cara ini tidak tahu siapa orangnya, tetapi tetap mengenali orang yang sama selama beberapa menit. Ini lebih jauh dari Aturan 2 sekarang.
5. **Cek silang.**
   - Jumlah tamu duduk (`party_size` per sesi meja) dibandingkan dengan jumlah "masuk" di pintu.
   - Nanti juga dibandingkan dengan jumlah tamu di POS (case 9).
   - Selisih besar menjadi tanda ada yang salah.

### Validasi

- Ambil 30 menit rekaman asli. Dua orang menghitung tamu secara manual.
- Bandingkan dengan hitungan sistem. Targetnya selisih < 10%.
- Tanpa langkah ini, angka akurasi hanya dugaan.

### Kesulitan

- Hitung di pintu + ganti angka di dashboard: rendah–sedang, 1–2 hari. Butuh gambar pintu dari kamera asli.
- BoT-SORT/ReID: sedang.
- Model kepala dan kamera pintu: tergantung perangkat keras.

---

## 4. Demo hanya 59 detik lalu berulang

### Penyebab

Bukan bug pemutaran atau pengambilan data.

- File `data/videos/uji_05_anuj_sample.mp4` memang hanya 59 detik (diukur: 848x480, 25 FPS).
- `scripts/uji.sh` baris 67 memberi `--loop --realtime`. Setiap kali video habis, file diputar dari awal.
- Tracker tidak tahu bahwa video diulang, jadi orang yang sama mendapat ID baru dan kunjungan baru.
- Video dapur `uji_13` juga diulang tiap 113 detik. Video parkir (28 menit) tidak bermasalah.

### Solusi

1. **Video sumber yang panjang:** minimal 15–30 menit tanpa potongan (lihat case 8). Ini perbaikan utamanya.
2. **Demo diputar sekali secara bawaan.**
   - `--loop` tidak dipakai lagi oleh `uji.sh demo`.
   - Saat video habis, CCTV itu berhenti dan dashboard menulis "video selesai".
   - Mengulang tetap bisa dipilih, tetapi angka kunjungannya diberi tanda bahwa video diulang.
3. **Database `rcis_demo` terpisah** (case 2), supaya angka demo tidak pernah masuk ke laporan asli.

### Kesulitan

Rendah, setengah hari. Video baru mengikuti case 8.

---

## 5. Estimasi usia

### Kondisi sekarang

- Model `age_classifier.pt` melihat potongan badan, bukan wajah.
- Dilatih di PA-100K dengan 3 kelas: anak, dewasa, lansia.
- Hasil test: F1 anak 0,75, dewasa 0,82, lansia 0,13 (recall 7%).
- Hasil yang tampil sebagai "tidak diketahui" sebenarnya adalah status yang Anda sebut possible/impossible.

### Kenapa hampir semua "tidak diketahui" (99%)

1. **Syarat tinggi badan.** Orang yang tingginya kurang dari 25% tinggi gambar dilewati (`gender_min_height_ratio` 0.25). Kamera dipasang tinggi dan tamu duduk, jadi kebanyakan orang tidak pernah dinilai. Ini kemungkinan penyebab terbesar. Perlu diukur.
2. **Ambang keyakinan tinggi.** Batasnya 0,65, untuk model yang lemah pada lansia.
3. **Beda kondisi data.** PA-100K berisi pejalan kaki di luar ruangan yang berdiri, bukan tamu yang duduk di restoran.
4. **Batas dasar.** Usia dari badan saja memang lemah. Informasi usia terbanyak ada di wajah.

### Rentang usia yang disarankan

| Rentang | Usia | Bisa dibedakan dari CCTV? |
|---|---|---|
| Anak | < 13 | Cukup bisa (ukuran badan) |
| Remaja | 13–19 | Sulit; sering tertukar dengan dewasa muda |
| Dewasa muda | 20–35 | Sulit dipisah dari dewasa tanpa wajah |
| Dewasa | 36–59 | Sedang |
| Lansia | 60+ | Sedang jika wajah terlihat; lemah jika hanya badan |

Dashboard tetap menampilkan 5 rentang. Rentang yang tebakannya kurang yakin digabung ke kelompok yang lebih kasar: anak / dewasa / lansia. Persentase "tidak diketahui" selalu ditampilkan, supaya angkanya jujur.

### Pilihan teknis

| Opsi | Isi | Kelebihan | Risiko |
|---|---|---|---|
| A. Setel ulang syarat | Turunkan syarat tinggi badan ke ±12%, pilih potongan terbaik per track (paling besar, tidak tertutup), kalibrasi ambang per kelas | 1 hari, tanpa model baru | Lansia tetap lemah |
| B. MiVOLO | Model transformer yang menebak usia dari wajah + badan, dan tetap bisa dari badan saja jika wajah tertutup. Usia berupa angka, lalu dimasukkan ke 5 rentang | Akurasi terbaik di antara yang ditemukan; tidak perlu training dari nol | Model berat, jadi hanya 3 potongan terbaik per track. Memakai area wajah, hanya di RAM, tidak mengenali siapa (perlu OK mentor). **Lisensi belum dicek**, ada di halaman terpisah di repo |
| C. Training ulang dengan RAP v2 | Dataset pejalan kaki dengan kelompok usia sekitar <16 / 17–30 / 31–45 / 46–60 / 60+ (batas tepat perlu dicek di dokumen resmi) | Cocok dengan 5 rentang | Lisensi riset, harus minta akses; tidak boleh untuk produk dijual |
| D. Data sendiri | Label 1000–2000 potongan orang dari video restoran rekan ke 5 rentang. Dua orang melabeli, hanya label yang sama yang dipakai | Paling cocok dengan kondisi asli; juga menjadi data test | Butuh waktu label |

Rekomendasi:
1. Kerjakan A sekarang, lalu ukur lagi persentase "tidak diketahui".
2. Uji B secara offline pada video yang sudah ada.
3. Siapkan D sebagai data test.
4. Pilih model akhir berdasarkan F1 per kelas di data D. Targetnya F1 anak dan lansia ≥ 0,6.

### Konflik posisi kamera

Usia paling bisa ditebak di pintu masuk, karena wajah terlihat dari depan dengan kamera setinggi ±2,2–2,5 m. Ini berbeda dengan kamera atas yang terbaik untuk menghitung orang (case 3). Satu kamera pintu yang agak menyudut bisa menjadi kompromi.

### Kesulitan

Tinggi. A: 1 hari. B (prototipe offline): 2–3 hari. D: tergantung tim data.

---

## 6. Deteksi aktivitas dapur

### Kondisi sekarang

- Dapur memakai model ruang makan (`restaurant_detector`, kelas `plate_food`).
- Model itu dilatih dari foto ruang makan dari sudut pandang tamu.
- Piring di dapur terlihat berbeda: bertumpuk, dari atas, di bawah lampu pemanas, kadang di atas nampan logam. Karena perbedaan ini piring jarang terdeteksi.
- Notebook `MODEL="dapur"` sudah ada, tetapi belum pernah di-training.
- Catatan tim sebelumnya: "Kitchen jangan dulu". Data dapur memang prioritas belakangan.

### Objek yang perlu dideteksi

| Prioritas | Objek | Untuk fitur |
|---|---|---|
| 1 | Piring berisi makanan, mangkuk, nampan di meja saji | Piring menunggu diantar dan piring keluar per jam (D3/D4) |
| 1 | Orang (staf dapur) | Dapur kosong (D2), jumlah pegawai (D1) |
| 2 | Piring kosong | Membedakan piring siap saji dari piring bekas |
| 2 | Penutup kepala/hairnet, masker, sarung tangan, celemek | Kepatuhan kebersihan (fitur baru, mudah dijelaskan ke klien) |
| 3 | Api dan asap di luar kompor | Keselamatan |
| Tidak dulu | Pisau, bahan makanan, tahap memasak | Terlalu kecil atau nilainya belum jelas |

### Solusi

1. Buat **model dapur terpisah**, jangan menambah kelas ke model ruang makan. Kondisi gambar dapur terlalu berbeda.
2. Data utama dari video dapur rekan:
   - ambil 300–800 frame, satu tiap 2–5 detik, dari jam yang berbeda;
   - label di Roboflow. Model sekarang bisa membuat label awal, lalu dikoreksi manual.
3. Tambahan data dari Roboflow Universe: dataset piring/makanan, chef hat/hairnet/mask/gloves, dan fire/smoke. Lisensi dicek satu per satu.
4. Diuji pada video dapur yang **tidak** ikut training.

### Kesulitan

Sedang. Bagian yang paling lama adalah pelabelan.

---

## 7. Menyambungkan CCTV asli

### Cara kerja autentikasi

**EZVIZ (H8c):**
- Verification code adalah 6 huruf kapital. Kode yang sama dipakai sebagai password RTSP (user `admin`) dan sebagai kunci video encryption.
- Kode tidak harus dilihat langsung di kamera. Menurut FAQ EZVIZ, kode bisa dilihat di aplikasi EZVIZ:
  - **Pengaturan kamera > Device Info/About > Device QR Code / Verification Code**, hanya di HP yang dulu memasang kamera itu; atau
  - lewat ikon mata, lalu memasukkan kode OTP yang dikirim ke email/HP pemilik akun.
- Karena itu mentor (pemegang akun) bisa melihatnya dari HP. Tidak perlu naik ke kamera.
- Untuk kamera yang tersambung ke NVR seri X4/X5, kodenya bisa sama dengan password admin NVR (FAQ EZVIZ). Ini perlu dicek.
- Alamat RTSP: `rtsp://admin:KODE@IP:554/Streaming/Channels/102` (sub-stream, ringan) atau `/101` (main stream).
- Video Encryption ON:
  - banyak pengguna melaporkan RTSP pihak ketiga gagal saat encryption menyala;
  - kita tes dulu dalam keadaan ON;
  - jika gagal, minta encryption dimatikan hanya untuk kamera ini. Akibatnya, rekaman di cloud EZVIZ tidak lagi dienkripsi.
- Hasil uji sebelumnya di kantor: kamera menjawab `401`, artinya hanya kurang username dan password.

**BARDI:**
- Tidak memakai verification code.
- RTSP aktif lewat pengaturan ONVIF di aplikasi BARDI, dengan password ONVIF sendiri.
- IP sering berubah karena DHCP.

### Yang diminta ke mentor

1. Model kamera yang dipakai (EZVIZ H8c atau BARDI).
2. Verification code dari aplikasi EZVIZ (menu di atas).
3. IP kamera dari aplikasi (Device Info > Network) atau dari daftar perangkat di router. Minta juga IP tetap (DHCP reservation) supaya tidak berubah.
4. Nama Wi-Fi yang dipakai kamera. Mac harus tersambung ke Wi-Fi yang sama.
5. Izin mematikan Video Encryption jika tes dengan encryption ON gagal.

**Yang tidak perlu diminta:** password akun EZVIZ (cloud), password NVR, port forwarding, dan akses router.

### Langkah setelah data diterima (±30 menit)

1. Mac tersambung ke Wi-Fi kamera.
2. Cek port: `nc -z IP 554`.
3. Tes stream 102 dengan `ffprobe`.
4. Isi `RCIS_RTSP_URL` di `.env`.
5. Gambar pintu dan zona: `scripts/draw_zones.py`.
6. Jalankan `bash scripts/uji.sh`.

### Kesulitan

Rendah secara teknis. Sekarang hanya terhambat menunggu data akses.

---

## 8. Video demo pengganti

### Penilaian video sekarang

| Video | Masalah |
|---|---|
| `uji_05` (ruang makan) | 59 detik, resolusi rendah, diulang |
| `uji_12` (ruang makan) | 10 menit, tetapi gelap dan tamu jauh; skor deteksi 0,05–0,15 |
| `uji_13` (dapur) | 113 detik |
| `dapur_contoh` | Counter kafe, bukan dapur restoran |
| `uji_15` (parkir) | 28 menit, tetapi hanya motor dan 640x360; tidak ada mobil atau bus |

### Kriteria video baru

**Semua video:**
- sudut CCTV tetap (tinggi di sudut);
- bukan rekaman tangan atau vlog;
- tanpa potongan, time-lapse, atau efek;
- minimal 720p;
- cahaya cukup.

| Area | Durasi | Isi yang dicari | Jumlah objek ideal |
|---|---|---|---|
| Ruang makan | ≥ 15–30 menit | Meja dan kursi tertata, pelayan berseragam, makanan diantar, tamu datang dan pergi, pintu masuk terlihat | 6–15 meja, 5–25 orang |
| Dapur | ≥ 10 menit | Dapur komersial (meja stainless, area pass/meja saji, kompor, staf berseragam, piring keluar) | 2–6 staf, piring keluar tiap beberapa menit |
| Parkir | ≥ 15 menit | Parkiran restoran/hotel dari atas, slot terlihat, gerbang terlihat, campuran motor, mobil, dan bus | 5–30 kendaraan, minimal 3 jenis |

### Cara memilih (tahap implementasi)

1. Saya mencari kandidat di YouTube (rekaman CCTV asli), Pexels, dan Pixabay. Video Pexels/Pixabay lisensinya bebas, tetapi sering pendek dan sinematik.
2. Kandidat di-download hanya untuk uji internal.
3. Setiap kandidat diukur dengan skrip deteksi:
   - orang per frame;
   - meja yang dikenali;
   - jenis kendaraan yang muncul;
   - persentase frame tanpa deteksi.
4. Anda memilih dari hasil ukur tersebut.

Video dari rekan tetap menjadi uji yang sebenarnya. Video publik hanya untuk demo.

Catatan: saya **belum** mencari atau memeriksa video apa pun. Bagian ini masih rencana.

### Kesulitan

Rendah–sedang, 1–2 hari termasuk pengukuran.

---

## 9. Integrasi POS dengan CCTV

### Prinsip

- POS tahu **apa yang dipesan dan dibayar, dan kapan**.
- CCTV tahu **apa yang terjadi secara fisik**: tamu duduk, makanan tiba, meja ditinggal, piring keluar dari dapur.
- Keduanya digabung berdasarkan **waktu** dan **nomor meja**.

### Data dari POS yang dibutuhkan

| Data | Untuk |
|---|---|
| ID pesanan, nomor meja / jenis (dine-in, takeaway, online) | Menyambungkan ke meja CCTV |
| Waktu pesanan dibuat dan waktu dikirim ke dapur | Mulai menghitung waktu tunggu |
| Item: menu, kategori, jumlah | Waktu masak per menu |
| Waktu "siap" (jika POS punya layar dapur/KDS) | Waktu masak sebenarnya |
| Waktu bayar/tutup, jumlah tamu (cover), total | Perputaran meja, cek jumlah tamu |

### Cara menyambung

Tergantung merek POS. Ini harus ditanyakan ke mentor: Moka, Majoo, Pawoon, ESB, atau buatan sendiri?

1. **API atau webhook POS** (paling baik). POS mengirim data ke endpoint Laravel baru `/api/pos/orders` dengan token. Data disimpan di tabel baru `pos_orders` dan `pos_order_items`. Ketersediaan API tiap merek belum saya cek.
2. **Ekspor CSV** harian atau per jam, jika tidak ada API.
3. **Impor CSV manual** untuk uji coba awal.

### Syarat penting: nomor meja POS harus sama dengan meja CCTV

Meja sekarang dikenali otomatis dan diberi nama `meja_1`, `meja_2`, dan seterusnya. Nama itu bisa berubah jika meja dipindah.

Solusinya: meja tetap dikenali otomatis, tetapi admin memberi nomor POS ke meja yang terdeteksi di dashboard. Nomor itu disimpan berdasarkan posisi meja.

### Fitur yang realistis, urut dari nilai terbesar

1. **Tamu duduk tetapi belum memesan.** CCTV melihat tamu duduk, tetapi tidak ada pesanan POS untuk meja itu setelah X menit. Telegram mengirim "Meja 5 belum dilayani 7 menit". Ini yang paling mudah dan paling berguna.
2. **Waktu tunggu sejak pesan.** Selisih antara waktu pesanan di POS dan waktu makanan tiba yang dilihat CCTV. Lebih tepat daripada sekarang, yang menghitung dari waktu tamu duduk.
3. **Perputaran meja dan pendapatan per jam-meja.** Total pembayaran POS dibagi lama meja terisi menurut CCTV. Jumlah tamu di POS juga mengecek hitungan CCTV (case 3).
4. **Hambatan dapur.**
   - Antrian pesanan dari POS dibandingkan dengan piring keluar per 15 menit dari CCTV, sehingga terlihat jam-jam saat dapur kewalahan.
   - Waktu masak per menu dihitung dari median data waktu "siap" di KDS. Batas "terlambat" diambil dari data itu sendiri (persentil 90), bukan angka tetap seperti 20–30 menit.
5. **Perkiraan siap untuk tamu.** Median waktu masak menu itu ditambah panjang antrian sekarang, ditampilkan sebagai rentang, misalnya "15–25 menit". Ini perhitungan statistik, bukan AI yang menonton proses memasak.

### Yang tidak realistis sekarang

- **Mengenali masakan dari CCTV** dan mencocokkan satu piring di meja saji ke satu pesanan. Yang bisa dipercaya hanya angka total.
- **Membaca tahap memasak per pesanan** (persiapan, memasak, penyajian). Butuh banyak data berlabel per tahap, dan dapur sering mengerjakan banyak pesanan bersamaan.
- **Produktivitas per pegawai.** Ini butuh mengenali individu, jadi melanggar Aturan 2 privasi. Juga tidak adil, karena pegawai yang tidak terlihat bisa saja sedang bekerja di luar pandangan kamera.

Gantinya adalah ukuran tingkat proses: antrian, waktu masak per menu, dan jam sibuk. Laporan berbunyi "pesanan meja 4 terlambat 12 menit dari biasanya, antrian dapur 9 pesanan", bukan "pegawai X lambat". Jika POS tidak punya pesanan, dapur yang kosong (D2) juga tidak dianggap masalah.

### Kesulitan

Tinggi, dan tergantung akses ke POS. Dikerjakan setelah fondasi CCTV stabil.

---

## Keputusan yang perlu dari Anda / mentor

Jawaban user 23 Nov:
- Nomor 2 (area wajah untuk usia, hanya di RAM): **boleh**. Lisensi MiVOLO tetap dicek dulu.
- Nomor 3 (kamera pintu) dan nomor 4 (POS): belum tahu.
- Nomor 5: **sudah dikerjakan**. Data uji di `rcis` dihapus; `cameras` dan `users` tetap. Backup: `data/backups/rcis_sebelum_hapus_data_uji_2026-11-23.sql`. Foto alert uji dipindah ke `data/backups/alerts_uji_2026-11-23/`.
- Nomor 1: belum dijawab (user minta penjelasan dulu).

1. Boleh memakai pengenalan ulang ciri pakaian di RAM selama 10–30 menit untuk mencegah hitung ganda (case 3)?
2. Boleh memakai area wajah, hanya di RAM, untuk estimasi usia dengan MiVOLO (case 5)? Lisensi MiVOLO dicek dulu.
3. Apakah ada kamera khusus pintu masuk, dan di posisi mana (case 3 dan 5)?
4. POS apa yang dipakai, dan apakah ada API (case 9)?
5. Boleh membersihkan data demo dari `rcis` asli, dengan backup dulu (case 2)?

## Data yang perlu disiapkan tim (Fajar)

| Data | Untuk case |
|---|---|
| Rekaman ruang makan ≥ 30 menit, sudut CCTV, saat ramai dan sepi | 3, 5, 8 |
| Rekaman pintu masuk (tamu masuk/keluar, rombongan) | 3, 5 |
| Rekaman bersih-bersih meja sebelum buka + rekaman pegawai lewat saja | 1 |
| Rekaman dapur dengan meja saji terlihat | 6 |
| Rekaman parkir dengan motor, mobil, dan bus | 8 |
| Contoh ekspor data POS (1 hari, tanpa data pribadi pelanggan) | 9 |

## Status pengerjaan (23 Nov malam)

| Urutan | Status |
|---|---|
| 1 Demo sekali putar + `rcis_demo` | Selesai |
| 2 CCTV asli | Menunggu data dari mentor |
| 3 Daftar kamera + `camera_id` + `run_engine.sh` | Selesai |
| 4 Hitung di pintu | Kode selesai; perlu garis pintu dari kamera asli + uji hitung manual |
| 5 Video demo baru | Belum |
| 6 Usia | Opsi A selesai (batas 0,12); MiVOLO belum diuji (kode Apache-2.0, lisensi bobot tidak dicantumkan) |
| 7 Bersih meja R15 | Selesai (L1 + L2); perlu rekaman bersih-bersih asli untuk kalibrasi |
| 8 Model dapur | Menunggu video dapur + training Colab |
| 9 POS | Menunggu info merek POS |

## Urutan pengerjaan yang disarankan

| Urutan | Pekerjaan | Case | Alasan | Perkiraan |
|---|---|---|---|---|
| 1 | Demo diputar sekali + database `rcis_demo` + bersihkan `rcis` | 4, 2 | Semua pengukuran berikutnya baru bisa dipercaya setelah data demo tidak bercampur | ½–1 hari |
| 2 | Minta data akses CCTV ke mentor, lalu sambungkan | 7 | Bisa jalan paralel; tanpa kamera asli semua fitur hanya teruji di video | Menunggu mentor, lalu ±30 menit |
| 3 | Daftar kamera + `camera_id` + `run_all.sh` | 2 | Wajib sebelum CCTV kedua dan ketiga dipasang | 2–3 hari |
| 4 | Hitung tamu di pintu + uji hitungan manual 30 menit | 3 | Angka utama dashboard, sekarang yang paling tidak akurat | 1–2 hari + uji |
| 5 | Cari dan ukur video demo baru | 8 | Demo menjadi realistis; bisa paralel dengan urutan 4 | 1–2 hari |
| 6 | Usia opsi A, lalu prototipe MiVOLO offline | 5 | Kebutuhan klien; A cepat, B memberi gambaran batas akurasi | 1 + 3 hari |
| 7 | Laporan kebersihan L1 + L2 via Telegram | 1 | Fitur baru bernilai tinggi; butuh rekaman bersih-bersih asli | 5–6 hari |
| 8 | Model dapur | 6 | Setelah video dapur rekan ada (sesuai keputusan tim "dapur belakangan") | Tergantung pelabelan |
| 9 | POS: tamu duduk belum memesan, lalu tunggu sejak pesan | 9 | Paling bernilai, tetapi tergantung akses POS | Setelah info POS |

## Sumber yang dipakai

- [EZVIZ: Where to find the device verification code](https://support.ezviz.com/faq/article/Where-to-find-the-EZVIZ-device-verification-code)
- [EZVIZ: Lost verification code](https://support.ezviz.com/faq/article/What-should-I-do-if-I-have-lost-my-EZVIZ-device-verification-code)
- [MiVOLO (GitHub)](https://github.com/WildChlamydia/MiVOLO) dan [paper arXiv 2307.04616](https://arxiv.org/abs/2307.04616v1)
- [RAP dataset paper](https://arxiv.org/pdf/1603.07054)
