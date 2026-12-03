# Notulen: video dan data yang perlu dicari

Catatan untuk rekan yang mencari video CCTV dan data. Diperbarui 29 November 2026. Kode fitur (R1, D3, P2, ...) ada di `FITUR.md`.

---

## Prioritas 29 November 2026: data untuk fitur ruang makan yang masih terkunci

Ringkasan: semua fitur di bawah sudah ada kodenya, tapi belum ditampilkan di dashboard karena belum terbukti 80% benar. Yang kurang adalah data, bukan kode.

1. **R1 tamu lewat pintu, kolom Masuk/Keluar di log per jam**: Kamera A5 tidak memperlihatkan satu pintu yang jelas
   1. Yang dibutuhkan (detail di bawah): D1 letak tangga + D2 hitungan manual
2. **R28 jenis kelamin dan usia**: Diuji 150 orang: hanya 36% ditebak, pria sering dikira wanita, anak 0 dari 7 dikenali
   1. Yang dibutuhkan (detail di bawah): D3 foto orang dari sudut CCTV
3. **R6 waktu tunggu makanan**: Piring yang dibawa pelayan tidak terdeteksi
   1. Yang dibutuhkan (detail di bawah): Bagian A (27 Nov) + D4 catatan pesanan
4. **R14 meja dibersihkan**: Piring sisa jarang terdeteksi
   1. Yang dibutuhkan (detail di bawah): Bagian A (27 Nov, piring sisa) + D4
5. **R19 tanpa pelayan (5 menit), R13 tamu belum disapa**: Tamu masih bisa dikira pelayan
   1. Yang dibutuhkan (detail di bawah): Bagian B (27 Nov) + D2 daftar peran
6. **R15 bukti bersih-bersih per jadwal**: Belum ada rekaman saat jam bersih-bersih
   1. Yang dibutuhkan (detail di bawah): D5 rekaman pagi

### D1. Letak tangga / pintu kamera A5 (dari Fajar)

Jejak 1.025 orang di klip 12 Juli muncul dan hilang di 4 tempat: belakang bar, lengkung kanan atas, bukaan teras kanan, dan tepi bawah gambar.
1. Tanya: tangga naik ke lantai 2 ada di sisi mana di gambar kamera A5 (kiri bawah, kanan bawah, atau di luar gambar)?
2. Tanya: lengkung kanan atas menuju ke mana (dapur, ruang lain, atau pintu)? Teras kanan bisa dimasuki dari luar atau tidak?
3. Setelah dijawab, garis pintu digambar sekali dan R1 diuji.

### D2. Hitungan manual untuk uji (dari klip 12 Juli, boleh dikerjakan siapa saja)

1. 30 menit rekaman: catat setiap orang yang naik/turun tangga (jam, arah, tamu atau pelayan). Dipakai untuk menguji R1.
2. Di 30 menit yang sama: catat jam-jam saat tidak ada pelayan sama sekali di area meja (barista di belakang bar tidak dihitung). Dipakai untuk menguji R19.

### D3. Foto orang untuk jenis kelamin dan usia (R28)

Hasil uji 28 November (150 orang, klip 12 Juli 12:00–13:17, dilabeli manual tanpa melihat tebakan mesin):
1. Jenis kelamin: ditebak 43 dari 118 (36%); benar 36 dari 43 (84%, rentang 70–92%). Dari 13 pria yang ditebak, 6 dikira wanita.
2. Usia: ditebak 67 dari 128 (52%); benar 59 dari 67 (88%), tapi anak 0 dari 7 dikenali.
3. Data publik yang punya kelas anak (PA-100K) sudah dipakai. Masalahnya sudut kamera: CCTV melihat dari atas dan jauh.

