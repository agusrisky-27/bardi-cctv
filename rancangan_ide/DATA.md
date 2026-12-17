# Data: yang dicari tim dan yang sudah siap

Satu file untuk semua urusan data (6 Desember 2026: gabungan `NOTULEN.md` dan `DATA_TRAINING.md`). Kode fitur (R1, D1, P2, ...) ada di `FITUR.md`.

1. Bagian 1: video dan data yang perlu dicari tim data (dulu `NOTULEN.md`, diperbarui 29 November 2026).
2. Bagian 2: dataset siap training dan video YouTube untuk uji (dulu `DATA_TRAINING.md`, dicek 20 November 2026). Dataset dicek lewat API Roboflow/Kaggle (jumlah gambar, kelas, lisensi) dan dengan melihat 3 contoh gambar per dataset. Video YouTube dicek dari 3 frame (25%, 50%, 75% durasi) supaya ketahuan ada kotak tracking/overlay atau tidak. Daftar dataset lama (meja, piring) ada di bagian 1 nomor 8.

---

## 1. Video dan data yang perlu dicari

### Prioritas 29 November 2026: data untuk fitur ruang makan yang masih terkunci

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

#### D1. Letak tangga / pintu kamera A5 (dari Fajar)

Jejak 1.025 orang di klip 12 Juli muncul dan hilang di 4 tempat: belakang bar, lengkung kanan atas, bukaan teras kanan, dan tepi bawah gambar.
1. Tanya: tangga naik ke lantai 2 ada di sisi mana di gambar kamera A5 (kiri bawah, kanan bawah, atau di luar gambar)?
2. Tanya: lengkung kanan atas menuju ke mana (dapur, ruang lain, atau pintu)? Teras kanan bisa dimasuki dari luar atau tidak?
3. Setelah dijawab, garis pintu digambar sekali dan R1 diuji.

#### D2. Hitungan manual untuk uji (dari klip 12 Juli, boleh dikerjakan siapa saja)

1. 30 menit rekaman: catat setiap orang yang naik/turun tangga (jam, arah, tamu atau pelayan). Dipakai untuk menguji R1.
2. Di 30 menit yang sama: catat jam-jam saat tidak ada pelayan sama sekali di area meja (barista di belakang bar tidak dihitung). Dipakai untuk menguji R19.

#### D3. Foto orang untuk jenis kelamin dan usia (R28)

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

#### D4. Catatan pesanan restoran (untuk R6 dan R14)

Untuk 20–30 pesanan di hari yang rekamannya ada, catat:
1. Nomor meja, jumlah orang, jam pesan, jam makanan pertama sampai di meja.
2. Jam tamu pergi dan jam meja selesai dibersihkan (piring diangkat).
3. Kalau kasir/POS sudah mencatat jam pesan, cukup ekspor datanya.

#### D5. Rekaman jam bersih-bersih (R15)

1. Rekaman kamera A5 atau A16 di jam bersih-bersih pagi (misalnya 07:30–08:30), saat meja dilap. Minimal 2 hari.
2. Kalau belum ada: video simulasi di kantor (meja dilap 1–2 menit dari sudut kamera yang mirip), cukup untuk menguji aturannya dulu.
3. Pesan Telegram yang akan dikirim: "selesai" sekali saat cukup meja terdeteksi dibersihkan, atau "belum terdeteksi" di jam batas (+ catatan bila kamera mati sebagian waktu).

---

### Prioritas 27 November 2026: makanan dan pelayan di ruang makan

Sejak 27 November, dashboard hanya menampilkan fitur yang diperkirakan 80–100% benar. Fitur lain tetap terlihat di daftar centang dengan tanda "Sedang dikembangkan". Dua fitur penting tertahan karena datanya kurang.

#### A. Makanan (R6 waktu tunggu makanan, R14 meja dibersihkan)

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

#### B. Pelayan (tamu dikira pelayan)

Diuji di 8 klip pertama 12 Juli: tamu berbaju putih yang duduk, dan tamu bergaun panjang di dekat bar, sempat ditandai PELAYAN.

Yang dibutuhkan:
1. 100–200 frame dari hari selain 12 Juli yang berisi **tamu berbaju mirip seragam**: kaos/kemeja putih, gaun panjang, baju biru.
2. Di frame itu, hanya pelayan asli yang dilabeli `waiter`. Tamunya **tidak** dilabeli. Ini disebut contoh negatif: model belajar bahwa baju putih saja belum tentu pelayan.
3. Tetap sertakan pelayan asli dari depan, samping, dan belakang, termasuk yang memakai polo biru.

#### C. Data uji (untuk angka 80% di laporan)