Yang dibutuhkan:
1. ±600 potongan foto orang dari kamera A5 dan A16, **hari selain 12 Juli** (12 Juli khusus uji), siang dan malam.
2. Minimal 60 anak dan jumlah pria kira-kira sama dengan wanita.
3. Label tiap foto: pria / wanita / tidak jelas, dan anak / dewasa. Claude bisa membuat halaman label yang sama seperti uji 28 November.
4. **Izin:** foto disimpan sampai training selesai, wajah terlihat, jadi hanya di Mac tim dan Roboflow private. Perlu persetujuan user sebelum dibuat.
5. Training sekali di Colab (PA-100K + foto sendiri), lalu diuji ulang dengan 150 orang yang sama dari 12 Juli.

### D4. Catatan pesanan restoran (untuk R6 dan R14)

Untuk 20–30 pesanan di hari yang rekamannya ada, catat:
1. Nomor meja, jumlah orang, jam pesan, jam makanan pertama sampai di meja.
2. Jam tamu pergi dan jam meja selesai dibersihkan (piring diangkat).
3. Kalau kasir/POS sudah mencatat jam pesan, cukup ekspor datanya.

### D5. Rekaman jam bersih-bersih (R15)

1. Rekaman kamera A5 atau A16 di jam bersih-bersih pagi (misalnya 07:30–08:30), saat meja dilap. Minimal 2 hari.
2. Kalau belum ada: video simulasi di kantor (meja dilap 1–2 menit dari sudut kamera yang mirip), cukup untuk menguji aturannya dulu.
3. Pesan Telegram yang akan dikirim: "selesai" sekali saat cukup meja terdeteksi dibersihkan, atau "belum terdeteksi" di jam batas (+ catatan bila kamera mati sebagian waktu).

---

## Prioritas 27 November 2026: makanan dan pelayan di ruang makan

Sejak 27 November, dashboard hanya menampilkan fitur yang diperkirakan 80–100% benar. Fitur lain tetap terlihat di daftar centang dengan tanda "Sedang dikembangkan". Dua fitur penting tertahan karena datanya kurang.

### A. Makanan (R6 waktu tunggu makanan, R14 meja dibersihkan)

Masalah sekarang, diukur di rekaman Baba Bistro 12 Juli:
1. Piring yang **sedang dibawa pelayan** hampir tidak pernah terdeteksi, karena data training hanya berisi piring yang sudah diam di meja.
2. Piring di meja sering terdeteksi dengan skor rendah: 220 dari 898 piring skornya 0,15–0,35.
3. Piring yang tertutup tangan atau badan tamu hilang-muncul.

Yang dibutuhkan dari rekaman Baba Bistro (Drive `CCTV_BabaBistro`):

1. **Piring berisi makanan di meja, berbagai jenis (piring, mangkuk, nampan), ramai dan sepi**: 200–300 frame
   1. Label: `plate_food`
2. **Pelayan **sedang membawa** piring ke meja**: 100–150 frame
   1. Label: `plate_food` (piringnya) + `waiter`
3. **Piring tertutup sebagian oleh tangan atau gelas**: 50–100 frame
   1. Label: `plate_food` (bagian yang terlihat saja)
4. **Piring sisa setelah tamu pergi, sebelum diangkat**: 50 frame
   1. Label: `plate_food`

Syarat:
1. Ambil dari **hari selain 12 Juli**. Klip 12 Juli khusus untuk uji, tidak boleh ikut training.
2. Ambil dari kedua kamera (A5 dan A16), dari jam makan siang dan malam. Malam penting karena cahayanya berbeda.
3. Satu frame per 2–5 detik, supaya tidak banyak frame yang mirip. Skrip `scripts/sample_frames.py FOLDER --prelabel` membuat label awal dari model sekarang, lalu dikoreksi manual di Roboflow.
4. Gelas atau minuman saja tidak dilabeli `plate_food`.