1. 20–30 kunjungan meja dari klip 12 Juli. Untuk tiap meja, catat manual jam duduk, jam makanan datang, dan jam pergi.
2. Daftar orang di klip uji beserta perannya: pelayan atau tamu.
3. Cara menghitung akurasinya ada di bagian metode uji laporan (presisi/recall, interval Wilson, Cohen's Kappa).

---

### 0. Data untuk fitur versi 1 (untuk tim data)

Daftar fitur dan statusnya ada di `FITUR.md`. Untuk tiap lokasi: benda yang harus dikenali model, dan apakah datanya sudah ada.

#### Ruang makan

1. Orang: sudah ada (model YOLO bawaan). Tidak perlu dicari.
2. Meja: sudah ada model, tapi di CCTV asli baru separuh meja terbaca. Cari video ruang makan 1 jam, nanti sebagian frame-nya diberi label meja.
3. Piring berisi makanan: sudah ada model. Video yang sama dipakai untuk uji.
4. Pelayan: sudah ada model untuk pelayan berseragam. Pelayan tanpa seragam memakai zona area staf (tanpa data).
5. Jenis kelamin: sudah ada model (akurasi 81%). Perlu video untuk uji di kamera.
6. Kelompok usia (anak, dewasa, lansia): dataset sudah ditemukan (PA-100K lengkap + children-detector), notebook `training/colab/train_age_classifier.ipynb`. Detail di bagian 2. Lisensi PA-100K untuk produk dijual masih perlu dicek. Kelas "muda" tetap perlu label sendiri dari video restoran.

#### Dapur

1. Orang (pegawai): sudah ada. Cukup video seluruh area dapur, 30 menit.
2. Piring berisi makanan di meja saji, dilihat dari atas: **perlu dicari atau direkam.** Data publik yang cocok belum ada (bagian 8).
3. Wajan dan panci: **tidak perlu untuk versi 1.** Baru dibutuhkan kalau nanti ada fitur "kompor sedang dipakai".

#### Parkiran

1. Mobil, motor, truk: YOLO bawaan melewatkan motor yang parkir rapat (diuji 20 Nov). Dataset CCTV parkiran Indonesia sudah ditemukan, notebook `MODEL = "parkir"` (lihat bagian 2).
2. Video parkiran restoran 1 jam, kalau bisa banyak motor: **perlu dicari**, untuk menguji hitungan.
3. Slot parkir: tidak perlu dataset. Slot digambar sekali saat pemasangan.

---

### 1. Ringkasan yang dicari

1. Ruang makan: 1 video 1 jam saat ramai, ditambah 4 video pendek (10–15 menit).
2. Dapur: 1 video meja saji 30 menit, 1 video seluruh dapur 30 menit, ditambah 3 video pilihan.
3. Parkiran: 1 video 1 jam saat ramai, ditambah 1 video malam 30 menit.
4. Foto berlabel untuk training dapur: 300–500 foto meja saji.

Kirim dulu video yang bertanda prioritas.

---

### 2. Syarat semua video

1. Rekaman CCTV asli. Bukan buatan AI, bukan vlog, bukan video promosi.
2. Kamera diam di posisi tinggi (pojok langit-langit), menghadap ke bawah atau miring.
3. Satu rekaman utuh, tanpa potongan atau edit.
4. Resolusi minimal 720p (1280×720). 1080p lebih baik. Video 480p yang sudah dicoba hanya membaca separuh meja.
5. Format MP4.
6. Cahaya cukup. Kalau ada, kirim rekaman siang dan malam.
7. Rekam saat ramai: makan siang (11.00–14.00) atau makan malam (18.00–20.00).
8. Video 1 jam 1080p sekitar 1–3 GB. Kirim lewat Google Drive, bukan WhatsApp.

---

### 3. Izin dan privasi

1. Rekaman dari restoran harus seizin pemiliknya.
2. Wajah tamu dan staf terlihat. Jangan diunggah ke grup publik atau media sosial.
3. Kirim lewat link Google Drive yang tidak publik (hanya untuk email tim).
4. Video hanya dipakai untuk uji, lalu dihapus setelah selesai.
5. Video dari YouTube hanya untuk simulasi internal. Catat link sumbernya.
6. Foto dapur untuk training diunggah ke Roboflow (layanan luar). Minta izin pemilik restoran dulu.

---

### 4. Ruang makan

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

### 5. Dapur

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

### 6. Parkiran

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

### 7. Foto untuk training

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

### 8. Dataset publik yang sudah dicek (20 November 2026)

Dataset usia dan parkiran, plus video YouTube untuk uji, ada di bagian 2.

Dicek lewat API Roboflow (jumlah gambar, kelas, lisensi) dan dengan melihat 2 contoh gambar per dataset. Lisensi CC BY 4.0 wajib mencantumkan sumber. Dataset ini hanya tambahan: rekaman dari lokasi sendiri tetap dibutuhkan, karena sudut dan cahaya tiap restoran berbeda.

#### Dipakai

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

#### Hati-hati

1. [restuarant_item_detection](https://universe.roboflow.com/dineflowmonitor/restuarant_item_detection-nzq7x)
   1. 3088 gambar, CC BY 4.0, kelas `plate of food`, `waiter`, `glass`, `cup`.
   2. Banyak foto stok dengan watermark (alamy). Lisensinya diragukan, jadi jangan dipakai untuk produk yang dijual.

#### Ditolak

1. [dishware](https://universe.roboflow.com/facescan-x5mjo/dishware-cnyhg): foto produk dan foto meja kerja, bukan sudut CCTV.
2. [dirty-plate](https://universe.roboflow.com/project-ca838/dirty-plate): foto dekat hitam-putih satu piring, 90 gambar.
3. [dishwasher-status](https://universe.roboflow.com/provisioning/dishwasher-status): kelas `Dirty-Dishes` berisi 0 label.
4. [RestoInsight-Detection](https://universe.roboflow.com/cctv-ql3ww/restoinsight-detection): potongan film, bukan CCTV.
5. [restaurant-objects](https://universe.roboflow.com/datalytica-tech/restaurant-objects): foto produk.
6. [foh-table-detection](https://universe.roboflow.com/yerramsetti-laahir/foh-table-detection): 137 gambar, semuanya tercatat belum dilabeli.

#### Belum ada data publik yang cocok

1. Piring di meja saji (pass) dilihat CCTV dari atas (D3–D5). Harus direkam sendiri.
2. Piring kotor menumpuk di area cuci (D6). Harus direkam sendiri.
3. Gelas atau minuman di bar coffee shop dari sudut CCTV (R22). Coba kelas `cup` COCO dulu.

---

### 9. Cara mengirim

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

---

## 2. Dataset siap training dan video uji

### 1. Model yang siap di-training

#### 1.1 Kelompok usia (R28): `training/colab/train_age_classifier.ipynb` (+ `_kaggle`)

Hasil: `age_classifier.pt`, kelas `anak`, `dewasa`, `lansia`. Model melihat potongan badan orang, bukan wajah.

1. PA-100K lengkap, Kaggle [yuulind/pa-100k](https://www.kaggle.com/datasets/yuulind/pa-100k)
   1. 100 ribu potongan orang dari 598 CCTV luar ruangan, 457 MB.
   2. Label usia: `AgeLess18`, `Age18-60`, `AgeOver60`.
   3. Lisensi: CC BY 4.0 menurut pengunggah Kaggle. Halaman lomba UPAR menyebut "hanya untuk riset". **Cek ulang sebelum produk dijual.**
   4. Dewasa ±97% data, jadi notebook membatasi dewasa 8000 gambar train.
2. children-detector, Roboflow [cctv-hy5xv/children-detector](https://universe.roboflow.com/cctv-hy5xv/children-detector)
   1. 973 gambar CCTV halaman TK, CC BY 4.0.
   2. `child` 9747, `adult` 2076, `elderly` 19.
   3. Menambah contoh anak dari sudut CCTV. Kotak orang dipotong otomatis di notebook.

Batas: data publik tidak membedakan "muda" dan "dewasa" (keduanya 18–60 tahun). Kelas "muda" perlu label sendiri dari video restoran.

Hasil training pertama (20 Nov, test 1629 gambar): accuracy 0,743, F1 macro 0,567. Anak F1 0,748, dewasa 0,821, lansia F1 0,132 (recall 7%). Lansia hampir tidak pernah tertebak: data lansia hanya 1127 gambar train. Model dipasang di `models/age_classifier.pt`, belum dipakai mesin.

Catatan lama: struktur `annotation.mat` diambil dari format resmi HydraPlus-Net; kalau beda, cell 6 akan menampilkan daftar atribut dan berhenti.

#### 1.2 Kendaraan parkiran (P1–P3): `training/colab/train_kitchen_and_table_state.ipynb`, `MODEL = "parkir"`

Hasil: `vehicle_detector.pt`, kelas `motor`, `mobil`, `truk`.

Kenapa perlu training: YOLO bawaan diuji di 6 gambar CCTV (20 Nov). Motor yang parkir rapat hanya 0–1 dari 3–5 yang terdeteksi. Motor yang lewat juga terlewat, dan mobil dilihat dari atas dibaca "truck".

1. motorcycle_parking_lot, Roboflow [universitas-gadjah-mada-uiyyk/motorcycle_parking_lot](https://universe.roboflow.com/universitas-gadjah-mada-uiyyk/motorcycle_parking_lot)
   1. 742 gambar CCTV parkiran motor di Indonesia, CC BY 4.0.
   2. `motorcycle` 9155.
2. cctv-kendaraan, Roboflow [elfdoc/cctv-kendaraan](https://universe.roboflow.com/elfdoc/cctv-kendaraan)
   1. 760 gambar CCTV jalan Dishub (Indonesia), CC BY 4.0.
   2. `motor` 2293, `mobil` 1028, `truk` 324, `pemadam` 267, `ambulance` 164. Ambulans dihitung mobil, pemadam dihitung truk.
3. roadside-parking, Roboflow [sibiproject/roadside-parking-o82b1](https://universe.roboflow.com/sibiproject/roadside-parking-o82b1)
   1. 1657 gambar CCTV slot parkir dari atas, CC BY 4.0.
   2. `car` 2343, `motorcycle` 604.

Catatan: tiap dataset berisi frame dari sedikit kamera, jadi angka validasi akan terlihat lebih bagus dari aslinya. Ukur ulang di video parkiran sungguhan.

Hasil training pertama (20 Nov, Kaggle): validasi P 0,926, R 0,930, mAP50 0,969. Dipasang di `models/vehicle_detector.pt`, belum dipakai mesin.

Uji di gambar yang tidak ikut training (motor yang terdeteksi dari jumlah motor sebenarnya):

1. CCTV jalan dari atas (`cctv-bandung`, 32 gambar, 77 motor): YOLO bawaan 26, model kita 38 (conf 0,35). Dengan conf 0,2 dan ukuran 960: bawaan 42, model kita 57. **Model kita lebih baik.**
2. Kamera gerbang parkir dari dekat (`license-plate-parking-area`, 33 gambar, 24 motor): YOLO bawaan 11, model kita 1. Dengan conf 0,2 dan 960: bawaan 16, model kita 9. **Model kita lebih buruk:** data training tidak punya sudut dekat seperti ini.
3. Kesimpulan: pakai model ini untuk kamera parkiran yang dipasang tinggi melihat ke bawah (sesuai `RANCANGAN.md` bagian 10). Untuk sudut gerbang perlu tambahan foto dari sudut itu. Pakai conf ±0,2 dan ukuran 960 untuk motor.

#### 1.3 Detektor orang khusus CCTV (hitung pengunjung): `MODEL = "orang"`

Hasil: `person_detector.pt`, satu kelas `person` (tamu, pelayan, staf digabung).

Kenapa perlu: di `uji_12` (21 Nov) tamu yang duduk di area gelap diberi skor 0,05–0,15 oleh YOLO bawaan (COCO), jadi tidak terhitung. Data:

1. AI Smart Restaurant Surveillance (`visionspace-adnsg/ai-smart-restaurant-surveillance-veh3i`): 3000 gambar CCTV restoran dari atas, CC BY 4.0. `customer` 42631, `person` 5788, `waiter` 4643, `staff` 2492.
2. restaurant-surveillance (`restsurv/restaurant-surveillance`): 101 gambar CCTV restoran, CC BY 4.0, `human` 1613.

Catatan: dataset 1 dari satu kamera, jadi skor validasi terlalu bagus. Ukur ulang di `uji_12` dan `uji_05`. Setelah training: ekspor ke CoreML (perintah di `CLAUDE.md`), lalu isi `detection.model_path: models/person_detector.mlpackage` di `configs/detection.yaml`. CCTV parkiran tetap memakai YOLO bawaan.

#### 1.4 Yang sudah ada sebelumnya

1. Meja kotor/bersih/terisi: `MODEL = "meja"` (sudah di-training, lemah di kamera kita).
2. Piring meja saji dapur: `MODEL = "dapur"`. Tidak ada dataset baru yang cocok (lihat bagian 2).
3. Gender: `training/colab/train_gender_classifier.ipynb` (sudah di-training, 81%).

#### 1.5 Kandidat baru (21 Nov, dari pencarian web; isi dan label belum dicek)

1. Lansia untuk model usia (F1 lansia 0,132): [PETA](https://mmlab.ie.cuhk.edu.hk/projects/PETA.html), 19.000 gambar orang dari kamera jauh, 61 atribut. Seingat saya ada atribut usia di atas 60 tahun (`personalLarger60`), tapi belum dicek di file anotasinya. Lisensi: hanya untuk riset, tidak boleh dipakai komersial. Boleh untuk magang; jangan dipakai kalau sistem dijual.
2. Piring untuk D3/D4 (meja saji dapur): [restuarant_item_detection](https://universe.roboflow.com/dineflowmonitor/restuarant_item_detection-nzq7x) (DineFlowMonitor, CC BY 4.0, 2025). Sebelum dipakai, cek sudut gambarnya mirip CCTV atau tidak, dan apa saja nama kelasnya.
3. Sampai model dapur ada, mesin memakai kelas `plate_food` dari detektor restoran (`models/restaurant_detector.*`). Begitu `models/kitchen_detector.pt` ditaruh, mesin otomatis memakainya untuk CCTV dapur (`models.kitchen_path`).

---

### 2. Dataset yang dicek dan ditolak (20 Nov)

1. Piring/makanan: [yolofoodv2_plate](https://universe.roboflow.com/food-recognition/yolofoodv2_plate), [food-tray-detection](https://universe.roboflow.com/georges-workspace/food-tray-detection), [plate_food](https://universe.roboflow.com/subhash-pathirana-cdryb/plate_food), [kitchen-detection](https://universe.roboflow.com/leastolives-workspace/kitchen-detection-scbll): semuanya foto dekat atau foto produk, bukan sudut CCTV. Piring di meja saji tetap harus direkam sendiri.
2. Usia: [child-adult-detection](https://universe.roboflow.com/worktest-qs9lv/child-adult-detection) (foto keluarga dan selfie), [human-gender-and-age-detection](https://universe.roboflow.com/university-of-california-los-angeles-rhgl4/human-gender-and-age-detection) (600 foto jalan, lansia dan anak sangat sedikit).
3. Kendaraan: [cctv-curation-dataset-1](https://universe.roboflow.com/master-final-dataset-curation-v1b/cctv-curation-dataset-1) (bercampur foto lama hitam-putih), [motorcycles_parking](https://universe.roboflow.com/tony-cs-workspace/motorcycles_parking) (label slot parkir, bukan motor), [cctv-bandung](https://universe.roboflow.com/university-of-indonesia-rozsb/cctv-bandung-8i3gy) (32 gambar), [license-plate-parking-area](https://universe.roboflow.com/airlangga-team/license-plate-parking-area) (33 gambar).
4. Ruang makan: [restaurant-service-optimiser](https://universe.roboflow.com/ziyadmabrouk/restaurant-service-optimiser) (foto stok kursi). [restaurant-surveillance](https://universe.roboflow.com/restsurv/restaurant-surveillance) adalah CCTV restoran asli (101 gambar), tapi hanya berlabel `human`. Bisa di-fork lalu diberi label meja sendiri untuk memperbaiki model meja.

#### 2.1 Kandidat bagus, belum masuk notebook

1. AI Smart Restaurant Surveillance, Roboflow [visionspace-adnsg/ai-smart-restaurant-surveillance-veh3i](https://universe.roboflow.com/visionspace-adnsg/ai-smart-restaurant-surveillance-veh3i)
   1. 3000 gambar CCTV restoran asli dari atas, CC BY 4.0, 6 versi.
   2. `customer` 42631, `food` 14065, `person` 5788, `waiter` 4643, `menu_card` 4091, `staff` 2492, `takeaway_bag` 1086, `finished_food` 889, `cleaning_item` 209.
   3. Kelemahan: semua frame dari satu kamera ("Camera 01"), dan meja tidak dilabeli. Kalau langsung digabung ke model restoran, kelas `table` rusak (alasan yang sama dataset Ramada ditolak).
   4. Cara pakai: fork ke workspace kita, tambah label meja (meja tidak berpindah, jadi cukup sebagian frame), baru gabungkan. `finished_food` berguna untuk R14 (meja belum dibersihkan).
   5. Versi yang bisa diunduh: 1, 2, 7, 8, 9, 10. Versi terbaru (10) berisi 5244 gambar (sudah termasuk augmentasi). Unduh di notebook dengan `("visionspace-adnsg", "ai-smart-restaurant-surveillance-veh3i", None)` di `DATASETS`.
   6. Tidak ada model terlatih (`best.pt`) di versi mana pun (dicek lewat API 20 Nov). Harus di-training sendiri.
   7. Bisa juga dipakai untuk: pelayan vs pegawai (`waiter`, `staff`), tamu (`customer`), bungkus dibawa pulang (`takeaway_bag`).

#### 2.2 Data berbayar

1. Nexdata (merek internasional Datatang): harga mulai US$5.000 per pembelian, bisa pesan rekaman khusus. Katalognya tidak punya CCTV dapur atau ruang makan restoran (dicek 20 Nov). Terlalu mahal untuk tahap ini.
2. Claru: video restoran dari kamera di kepala pegawai, bukan CCTV. Tidak cocok.
3. Kesimpulan: belum ada penjual data CCTV restoran yang pas. Jalan termurah tetap merekam di restoran klien lalu memberi label sendiri di Roboflow (paket gratis cukup untuk ratusan gambar).

---

### 3. Video YouTube untuk menguji kode kita

Semua di bawah ini rekaman CCTV mentah: tidak ada kotak deteksi atau tracking. Yang menggambar kotak nanti mesin kita. Hanya untuk simulasi internal (aturan bagian 1 nomor 3: izin dan privasi).

#### 3.1 Ruang makan

1. [Jane at the Marketplace, FULL RAW](https://www.youtube.com/watch?v=FsKal7K2zJY), 9 menit 54 detik
   1. CCTV dari atas, restoran ramai, banyak meja. Paling cocok untuk menguji hitung pengunjung, meja, lama duduk.
   2. Ada logo stasiun TV kecil di pojok kiri bawah dan tulisan "ENTRANCE".
2. [IP Dome CCTV (Restaurant View)](https://www.youtube.com/watch?v=DBl7MmHlQK0), 49 detik
   1. Dari atas: counter, etalase, dan sebagian meja.
3. [CCTV footage of Bar Entrance](https://www.youtube.com/watch?v=IEhYtbHmX8Y), 1 menit 4 detik
   1. Pintu masuk bar. Untuk menguji hitung masuk/keluar pintu.

#### 3.2 Dapur

1. [IP Bullet CCTV (Kitchen View)](https://www.youtube.com/watch?v=nQht56i2Xkg), 1 menit 53 detik
   1. Dapur restoran asli, 2–3 pegawai, kompor dan panci. Untuk D1 (pegawai di dapur) dan D2 (dapur kosong).
2. [Hikvision 2MP di kafe](https://www.youtube.com/watch?v=la4knfQAVQQ), 35 detik
   1. Counter/bar kafe, 2 pegawai. Ada logo toko di pojok kanan atas.

#### 3.3 Parkiran

1. [4MP IP Camera Sample](https://www.youtube.com/watch?v=juF37YxR7kg), 1 menit 16 detik
   1. Halaman parkir kantor, truk dan mobil bergerak. **Tidak ada motor.** Cadangan saja.

Video parkir motor mentah belum ketemu: semua hasil pencarian adalah berita (ada penyiar, teks, lingkaran merah). Saran: rekam sendiri 30 menit pakai HP di tripod dari tempat tinggi, di parkiran motor minimarket atau kampus. Gratis dan paling mirip kondisi asli.

#### 3.4 Ditolak

1. [2 jam 43 menit restoran Cina](https://www.youtube.com/watch?v=uw4ZEJuj54U): rekaman VHS hitam-putih, banyak noise dan layar biru.
2. [Pepper Grill](https://www.youtube.com/watch?v=oi1ohiysZdw), [perkelahian warung makan](https://www.youtube.com/watch?v=7C8FeJbaBBQ), video parkir motor dari [BeritaSatu](https://www.youtube.com/watch?v=IZiO_IiPrXA), [Suara](https://www.youtube.com/watch?v=o_7WqjV4KY8), [Banten TV](https://www.youtube.com/watch?v=1ULPka2sUi4), [Kompas TV](https://www.youtube.com/watch?v=ZxVev__voAc): potongan berita dengan teks dan penyiar.
3. [Panci dapur industri](https://www.youtube.com/watch?v=D3Z3BcCR9HE): video tegak 10 detik, sisi kiri-kanan diburamkan.
4. [Dapur rumah](https://www.youtube.com/watch?v=w7QPcndTUWU): bukan dapur restoran.
5. [Parkiran PTZ](https://www.youtube.com/watch?v=U7HRKjlXK-Y) (kamera berpindah dan zoom), [parkiran fisheye](https://www.youtube.com/watch?v=_0c8czMqCSk) (gambar melengkung, hampir tidak ada kendaraan lewat).

#### 3.5 Sudah diunduh (20 Nov) dan dipakai `bash scripts/uji.sh demo`

> **Ruang makan: hanya rekaman asli Baba Bistro** (keputusan user 2026-11-24; video ruang makan internet `uji_05`, `uji_06`, `uji_12` dihapus). Video ruang makan di bawah hanya catatan sejarah; jangan diunduh lagi.

1. `data/videos/uji_12_jane_restoran.mp4`: ruang makan (FsKal7K2zJY), 9,9 menit, 720p. Diuji: 8 meja dikenali.
2. `data/videos/uji_13_dapur_restoran.mp4`: dapur (nQht56i2Xkg), 1,9 menit, 720p.
3. `data/videos/uji_15_parkir_motor.mp4`: CCTV parkiran motor (QLbkyDCyPEE, Hendri channel), 28 menit, 360p. Rekaman mentah, motor datang dan pergi.
4. `uji_14_parkir_kantor.mp4` dihapus 2026-11-21 (tanpa motor).

Video hanya untuk uji internal, tidak masuk git (`data/videos` diabaikan git).

#### 3.6 Cara mengunduh dan menguji

```bash
brew install yt-dlp ffmpeg
yt-dlp -f "bv*[height<=720][ext=mp4]+ba[ext=m4a]/b[height<=720]" -o "data/videos/uji_12_jane_restoran.mp4" "https://www.youtube.com/watch?v=FsKal7K2zJY"
bash scripts/uji.sh video data/videos/uji_12_jane_restoran.mp4
```

Ganti link dan nama file untuk video lain. Pakai nomor `uji_12` dan seterusnya (nomor sampai `uji_11` sudah terpakai).

## 3. Roboflow: unggah, label, dan set uji 20 Juli

Dulu `UNGGAH_ROBOFLOW.md` (digabung ke sini 16 Des). Untuk rekan tim dan AI agent-nya (agy / Antigravity). Tugasnya: unggah rekaman CCTV baru dari SSD ke Roboflow, **tanpa mengunggah ulang data yang sudah ada di sana**. Label dan training dikerjakan nanti oleh Risky (label di Roboflow, training di Kaggle).

### 3.1 Yang SUDAH diunggah (jangan diunggah lagi)

Semua ini sudah ada di Roboflow `rcis/baba-bistro` (dan salinan di workspace pribadi Risky). Dicek dari frame lokal di Mac Risky, 2 Desember 2026.

| Folder di SSD | Kamera | Tanggal | Frame terunggah | Dipakai sebagai |
|---|---|---|---|---|
| `Floorutama_A5_04` | A5 Floor2-Stair (ruang bar) | 4 Juli 2026 | 203 | train |
| `Floor_utama_A5_05` | A5 | 5 Juli 2026 | 225 | train |
| `Floor_utama_A5_11` | A5 | 11 Juli 2026 | 207 | train |
| `Floor_utama_A5_1218` (hanya klip 18 Juli) | A5 | 18 Juli 2026 | 248 | train |
| `Floor_utama_A5_15` | A5 | 15 Juli 2026 | 166 | **valid** |
| `Floor_belakang_A16_11` | A16 Floor2-Back | 11 Juli 2026 | 231 | train |

Tambahan dari klip 11 Juli (A5 dan A16): 46 frame pelayan (versi 2) dan 104 frame piring/pelayan (versi 5).

**Social Monkey** (`rcis/social-monkey`, Private, diunggah agy 2 Des 2026, dicek lewat API Roboflow; semua ruang makan, tanpa dapur; izin pemilik: **sudah ada**):

| Folder di SSD | Channel | Kamera | Tanggal | Batch Roboflow | Gambar |
|---|---|---|---|---|---|
| `A1_A2_A14_07NOV` | ch01 | `Office` (bar + meja makan) | 7 Nov 2026 | `A1_07NOV` | 352 |
| `A1_A2_A14_07NOV` | ch02 | `Floor2` (ruang makan lantai 2) | 7 Nov 2026 | `A2_07NOV` | 213 |
| `A1_A2_A14_07NOV` | ch14 | `Entrance` (teras depan) | 7 Nov 2026 | `A14_07NOV` | 181 |
| `A3_07NOV` | ch03 | `Hubud Kantin` (teras luar) | 7 Nov 2026 | `A3_07NOV` | 353 |

Jam di nama file DVR Social Monkey tertulis 00–07, padahal gambar siang dan ramai: dugaan jam DVR UTC (asli ±08–15 WITA), belum dicek.

Aturannya:

- **Folder dan tanggal di tabel di atas: lewati seluruhnya.** Frame lain dari klip yang sama hampir kembar dengan yang sudah ada, jadi hanya menghabiskan kuota.
- **Rekaman 12 Juli (kamera mana pun): JANGAN diunggah.** Itu hari uji dan demo; kalau ikut training, hasil uji jadi tidak jujur. Folder `Floor_utama_A5_1218` berisi 12 dan 18 Juli: yang 12 Juli tetap dilewati, yang 18 Juli sudah terunggah.
- Klip DVR namanya `chNN_YYYYMMDDhhmmss.mp4`. Tanggal diambil dari nama file, misalnya `ch16_20260712...` = 12 Juli.

### 3.2 Yang BELUM diunggah (ini yang diunggah sekarang)

- Baba Bistro: tanggal atau kamera lain yang tidak ada di tabel di atas (misalnya A5 13, 14, 16, 17 Juli; A16 selain 11 Juli; kamera lain).
- CCTV dapur (semua): belum ada sama sekali.
- Social Monkey (Monkey Forest): batch 7 November 2026 (`A1`, `A2`, `A3`, `A14`) sudah diunggah ke `rcis/social-monkey` (izin pemilik: sudah ada). Kamera atau tanggal lain belum diunggah.

Nama file data baru bisa berbeda dari format DVR di atas. Ambil semua video (`.mp4`, `.avi`, `.mkv`, `.mov`) dan foto (`.jpg`, `.png`) di folder dan subfoldernya.

### 3.3 Tujuan di Roboflow

Workspace **`rcis`**. Semua project **Private** (wajah tamu terlihat). Jangan pernah Public atau ke Roboflow Universe.

| Data | Project | Kalau belum ada |
|---|---|---|
| Ruang makan Baba Bistro | `baba-bistro` | sudah ada |
| CCTV dapur | `dapur-cctv` | buat: Object Detection, Private |
| Social Monkey | `social-monkey` | sudah ada (`Private`) |

Nama project di URL bisa mendapat akhiran dari Roboflow (misalnya `dapur-cctv-abcde`). Pakai nama persis dari URL.

### 3.4 Cara unggah (untuk agy)

1. Kunci API: `ROBOFLOW_API_KEY_TIM` di `.env` (kunci workspace grup `rcis`: Roboflow, workspace rcis, Settings, API Keys, Private API Key; bukan kunci pribadi Risky). **Jangan menampilkan, menyalin ke file lain, atau meng-commit kunci ini.**
2. Workspace `rcis` = Core Plan (dicek 15 Des): 20 project, tanpa batas jumlah gambar, 10 kredit/bulan. Per 1 kredit: unggah 10.000 gambar, simpan 5.000 gambar per bulan, buat versi 20.000 gambar. Label Assist/Auto Label Roboflow juga memakai kredit, jadi tidak dipakai: pre-label dibuat model kita sendiri. Flex (tagihan otomatis saat kredit habis) menyala bawaan untuk paket berbayar; cek di pengaturan workspace.
3. Ambil frame dari **semua** klip 10 folder training (keputusan Risky 15 Des: semua data diunggah, tanpa terkecuali):
   `python scripts/sample_frames.py "<folder per kamera>" --every 30 --prelabel --out data/frames/<folder>_<chNN>`
   1 frame tiap 30 detik dari setiap klip, tiap titik dipilih yang paling tajam dari 3 frame, frame kembar dibuang. Folder berisi beberapa kamera (`ch05_`, `ch14_`, `ch16_`) dipisah per kamera dulu.
4. Foto: unggah apa adanya.
5. Satu batch per channel: `<folder>_<channel>`, misalnya `A5_06JUL_ch05`. Project yang sudah ada: `baba-bistro`, `social-monkey` (kelas `waiter`, `table`, `plate_food`).
6. Unggah dengan `PYTHONPATH=src python scripts/unggah_roboflow.py data/frames/<folder>_<chNN> --project baba-bistro --batch <folder>_<chNN> [--split valid]`. Kotak pre-label ikut sebagai usulan; gambar baru masuk dataset setelah dicek di Roboflow. Pisah train/valid **menurut hari** (satu hari penuh = valid), jangan acak.
7. Skrip mencatat file yang sudah terkirim di `data/unggahan_roboflow/<project>.txt` (gitignored). Kalau putus, jalankan lagi; hanya sisanya yang dikirim.
8. **Sebelum mengunggah: tampilkan jumlah gambar per channel + 3 contoh gambar per channel, lalu tunggu persetujuan.** Folder `A5 A14 A16_20JUL` = set uji, **tidak pernah** diunggah (skrip menolaknya).
9. **Restoran, project, dan kamera dapur ditanyakan ke user, jangan ditebak.** Izin pemilik Baba Bistro dan Social Monkey untuk Roboflow private sudah ada (dikonfirmasi Risky 15 Des).

### 3.5 Dilarang

- Video, frame, atau kunci ke git / GitHub / Google Drive publik.
- Project atau dataset Public.
- Mulai training. Training hanya lewat notebook `training/` yang dijalankan Risky.


### 3.6 Rekaman HDD 14 Des 2026 (dikerjakan di Mac Risky)

HDD Fajar dicolok ke Mac. Frame diambil langsung dari HDD (video tidak disalin): `sample_frames.py --every 30 --prelabel --channel chNN`, keluaran `data/frames/<folder>_<chNN>`. Total 99 jam video, paling banyak 12.210 frame (dihitung 15 Des). Setelah diunggah dan tercatat di `data/unggahan_roboflow/`, frame di Mac boleh dihapus.

#### 3.6.1 Daftar folder HDD (volume `CCTV`, folder `Senin 14-12-26`)

Jam di nama file = jam DVR. Klip Juli (Baba Bistro) sudah jam asli. Social Monkey: jam DVR **7 jam di belakang** (00:00 DVR = 07:00 asli), jadi folder 00:00–08:59 = 07:00–15:59 asli.

##### 3.6.1.1 Set uji (JANGAN dilabel / diunggah / ditraining)

1. `A5 A14 A16_20JUL_1500_2100`: Baba Bistro, 20 Juli 2026, 16:00–±21:00. `ch05` 26 klip (A5, lantai 1 depan), `ch14` 6 klip (A14, bar), `ch16` 142 klip (A16, lantai 1 belakang + depan dapur). Salinan sudah ada di Mac Risky (`data/videos/fajar_14des/`). Catatan manual Fajar untuk folder ini disimpan Risky sebagai `data/eval/gold_20jul_fajar.yaml`.

##### 3.6.1.2 Baba Bistro (project Roboflow `baba-bistro`)

1. `A5_06JUL_1700-2300`: `ch05`, 124 klip, 6 Juli 17:00–22:58. Split **train**.
2. `A5_07JUL_1700-2300`: `ch05`, 77 klip, 7 Juli 17:00–22:58. Split **train**.
3. `A5_08JUL_1700-2200` (di Drive bernama `A5_08DEC_1700-2200`, isinya tetap 8 Juli): `ch05`, 60 klip, 17:00–21:58. Split **valid**.
4. `A16_06JUL_1500-2300`: `ch16`, 284 klip, 6 Juli 17:00–22:58. Split **train**.
5. `A16_07JUL_1700-2300`: `ch16`, 308 klip, 7 Juli 17:00–22:58. Split **train**.
6. `A16_08JUL_1700-2200`: `ch16`, 174 klip, 8 Juli 17:00–21:58. Split **valid**.

##### 3.6.1.3 Social Monkey (project Roboflow `social-monkey`)

1. `SOCIAL_A1 A2 A3_11NOV_0000-0859`: `ch01` 586 klip, `ch02` 573 klip, `ch03` 42 klip, 11 Nov. Split **train**.
2. `SOCIAL_A12 A14_11NOV`: `ch12` 390 klip, `ch14` 416 klip, 11 Nov. Split **train**.
3. `SOCIAL_A1 A2 A3_12NOV_0000_0859`: `ch01` 663 klip, `ch02` 645 klip, 12 Nov. Split **valid**.
4. `SOCIAL_A12 A14_12NOV_0000-0859`: `ch12` 482 klip, `ch14` 416 klip, 12 Nov. Split **valid**.

Kenapa split per hari: frame dari menit yang sama sangat mirip. Kalau train/valid dibagi acak, frame kembar masuk ke dua sisi dan nilai valid terlihat bagus padahal palsu. Satu hari penuh untuk valid = ujian yang jujur.

Jumlah klip di atas dicek di HDD 15 Des (sama dengan daftar Drive).

#### 3.6.2 Label di Roboflow

Siapa melabel batch mana ditulis dulu di grup tim supaya tidak dobel.

##### 3.6.2.1 Isi Roboflow sekarang (dicek lewat API 15 Des)

1. `baba-bistro`: 1.525 gambar berlabel (kotak: `waiter` 2.235, `table` 12.201, `plate_food` 1.236), versi terakhir 4.
2. `social-monkey`: 1.355 gambar berlabel (kotak: `waiter` 852, `table` 8.162, `plate_food` 949), versi terakhir 4, semua `train` (belum ada `valid`).
3. Kelas yang dibutuhkan sudah lengkap, **jangan menambah kelas baru**:
   1. detektor restoran memakai ketiga kelas;
   2. model orang dilabel otomatis oleh model "guru" dari frame yang sama, jadi orang biasa (tamu) **tidak** dilabel;
   3. model staf memakai kotak `waiter`: setiap orang tanpa kotak `waiter` dianggap tamu. **Staf yang terlewat = model belajar staf itu tamu.**
4. Kelas paling kurang: `plate_food` (piring jauh lebih sedikit dari meja). Utamakan membetulkan dan menambah kotak piring.

##### 3.6.2.2 Aturan label per kelas

1. `plate_food` = semua wadah saji yang berisi atau baru berisi makanan/minuman:
   1. piring, mangkuk, cobek, hot plate, keranjang/nampan berisi makanan;
   2. gelas, cangkir, botol minuman (contoh: Equil), teko di meja tamu;
   3. **yang sedang dibawa pelayan** (A16 depan dapur, nampan di tangan): tetap dilabel, ini yang paling sering gagal sekarang;
   4. piring/gelas kosong yang belum diangkat dari meja tamu: tetap dilabel;
   5. yang tidak dilabel: tumpukan piring bersih di rak/bar, gelas di rak bar, botol di rak bar (bukan pesanan tamu);
   6. satu kotak per wadah; nampan berisi beberapa piring yang saling menutup boleh satu kotak per piring yang terlihat jelas.
2. `waiter` = **semua staf**, tanpa kecuali:
   1. pelayan, barista, kasir, kepala pelayan, staf dapur yang terlihat;
   2. termasuk yang berbaju mirip tamu (Baba Bistro: kaos putih + jeans; Social Monkey: kaos hitam) dan barista polo biru di bar (A14);
   3. ciri bantu: membawa nampan/menu/buku pesanan, berdiri melayani, di balik bar, keluar-masuk dapur;
   4. kotak menutup seluruh badan yang terlihat, dari kepala sampai kaki (atau sampai tepi tertutup meja);
   5. ragu staf atau tamu: lihat frame sebelum/sesudah di video; tetap ragu = jangan dilabel dan catat nama file untuk Risky.
3. `table` = satu kotak per **meja fisik**:
   1. meja kosong dan meja terisi sama-sama dilabel;
   2. dua meja digabung tetap dua kotak (sistem sendiri yang menggabungkan);
   3. kotak menutup permukaan meja yang terlihat, bukan kursinya;
   4. meja bar panjang = satu kotak per bagian yang terpisah jelas.
4. Umum:
   1. terpotong tepi gambar: tetap dilabel bila ±1/3 objek terlihat;
   2. terlalu kecil/kabur sampai tidak yakin: jangan dilabel, jangan menebak;
   3. gambar tanpa objek: biarkan kosong lalu setujui (contoh negatif juga berguna);
   4. kotak rapat ke tepi objek, tidak longgar.

##### 3.6.2.3 Cara kerja

1. Buka Annotate, pilih batch. Gambar datang dengan kotak usulan model (belum masuk dataset).
2. Per gambar: hapus kotak salah, betulkan kotak yang meleset, tambah yang terlewat. Fokus: piring dibawa pelayan, semua staf, meja tertutup orang.
3. Selesai satu gambar: setujui / tambahkan ke dataset dengan split sesuai 6.1 (8 Juli dan 12 Nov = `valid`, lainnya `train`).
4. Jangan memakai Label Assist / Auto Label / Smart Polygon Roboflow (memakan kredit).
5. Setelah ±50 gambar pertama: kirim 3 contoh hasil label ke Risky untuk menyamakan aturan sebelum lanjut.
6. Setiap selesai satu batch: catat nama batch, jumlah gambar, dan jumlah kotak per kelas (terlihat di halaman project).

#### 3.6.3 Buat versi dataset

1. Setelah semua batch satu project selesai dilabel: Generate, buat versi baru.
2. Preprocessing dan augmentasi: **samakan dengan versi 4 project yang sama** (dicek lewat API: preprocessing hanya Auto-Orient, **tanpa Resize**; augmentasi Brightness + Flip, ±3 gambar per frame). Jangan menambah Resize ke 640: training memakai 960 dan piring kecil hilang di 640.
3. Catat nomor versi baru dan jumlah gambar train/valid. Catat.
4. Yang dilakukan Risky + Claude setelah itu : menambah `("rcis", "baba-bistro", None)` ke `DATASETS` dan nomor versi ke `PIN` di `training/*/train_restaurant_detector*.ipynb`, menjalankan training di Colab, ekspor CoreML di Mac, lalu menguji di folder 20 Juli.

#### 3.6.4 Folder uji 20 Juli

1. Hanya dipakai untuk uji di Mac (`data/videos/fajar_14des/`), tidak pernah diambil frame-nya untuk training.
2. Catatan manual Fajar yang masih kosong:
   1. rombongan 1: jam minuman sampai (16:45–16:57) dan makanan sampai (±16:57:30) di A5;
   2. rombongan 3: jam makanan sampai (±20:32) di A16;
   3. jam pulang ketiga rombongan (kalau sebelum ±21:00; rekaman berakhir ±21:00);
   4. Orderbil 20 Juli: jam pesanan masuk sistem untuk ketiga meja.
3. Tambahan dari Fajar dimasukkan ke `data/eval/gold_20jul_fajar.yaml`.

### 3.7 Laporan setelah selesai

Tulis di grup dan tambahkan ke daftar bagian 3.1 (lalu commit + push file ini saja):

- project, nama batch, jumlah gambar, tanggal rekaman, nama kamera;
- untuk Social Monkey: izin pemilik sudah ada atau belum.