**Bisakah memakai dataset online?** Bisa, tapi hanya sebagai tambahan, tidak bisa menggantikan rekaman sendiri:
1. [Restaurant Tables](https://universe.roboflow.com/insper-erh3j/restaurant-tables-ymr9k) (CC BY 4.0) sudah dipakai, isinya ±2.049 piring berisi makanan.
2. [dishes-detection](https://universe.roboflow.com/bukovel/dishes-detection-cdk9n) (CC BY 4.0): piring kantin difoto dari atas. Bisa ditambahkan, tapi sudutnya jauh berbeda dari CCTV.
3. [restuarant_item_detection](https://universe.roboflow.com/dineflowmonitor/restuarant_item_detection-nzq7x): ada watermark foto stok, lisensinya diragukan. Jangan dipakai.
4. Kebanyakan foto makanan online diambil dari dekat atau tegak lurus dari atas. CCTV melihat dari jauh dan miring. Tanpa rekaman sendiri, model tetap lemah di kamera restoran.
5. Belum ditemukan dataset publik berisi **piring yang sedang dibawa pelayan** dari sudut CCTV. Bagian ini harus dari rekaman sendiri.

### B. Pelayan (tamu dikira pelayan)

Diuji di 8 klip pertama 12 Juli: tamu berbaju putih yang duduk, dan tamu bergaun panjang di dekat bar, sempat ditandai PELAYAN.

Yang dibutuhkan:
1. 100–200 frame dari hari selain 12 Juli yang berisi **tamu berbaju mirip seragam**: kaos/kemeja putih, gaun panjang, baju biru.
2. Di frame itu, hanya pelayan asli yang dilabeli `waiter`. Tamunya **tidak** dilabeli. Ini disebut contoh negatif: model belajar bahwa baju putih saja belum tentu pelayan.
3. Tetap sertakan pelayan asli dari depan, samping, dan belakang, termasuk yang memakai polo biru.

### C. Data uji (untuk angka 80% di laporan)

1. 20–30 kunjungan meja dari klip 12 Juli. Untuk tiap meja, catat manual jam duduk, jam makanan datang, dan jam pergi.
2. Daftar orang di klip uji beserta perannya: pelayan atau tamu.
3. Cara menghitung akurasinya ada di bagian metode uji laporan (presisi/recall, interval Wilson, Cohen's Kappa).

---

## 0. Data untuk fitur versi 1 (untuk tim data)

Daftar fitur dan statusnya ada di `FITUR.md`. Untuk tiap lokasi: benda yang harus dikenali model, dan apakah datanya sudah ada.

### Ruang makan

1. Orang: sudah ada (model YOLO bawaan). Tidak perlu dicari.
2. Meja: sudah ada model, tapi di CCTV asli baru separuh meja terbaca. Cari video ruang makan 1 jam, nanti sebagian frame-nya diberi label meja.
3. Piring berisi makanan: sudah ada model. Video yang sama dipakai untuk uji.
4. Pelayan: sudah ada model untuk pelayan berseragam. Pelayan tanpa seragam memakai zona area staf (tanpa data).
5. Jenis kelamin: sudah ada model (akurasi 81%). Perlu video untuk uji di kamera.
6. Kelompok usia (anak, dewasa, lansia): dataset sudah ditemukan (PA-100K lengkap + children-detector), notebook `colab/train_age_classifier.ipynb`. Detail di `DATA_TRAINING.md`. Lisensi PA-100K untuk produk dijual masih perlu dicek. Kelas "muda" tetap perlu label sendiri dari video restoran.

### Dapur

1. Orang (pegawai): sudah ada. Cukup video seluruh area dapur, 30 menit.
2. Piring berisi makanan di meja saji, dilihat dari atas: **perlu dicari atau direkam.** Data publik yang cocok belum ada (bagian 8).
3. Wajan dan panci: **tidak perlu untuk versi 1.** Baru dibutuhkan kalau nanti ada fitur "kompor sedang dipakai".

### Parkiran

1. Mobil, motor, truk: YOLO bawaan melewatkan motor yang parkir rapat (diuji 20 Nov). Dataset CCTV parkiran Indonesia sudah ditemukan, notebook `MODEL = "parkir"` (lihat `DATA_TRAINING.md`).
2. Video parkiran restoran 1 jam, kalau bisa banyak motor: **perlu dicari**, untuk menguji hitungan.
3. Slot parkir: tidak perlu dataset. Slot digambar sekali saat pemasangan.

---

## 1. Ringkasan yang dicari

1. Ruang makan: 1 video 1 jam saat ramai, ditambah 4 video pendek (10–15 menit).
2. Dapur: 1 video meja saji 30 menit, 1 video seluruh dapur 30 menit, ditambah 3 video pilihan.
3. Parkiran: 1 video 1 jam saat ramai, ditambah 1 video malam 30 menit.
4. Foto berlabel untuk training dapur: 300–500 foto meja saji.

Kirim dulu video yang bertanda prioritas.

---

## 2. Syarat semua video

1. Rekaman CCTV asli. Bukan buatan AI, bukan vlog, bukan video promosi.
2. Kamera diam di posisi tinggi (pojok langit-langit), menghadap ke bawah atau miring.
3. Satu rekaman utuh, tanpa potongan atau edit.
4. Resolusi minimal 720p (1280×720). 1080p lebih baik. Video 480p yang sudah dicoba hanya membaca separuh meja.
5. Format MP4.
6. Cahaya cukup. Kalau ada, kirim rekaman siang dan malam.
7. Rekam saat ramai: makan siang (11.00–14.00) atau makan malam (18.00–20.00).
8. Video 1 jam 1080p sekitar 1–3 GB. Kirim lewat Google Drive, bukan WhatsApp.

---

## 3. Izin dan privasi

1. Rekaman dari restoran harus seizin pemiliknya.
2. Wajah tamu dan staf terlihat. Jangan diunggah ke grup publik atau media sosial.
3. Kirim lewat link Google Drive yang tidak publik (hanya untuk email tim).
4. Video hanya dipakai untuk uji, lalu dihapus setelah selesai.
5. Video dari YouTube hanya untuk simulasi internal. Catat link sumbernya.
6. Foto dapur untuk training diunggah ke Roboflow (layanan luar). Minta izin pemilik restoran dulu.

---

## 4. Ruang makan

1. Prioritas: ruang makan saat ramai
   1. Durasi: 1 jam tanpa putus (minimal 30 menit).
   2. Sudut: pojok langit-langit, pintu masuk dan minimal 4 meja terlihat jelas.
   3. Harus terlihat: tamu datang, duduk, makanan datang, makan, lalu pergi.
   4. Untuk fitur: R1–R10.
2. Prioritas: setelah tamu pergi
   1. Durasi: 10–15 menit (boleh sudah termasuk dalam video 1 jam).
   2. Harus terlihat: piring kotor masih di meja, lalu staf datang membersihkan.
   3. Untuk fitur: R14.
3. Tamu duduk lalu pelayan menghampiri
   1. Durasi: biasanya sudah ada di video 1 jam.
   2. Harus terlihat: tamu duduk, lalu pelayan datang membawa menu atau mencatat pesanan.
   3. Untuk fitur: R13.
4. Pagi sebelum buka
   1. Durasi: 15 menit.
   2. Harus terlihat: staf menata dan membersihkan meja.
   3. Untuk fitur: R15.
5. Restoran penuh
   1. Durasi: 15 menit.
   2. Harus terlihat: semua meja terisi, tamu menunggu di dekat pintu.
   3. Untuk fitur: R16, R18.
6. Antrean kasir
   1. Durasi: 15 menit.
   2. Sudut: antrean di depan kasir terlihat dari samping atau atas.
   3. Untuk fitur: R21.

---

## 5. Dapur

Area masak sering tertutup badan pegawai. Karena itu yang utama adalah meja saji (pass) dilihat dari atas. Video sudut lain tetap dicari, siapa tahu bisa dipakai.

1. Prioritas: meja saji dari atas
   1. Durasi: 30 menit saat ramai.
   2. Sudut: kamera tepat di atas meja saji, menghadap lurus ke bawah.
   3. Harus terlihat: piring siap diletakkan, lalu diambil pelayan.
   4. Untuk fitur: D3, D4, D5, dan bahan training.
2. Prioritas: seluruh area dapur
   1. Durasi: 30 menit saat ramai.
   2. Sudut: pojok langit-langit, sebanyak mungkin area dapur terlihat.
   3. Harus terlihat: pegawai bekerja. Boleh saling menutupi.
   4. Untuk fitur: D1, D2.
3. Pilihan: jendela saji dilihat dari ruang makan
   1. Durasi: 30 menit.
   2. Sudut: dari sisi ruang makan, menghadap jendela atau meja saji.
   3. Dipakai kalau tidak ada kamera di atas meja saji.
   4. Untuk fitur: D3, D4, D5.
4. Pilihan: area masak
   1. Durasi: 30 menit.
   2. Sudut: di atas kompor kalau bisa.
   3. Untuk dicoba saja. Mungkin tidak bisa dipakai karena tertutup.
5. Pilihan: area cuci piring
   1. Durasi: 15 menit.
   2. Harus terlihat: piring kotor menumpuk lalu dicuci.
   3. Untuk fitur: D6.
6. Pilihan: asap dari kompor
   1. Durasi: beberapa menit saja.
   2. Untuk fitur: D9 (prioritas rendah).

Video dapur dari YouTube jarang punya sudut dari atas meja saji. Rekaman dari restoran klien kemungkinan lebih cocok.

---

## 6. Parkiran

1. Prioritas: parkiran saat ramai
   1. Durasi: 1 jam.
   2. Sudut: tinggi, jalan masuk dan slot parkir terlihat.
   3. Harus terlihat: mobil dan motor masuk, parkir, lalu keluar.
   4. Untuk fitur: P1–P6.
2. Malam setelah tutup
   1. Durasi: 30 menit.
   2. Untuk fitur: P7.
3. Pilihan: saat hujan atau gelap
   1. Durasi: 15 menit.
   2. Untuk menguji batas kamera.
4. Plat nomor boleh terlihat, tapi tidak dibaca dan tidak disimpan.

---

## 7. Foto untuk training

1. Dapur, piring di meja saji (D3–D5)
   1. Jumlah: 300–500 foto, diambil dari video dapur no. 1, satu foto tiap 3–5 detik.
   2. Label: kotak `plate_food` di Roboflow.
2. Dapur, piring kotor (D6)
   1. Jumlah: 200–300 foto area cuci.
   2. Label: `dirty_plates`.
3. Ruang makan: tidak perlu training baru. Model sekarang sudah mengenali meja, piring berisi makanan, dan pelayan.
4. Parkiran: tidak perlu training.
5. Training hanya di Colab atau Kaggle, dijalankan user. Tidak di Mac.

---

## 8. Dataset publik yang sudah dicek (20 November 2026)

Dataset usia dan parkiran, plus video YouTube untuk uji, ada di `DATA_TRAINING.md`.

Dicek lewat API Roboflow (jumlah gambar, kelas, lisensi) dan dengan melihat 2 contoh gambar per dataset. Lisensi CC BY 4.0 wajib mencantumkan sumber. Dataset ini hanya tambahan: rekaman dari lokasi sendiri tetap dibutuhkan, karena sudut dan cahaya tiap restoran berbeda.

### Dipakai

1. Meja kotor untuk R14: [table-detection-gomjy](https://universe.roboflow.com/varun-qlsfy/table-detection-gomjy)
   1. 1711 gambar, CC BY 4.0.
   2. CCTV asli restoran, dari atas dan miring.
   3. Kelas: `occupied` 4211, `unoccupied-clean` 4896, `unoccupied-dirty` 1105.
   4. Paling cocok dari semua yang dicek.
2. Piring dilihat dari atas untuk D3–D5: [dishes-detection](https://universe.roboflow.com/bukovel/dishes-detection-cdk9n)
   1. 513 gambar, CC BY 4.0.
   2. Nampan kantin difoto tegak lurus dari atas, jaraknya lebih dekat dari CCTV.
   3. Kelas: `plate` 482, `salad-bowl`, `soup-bowl`, `cup`, `bread`.
   4. Dipakai sebagai tambahan. Tetap perlu foto meja saji sendiri.
3. Gambar CCTV dapur untuk D1–D2: [violations](https://universe.roboflow.com/tru-kitchen/violations-yftqf) dan [Kitchen_Annotation_C5](https://universe.roboflow.com/project1-b4nka/kitchen_annotation_c5)
   1. 141 dan 50 gambar, CC BY 4.0.
   2. CCTV asli dapur restoran, dari pojok atas.
   3. Untuk menguji hitung pegawai di dapur (D1, D2) sebelum ada video sendiri. Tidak perlu training, karena model orang sudah ada.
4. Api dan asap untuk D9: [KitchenFire](https://universe.roboflow.com/compvision-bfglv/kitchenfire-lqkel)
   1. 1177 gambar, CC BY 4.0.
   2. Kelas: `fire` 3698, `smoke` 1087. Sebagian gambar dari dapur.

### Hati-hati

1. [restuarant_item_detection](https://universe.roboflow.com/dineflowmonitor/restuarant_item_detection-nzq7x)
   1. 3088 gambar, CC BY 4.0, kelas `plate of food`, `waiter`, `glass`, `cup`.
   2. Banyak foto stok dengan watermark (alamy). Lisensinya diragukan, jadi jangan dipakai untuk produk yang dijual.

### Ditolak

1. [dishware](https://universe.roboflow.com/facescan-x5mjo/dishware-cnyhg): foto produk dan foto meja kerja, bukan sudut CCTV.
2. [dirty-plate](https://universe.roboflow.com/project-ca838/dirty-plate): foto dekat hitam-putih satu piring, 90 gambar.
3. [dishwasher-status](https://universe.roboflow.com/provisioning/dishwasher-status): kelas `Dirty-Dishes` berisi 0 label.
4. [RestoInsight-Detection](https://universe.roboflow.com/cctv-ql3ww/restoinsight-detection): potongan film, bukan CCTV.
5. [restaurant-objects](https://universe.roboflow.com/datalytica-tech/restaurant-objects): foto produk.
6. [foh-table-detection](https://universe.roboflow.com/yerramsetti-laahir/foh-table-detection): 137 gambar, semuanya tercatat belum dilabeli.

### Belum ada data publik yang cocok

1. Piring di meja saji (pass) dilihat CCTV dari atas (D3–D5). Harus direkam sendiri.
2. Piring kotor menumpuk di area cuci (D6). Harus direkam sendiri.
3. Gelas atau minuman di bar coffee shop dari sudut CCTV (R22). Coba kelas `cup` COCO dulu.

---

## 9. Cara mengirim

1. Nama file: `resto-<kode>_<ruangmakan|dapur|parkiran|kasir>_<tanggal>_<jam>.mp4`
   1. Contoh: `resto-A_parkiran_2026-11-20_1200.mp4`
2. Catatan per video:
   1. kode fitur yang terlihat
   2. jam rekaman
   3. posisi kamera (contoh: pojok kanan atas, menghadap pintu)
   4. sumber (restoran mana, atau link YouTube)
3. Cek sebelum kirim:
   1. [ ] CCTV asli, kamera diam, tanpa potongan
   2. [ ] Minimal 720p, durasi sesuai daftar di atas
   3. [ ] Sudah ada izin pemilik restoran
   4. [ ] Nama file dan catatan sudah diisi
   5. [ ] Dikirim lewat link tidak publik
