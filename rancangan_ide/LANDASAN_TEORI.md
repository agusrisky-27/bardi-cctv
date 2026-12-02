# Landasan Teori dan Metode Penelitian RCIS

Dokumen ini dipakai untuk menyusun laporan magang (Bab Landasan Teori, Metode, dan Hasil). Isinya: teori apa yang dipakai, siapa penemunya, sumber aslinya, dan **di bagian mana teori itu diterapkan di RCIS beserta buktinya** (file kode + angka uji).

Dibuat 2 Desember 2026. Perbarui saat ada model atau hasil uji baru.

**Tanda sumber:**
- ✓ = judul, penulis, jurnal, dan DOI sudah dicocokkan di sumber online pada 2 Des 2026 (penerbit, arXiv, atau repositori universitas).
- ○ = referensi standar yang belum dibuka pada sesi ini. Buka DOI-nya sekali sebelum dikutip di laporan.

---

## 1. Ringkasan: teori, penerapan, dan bukti

| Bidang (mata kuliah) | Teori / metode | Penemu (tahun) | Dipakai di RCIS untuk | File kode | Bukti |
|---|---|---|---|---|---|
| Metodologi penelitian | Design Science Research | Hevner dkk. (2004) ✓ | Kerangka kerja: bangun artefak (sistem) lalu evaluasi | seluruh repo | riwayat `DOKUMENTATION.md` |
| Computer vision / AI | YOLO (deteksi objek satu kali lihat) | Redmon dkk. (2016) ✓ | Deteksi orang, meja, piring, pelayan, kendaraan | `src/rcis/detection/`, `src/rcis/restaurant.py` | mAP50 0,944 (model restoran v4) |
| Computer vision / AI | YOLO11 (implementasi Ultralytics) | Jocher & Qiu (2024) ✓ | Model yang benar-benar dipakai (`yolo11s`, detektor restoran, `yolo11n-pose`) | `models/`, `colab/*.ipynb` | lihat bagian 5 |
| Computer vision / AI | Dataset COCO (bobot awal) | Lin dkk. (2014) ✓ | Model awal sebelum dilatih ulang dengan data restoran | `colab/train_restaurant_detector*.ipynb` | – |
| Machine learning | Transfer learning | Yosinski dkk. (2014) ○ | Melatih ulang model COCO dengan frame Baba Bistro + Social Monkey | notebook `colab/` | v3–v7 dataset |
| Machine learning | Augmentasi data | Shorten & Khoshgoftaar (2019) ○ | Flip horizontal + kecerahan ±20% di Roboflow | dataset Roboflow | 3 gambar per frame |
| Pelacakan objek | Tracking-by-detection (SORT) | Bewley dkk. (2016) ✓ | Pola dasar: deteksi tiap frame lalu sambungkan jadi lintasan | `src/rcis/tracking/byte_tracker.py` | – |
| Aljabar linear / kontrol | Kalman filter | Kalman (1960) ✓ | Memperkirakan posisi orang di frame berikutnya | dalam `BYTETracker` Ultralytics | – |
| Riset operasi | Masalah penugasan (assignment) | Kuhn (1955) ○; Jonker & Volgenant (1987) ○ | Mencocokkan kotak baru dengan orang lama | dalam `BYTETracker` (`lap.lapjv`) | – |
| Pelacakan objek | ByteTrack | Zhang dkk. (2022) ✓ | Kotak skor rendah tetap dipakai untuk menyambung orang | `byte_tracker.py` (`track_low_thresh` 0,1) | kotak hilang-muncul −52% |
| Geometri | IoU (indeks Jaccard) | Jaccard (1912) ○ | Pengelompokan meja, piring dapur, pelayan vs tamu | `analytics.py`, `kitchen.py` | – |
| Geometri | Titik di dalam poligon, sisi garis | geometri analitik | Zona meja/dapur/parkir, garis pintu dan gerbang | `kitchen.py`, `parking.py`, `analytics.py` (`sv.LineZone`) | – |
| Evaluasi model | Precision, recall, mAP | Everingham dkk. (2010) ✓; Lin dkk. (2014) ✓ | Menilai model hasil training | output notebook Kaggle | P 0,944, R 0,906 |
| Statistika | Proporsi + interval Wilson 95% | Wilson (1927) ✓; Brown dkk. (2001) ✓ | Rentang akurasi uji dengan sampel kecil | `DOKUMENTATION.md` | D1 95% (83–99%) |
| Statistika | Voting mayoritas per orang | – (konsep dasar statistika) | Tebakan gender/usia dari banyak frame | `src/rcis/gender.py` (`aggregate_votes`) | – |
| Kalkulus | Turunan, gradient descent, backpropagation | Rumelhart dkk. (1986) ○ | Proses training di Kaggle (dijalankan PyTorch/Ultralytics) | notebook `colab/` | grafik loss Kaggle |
| Manajemen restoran | Restaurant Revenue Management (lama duduk) | Kimes dkk. (1998) ✓ | Alasan mengukur lama duduk dan pemakaian meja | `StatsService.php`, `analytics.py` | – |
| Manajemen restoran | Komposisi meja vs ukuran rombongan | Kimes & Thompson (2004) ✓ | Alasan mengukur ukuran rombongan (sendiri/berdua/3+) | `analytics.py` (`party_size`) | – |
| Manajemen layanan | Waktu tunggu ↔ kepuasan pelanggan | Davis & Vollmann (1990) ✓ | Alasan mengukur waktu tunggu makanan dan piring dapur | `analytics.py`, `kitchen.py` | – |
| Jaringan komputer | RTSP | Schulzrinne dkk. (1998) ○ | Ambil video CCTV, cari kamera dengan `DESCRIBE` | `src/rcis/video/`, `scripts/cari_kamera.py` | 3 test lulus |
| Keamanan informasi | HMAC | Krawczyk dkk. (1997) ○ | Link video dashboard bertanda tangan | `src/rcis/web/` (`sign`) | – |
| Hukum / etika | UU Pelindungan Data Pribadi | UU No. 27 Tahun 2022 ✓ | Tanpa pengenalan wajah, foto diburamkan, data wajah privat | `security.py` (`blur_faces`) | – |
| Rekayasa perangkat lunak | Test-Driven Development | Beck (2003) ○ | Test dulu, lalu kode | `tests/`, `dashboard/tests/` | 160 test Python + 65 test Laravel lulus |

---

## 2. Metode penelitian yang dipakai

### 2.1 Jenis penelitian: Design Science Research (DSR)

**Sumber:** Hevner, March, Park, & Ram (2004), *MIS Quarterly* ✓.

**Isi teori:** Penelitian sistem informasi punya dua jalur. Jalur perilaku (*behavioral science*) menjelaskan fenomena. Jalur desain (*design science*) **membuat artefak** (sistem, model, metode) untuk memecahkan masalah nyata, lalu **mengevaluasinya** dengan cara yang ketat. Hevner memberi 7 pedoman. Tiga yang paling penting untuk RCIS:
1. Hasilnya berupa artefak yang bisa dipakai.
2. Masalahnya relevan bagi pengguna nyata.
3. Artefak dievaluasi dengan metode yang jelas (uji, ukur, bandingkan).

**Penerapan di RCIS:**

| Tahap DSR | Yang kami kerjakan | Bukti |
|---|---|---|
| Identifikasi masalah | Manajer restoran tidak tahu jumlah tamu, lama tunggu makanan, meja kosong/terisi | `rancangan_ide/RANCANGAN.md`, `FITUR.md` |
| Tujuan solusi | Fitur per lokasi (ruang makan R, dapur D, parkiran P), hanya yang benar 80–100% boleh tampil | `dashboard/config/rcis.php` (`ready`) |
| Desain dan pembuatan | Mesin Python + model YOLO + dashboard Laravel + bot Telegram | `src/rcis/`, `dashboard/` |
| Demonstrasi | Demo 3 CCTV dari rekaman asli | `scripts/uji.sh demo` |
| Evaluasi | Uji akurasi dengan ground truth manual, metrik model | bagian 5 dokumen ini |
| Perbaikan berulang | Model v1 → v4, dataset v3 → v7, aturan pelayan diubah setelah uji | `DOKUMENTATION.md` |

### 2.2 Pengumpulan data

- **Jenis data:** data sekunder berupa rekaman CCTV asli restoran, dengan izin pemilik. Data ini bukan video internet.
  - Baba Bistro: DVR Hikvision 1080p, kamera A5 dan A16, Juli 2026. Izin pemilik tercatat.
  - Social Monkey (Monkey Forest, Ubud): 4 kamera, 7 Nov 2026. **Izin pemilik belum tercatat.** Catat izin ini sebelum laporan.
- **Pengambilan frame:** frame diambil dari klip (`scripts/sample_frames.py`). Frame yang mirip berurutan dilewati supaya data tidak dobel.
- **Pelabelan:** model memberi label awal, lalu manusia memeriksa. Peta meja digambar sekali per kamera karena kamera diam.
  - Pelajaran 2 Des: label yang hanya diambil dari tebakan model **melewatkan objek yang tidak pernah ditebak model**. Karena itu setiap dataset diaudit sampel acak sebelum dipakai (v6 ditolak, v7 dipakai).

### 2.3 Pembagian data (mencegah kebocoran)

Data dibagi **berdasarkan tanggal**, tidak acak per frame. Frame berurutan dari hari yang sama hampir identik. Kalau dibagi acak, frame yang mirip bisa masuk ke data latih dan data uji sekaligus, sehingga nilai uji terlihat terlalu bagus.

| Bagian | Data |
|---|---|
| Latih | Baba Bistro 4, 5, 11, 18 Jul + Social Monkey 7 Nov |
| Validasi | Baba Bistro A5 15 Jul |
| Uji / demo | Baba Bistro 12 Jul (**tidak pernah dipakai training**) |

### 2.4 Evaluasi

1. **Evaluasi model** (otomatis, notebook Kaggle): precision, recall, mAP50, dan mAP50-95 di data validasi.
2. **Evaluasi fitur** (manual): manusia menghitung sendiri **tanpa melihat tebakan mesin** (label buta), lalu hasilnya dibandingkan. Setiap angka ditulis dengan jumlah sampel dan interval Wilson 95%.
3. **Evaluasi perangkat lunak:** unit test Python (pytest) dan feature test Laravel. Keduanya memakai database sementara, bukan database asli.

---

## 3. Teori per bidang dan penerapannya

### 3.1 Convolutional Neural Network (CNN)

**Sumber:** LeCun, Bottou, Bengio, & Haffner (1998) ○.

**Isi teori:** CNN membaca gambar dengan filter kecil (konvolusi) yang digeser di seluruh gambar. Lapisan awal mengenali garis dan tepi. Lapisan yang lebih dalam mengenali bentuk dan objek. Bobot filter tidak ditulis manusia, tetapi dipelajari dari contoh.

**Di RCIS:** Semua model (YOLO, klasifikasi gender, klasifikasi usia) adalah CNN.

### 3.2 YOLO: You Only Look Once

**Penemu:** Joseph Redmon, Santosh Divvala, Ross Girshick, Ali Farhadi (University of Washington, Allen Institute for AI, Facebook AI Research). Dipublikasikan di CVPR 2016, halaman 779–788 ✓.

**Isi teori:**
- Metode lama (misalnya R-CNN) mencari kandidat lokasi objek dulu, lalu mengklasifikasi setiap kandidat. Cara ini akurat tetapi lambat.
- YOLO menganggap deteksi sebagai **satu soal regresi**. Gambar dibagi menjadi grid. Dalam **satu kali proses jaringan**, setiap sel grid langsung memprediksi kotak (x, y, lebar, tinggi), skor keyakinan, dan peluang tiap kelas.
- Hasilnya cepat: model dasar 45 FPS di makalah aslinya. Karena itu YOLO cocok untuk video CCTV waktu nyata.
- Kotak yang tumpang tindih untuk objek yang sama disaring dengan *Non-Maximum Suppression* (NMS), memakai ukuran IoU (bagian 3.6).

**Versi yang dipakai: YOLO11** (Ultralytics, Glenn Jocher & Jing Qiu, rilis September 2024) ✓. YOLO11 tidak punya makalah ilmiah. Sitasi resminya adalah perangkat lunak (GitHub Ultralytics, versi 11.0.0). Lisensinya **AGPL-3.0**: kalau sistem ini dijual, perlu lisensi Enterprise.

**Penerapan di RCIS:**

| Model | Kelas | Fungsi | File |
|---|---|---|---|
| `yolo11s` (bawaan COCO) | orang, kendaraan | Hitung orang, kendaraan parkiran | `models/yolo11s.mlpackage` |
| Detektor restoran (YOLO11 dilatih ulang) | `table`, `plate_food`, `waiter` | Meja otomatis, makanan datang, pelayan vs tamu | `models/restaurant_detector.mlpackage` |
| `yolo11n-pose` | 17 titik tubuh (COCO keypoints) | R15: gerakan tangan saat membersihkan meja | `models/yolo11n-pose.pt` |
| Klasifikasi gender dan usia | pria/wanita; anak/dewasa/lansia | R28 | `models/gender_classifier.mlpackage`, `age_classifier.mlpackage` |

Pengaturan yang dipakai (`configs/detection.yaml`): ukuran input 960 piksel, batas keyakinan orang 0,10 untuk menyambung dan 0,35 untuk orang baru, piring 0,20, pelayan 0,5.

### 3.3 Transfer learning dan dataset COCO

**Sumber:** Dataset COCO dari Lin dkk. (2014) ✓, berisi 80 kelas objek sehari-hari. Transfer learning dijelaskan oleh Yosinski dkk. (2014) ○.

**Isi teori:** Fitur yang dipelajari model dari jutaan gambar umum (tepi, bentuk, tekstur) bisa dipakai ulang untuk tugas baru. Kita cukup melatih ulang (*fine-tune*) dengan data sedikit.

**Di RCIS:** Model restoran dimulai dari bobot YOLO11 yang sudah belajar dari COCO, lalu dilatih ulang 60 epoch dengan frame restoran asli (gambar 960 px). Kelas `dining table` bawaan COCO **gagal** di kamera kita: 0 meja terdeteksi pada uji 15 Nov. Karena itu dibuat model meja sendiri.

### 3.4 Augmentasi data

**Sumber:** Shorten & Khoshgoftaar (2019) ○.

**Isi teori:** Membuat variasi gambar latih (dibalik, diubah kecerahan, dan sebagainya) supaya model tidak menghafal dan lebih tahan terhadap perubahan kondisi.

**Di RCIS:** Di Roboflow dipakai flip horizontal dan kecerahan ±20%, 3 versi per frame. Contoh: dataset v3 berisi 1.424 frame, menjadi 3.865 gambar setelah augmentasi.

### 3.5 Pelacakan objek: SORT, Kalman filter, Hungarian, ByteTrack

**Masalah:** YOLO hanya melihat satu frame. Untuk tahu "orang ini sudah duduk 20 detik", sistem harus tahu bahwa orang di frame 1 sama dengan orang di frame 2. Proses ini disebut *multi-object tracking*.

**Teori yang dipakai berurutan:**
1. **Tracking-by-detection / SORT**, dari Bewley dkk. (2016) ✓. Setiap frame dideteksi, lalu kotak baru dicocokkan dengan lintasan lama. Pergerakan diperkirakan dengan Kalman filter, dan pencocokan memakai metode Hungarian.
2. **Kalman filter**, dari Rudolf E. Kalman (1960) ✓. Filter ini memperkirakan keadaan berikutnya (posisi dan kecepatan kotak) dari keadaan sebelumnya, lalu mengoreksinya dengan pengukuran baru. Dasarnya aljabar matriks dan probabilitas.
3. **Masalah penugasan**, dari Kuhn (1955) ○. Soalnya: mencari pasangan kotak baru ↔ orang lama dengan total biaya (1 − IoU) paling kecil. Ultralytics menyelesaikannya dengan algoritma Jonker–Volgenant (`lap.lapjv`) ○, versi cepat dari soal yang sama.
4. **ByteTrack**, dari Yifu Zhang dkk., ECCV 2022 ✓. Ide utamanya: kotak berskor **rendah** tidak langsung dibuang. Kotak itu dipakai untuk menyambung orang yang sudah dilacak, misalnya orang yang tertutup sebagian. Di benchmark MOT17, ByteTrack mencapai 80,3 MOTA.

**Penerapan di RCIS** (`src/rcis/tracking/byte_tracker.py`, memakai `BYTETracker` Ultralytics):
- `track_activation_threshold` 0,35: orang baru hanya dibuat dari kotak yakin.
- `track_low_thresh` / `confidence_threshold` 0,10: kotak lemah hanya menyambung orang lama. Ini persis ide ByteTrack.
- **Bukti (uji 21 Nov, video `uji_12`):** kotak hilang-muncul turun 52%, dan orang terlacak per frame naik dari 2,0 menjadi 3,1.
- Tambahan buatan sendiri: *relink*. ID baru yang muncul dekat ID yang baru hilang (≤ 3 detik, ukuran kotak mirip) dianggap orang yang sama. Bukti: kunjungan < 30 detik turun dari 34 menjadi 23, rata-rata kunjungan naik dari 29 menjadi 40 detik (5 menit `uji_12`).

### 3.6 Geometri: IoU, titik dalam poligon, sisi garis

**IoU (Intersection over Union)** = luas irisan ÷ luas gabungan dua kotak. Nilainya 0 sampai 1. Konsep ini sama dengan **indeks Jaccard** (Paul Jaccard, 1912 ○).

Dipakai di RCIS:

| Pemakaian | Batas IoU | File |
|---|---|---|
| Kotak meja dari banyak putaran dikelompokkan jadi satu meja | ≥ 0,5 | `analytics.py` (`_refresh_tables`) |
| Nama meja lama dipertahankan | ≥ 0,3 | `analytics.py` |
| Piring dapur sama dengan piring sebelumnya | ≥ 0,3 | `kitchen.py` |
| Orang bertumpuk (tidak dipakai untuk kunci pelayan) | ≥ 0,3 | `analytics.py` (`CROWD_IOU`) |
| Tamu tertutup di kursinya tetap orang yang sama | ≥ 0,5 | `analytics.py` (`SAME_SPOT_IOU`) |

**Titik dalam poligon** (`cv2.pointPolygonTest`) dipakai untuk menentukan apakah titik tengah piring ada di meja saji dapur (`kitchen.py`) dan apakah kendaraan ada di slot parkir (`parking.py`).

**Sisi garis** (tanda hasil perkalian silang vektor) dipakai untuk menentukan apakah orang melintas garis pintu dan ke arah mana (`supervision.LineZone`, `analytics.py`). Lintasan baru dihitung setelah orang ≥ 1 detik di sisi baru (`DOOR_CONFIRM_SECONDS`), supaya goyangan kotak tidak terhitung dua kali.

**Median** dipakai untuk posisi akhir meja (rata-rata berjalan, lalu median) supaya satu kotak meleset tidak menggeser meja.

### 3.7 Evaluasi model: precision, recall, mAP

**Sumber:** PASCAL VOC, Everingham dkk. (2010) ✓, untuk mAP50. COCO, Lin dkk. (2014) ✓, untuk mAP50-95.

**Rumus:**
- Precision = TP ÷ (TP + FP): dari semua tebakan, berapa yang benar.
- Recall = TP ÷ (TP + FN): dari semua objek asli, berapa yang ketemu.
- Tebakan dianggap benar (TP) bila IoU dengan label ≥ 0,5.
- AP = luas di bawah kurva precision–recall untuk satu kelas. mAP = rata-rata AP semua kelas. mAP50 memakai IoU 0,5. mAP50-95 adalah rata-rata untuk IoU 0,5 sampai 0,95.

**Di RCIS:** Model restoran v4 mencapai P 0,944, R 0,906, mAP50 0,944 di validasi Baba Bistro A5 15 Jul (validasi gabungan semua kelas).

### 3.8 Statistika: proporsi dan interval Wilson

**Sumber:** Edwin B. Wilson (1927), *Journal of the American Statistical Association* ✓. Brown, Cai, & DasGupta (2001) ✓ menunjukkan bahwa interval biasa (Wald, p ± 1,96·√(p(1−p)/n)) tidak andal untuk sampel kecil, dan **menyarankan interval Wilson**.

**Isi teori:** Akurasi 38 dari 40 = 95% belum tentu 95% kalau diuji pada ribuan sampel. Interval Wilson memberi rentang nilai sebenarnya dengan tingkat keyakinan 95%:

```
p̂ = k/n,  z = 1,96
tengah = (p̂ + z²/2n) / (1 + z²/n)
lebar  = z·√(p̂(1−p̂)/n + z²/4n²) / (1 + z²/n)
interval = tengah ± lebar
```

**Di RCIS:** Semua hasil uji fitur ditulis dengan interval ini (bagian 5). Angka dihitung ulang pada 2 Des 2026 dan cocok dengan `DOKUMENTATION.md`.

**Voting mayoritas:** gender dan usia ditebak di banyak frame per orang, lalu dipilih tebakan terbanyak yang cukup yakin (`aggregate_votes` di `src/rcis/gender.py`). Satu frame buram jadi tidak menentukan hasil.

### 3.9 Kalkulus dan aljabar linear (di balik training)

**Sumber:** Rumelhart, Hinton, & Williams (1986), *Nature* ○, tentang backpropagation.

**Isi teori:**
- Model punya jutaan bobot. *Loss* mengukur seberapa salah tebakan model.
- **Turunan parsial** (kalkulus, aturan rantai) menunjukkan arah perubahan bobot yang menurunkan loss. Perhitungannya mundur dari lapisan akhir ke lapisan awal (*backpropagation*).
- **Gradient descent:** bobot diubah sedikit demi sedikit ke arah loss turun, satu kali per batch, selama beberapa epoch.

**Di RCIS (jujur):** Rumus ini tidak kami tulis sendiri. Prosesnya dijalankan PyTorch/Ultralytics di notebook Kaggle (`epochs=60, imgsz=960, batch=8, patience=15`). Yang kami kerjakan adalah memilih data, label, dan pengaturan training, lalu membaca hasilnya. Aljabar matriks juga dipakai di Kalman filter (bagian 3.5).

### 3.10 Manajemen restoran: kenapa fitur-fitur ini diukur

Teori bagian ini **membenarkan pilihan fitur**. Teori ini tidak membuktikan bahwa sistem kita akurat.

| Teori | Sumber | Isi singkat | Fitur RCIS |
|---|---|---|---|
| Restaurant Revenue Management | Kimes, Chase, Choi, Lee, & Ngonzi (1998) ✓ | Pendapatan restoran naik bila lama pemakaian meja (*duration*) dikelola, seperti yield management di hotel/maskapai. Ukurannya antara lain RevPASH (pendapatan per kursi per jam). | Lama duduk, meja terisi/kosong, tiap meja dipakai berapa kali |
| Komposisi meja vs rombongan | Kimes & Thompson (2004) ✓ | Di Chevys, susunan meja yang sesuai ukuran rombongan bisa menampung ±30% pelanggan lebih banyak tanpa antrean bertambah. | R11 ukuran rombongan (sendiri / berdua / 3+) |
| Waktu tunggu dan kepuasan | Davis & Vollmann (1990) ✓ | Semakin lama menunggu, kepuasan turun. Waktu tunggu harus diimbangi dengan jumlah sumber daya (staf). | R6 waktu tunggu makanan, R19 tanpa pelayan, D3/D4 piring menunggu di dapur |

### 3.11 Jaringan komputer: RTSP

**Sumber:** RFC 2326, *Real Time Streaming Protocol* (Schulzrinne, Rao, & Lanphier, 1998) ○. Versi 2.0: RFC 7826 (2016) ○.

**Di RCIS:**
- Video kamera BARDI/EZVIZ dibaca lewat RTSP (`src/rcis/video/`).
- `scripts/cari_kamera.py` mengirim permintaan `DESCRIBE` tanpa password ke port 554/8554 di subnet yang sama.
  - Jawaban `401 Unauthorized` dengan realm 12 karakter menunjukkan Hikvision/EZVIZ.
  - Jawaban `200 OK` di port 8554 menunjukkan kamera tanpa password (sering BARDI).
- Sub-stream 640×360 dipakai karena stream 1080p macet lewat Wi-Fi (diukur 19 Nov: 7 FPS dan putus, sub-stream 20 FPS stabil).

### 3.12 Keamanan dan privasi

- **HMAC** (RFC 2104, Krawczyk, Bellare, & Canetti, 1997 ○): link video dari dashboard ditandatangani dengan kunci rahasia dan berbatas waktu (`src/rcis/web/`, fungsi `sign`).
- **UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi** ✓:
  - Pasal 4 ayat (2) huruf b memasukkan **data biometrik** ke data pribadi yang bersifat spesifik, yang perlindungannya lebih ketat.
  - Karena itu RCIS **tidak memakai pengenalan wajah** dan tidak menyimpan potongan gambar orang.
  - Foto alert diburamkan (`blur_faces`).
  - Rekaman berwajah hanya disimpan lokal atau di Roboflow/Drive privat, tidak di repo publik.
  - Gender dan kelompok usia disimpan per kunjungan tanpa identitas, atas keputusan user dan mentor pada 20 Nov.

### 3.13 Rekayasa perangkat lunak

- **Test-Driven Development** (Beck, 2003 ○): logika baru ditulis test-nya dulu. Status 2 Des: 160 test Python lulus (`pytest`) dan 65 test Laravel lulus.
- **Basis data relasional** (Codd, 1970 ○): MySQL, satu tabel per jenis kejadian (`visits`, `table_sessions`, `kitchen_plates`, `vehicle_crossings`, dan lain-lain), semua dengan `camera_id`.

---

## 4. Alur sistem (untuk diagram di laporan)

```
Kamera CCTV --RTSP--> Mesin Python (Mac)
   1. YOLO11: deteksi orang (+ meja/piring/pelayan, + kendaraan)
   2. ByteTrack (Kalman + assignment): ID tetap per orang
   3. Aturan analitik: IoU, zona poligon, garis pintu, batas waktu
   4. Simpan kejadian -> MySQL
Dashboard Laravel <-- baca MySQL --> grafik, laporan, PDF/Excel
Bot Telegram      <-- baca MySQL --> peringatan + rekap harian
```

---

## 5. Bukti data (angka terverifikasi)

Semua uji fitur memakai data **12 Juli** yang tidak pernah dipakai training. Ground truth dihitung manusia tanpa melihat tebakan mesin.

| Yang diuji | Sampel | Hasil | Interval Wilson 95% | Sumber |
|---|---|---|---|---|
| Model restoran v4 (validasi) | Baba Bistro A5 15 Jul | P 0,944, R 0,906, mAP50 0,944 | – | `rancangan_ide/STATUS_PROJECT.md` |
| D1 jumlah orang di dapur | 40 cuplikan, tiap 25 detik | 38/40 = 95% | 83,5–98,6% | `DOKUMENTATION.md` |
| Piring terdeteksi (`food_conf` 0,20) | 89 piring, A5 15 Jul | 63/89 = 71%, 35 tebakan salah | 60,6–79,2% | `CLAUDE.md`, skill `rcis-uji-akurasi` |
| Jenis kelamin: yang bisa ditebak | 118 orang jelas | 43/118 = 36% | – | `DOKUMENTATION.md` (28 Nov) |
| Jenis kelamin: tebakan benar | 43 | 36/43 = 84% | 70,0–91,9% | sama |
| Usia: tebakan benar | 67 | 59/67 = 88% | 78,2–93,8% | sama |
| Usia: anak dikenali | 7 anak | 0/7 = 0% | 0–35,4% | sama |
| Pelacakan (ByteTrack + skor rendah) | 5 menit `uji_12` | kotak hilang-muncul −52% | – | `CLAUDE.md` bagian Logika |
| Model makanan terpisah vs `plate_food` | 164 frame A5 15 Jul | mAP50 0,738 vs 0,756 (tidak lebih baik, tidak dipakai) | – | `CLAUDE.md` |
| Audit dataset v7 (Social Monkey) | 24 frame acak | pelayan ±85%, piring ±55–60% berlabel | – | `STATUS_PROJECT.md` |

**Kesimpulan jujur dari angka:**
- Hitung orang di dapur (D1) sudah layak.
- Jenis kelamin benar 84%, tetapi hanya 36% orang yang bisa ditebak, karena orang kecil atau jauh di gambar.
- Anak belum dikenali sama sekali (0/7). Angka usia 88% terlihat tinggi hanya karena hampir semua tamu dewasa.
- Piring masih banyak terlewat (71%).

---

## 6. Yang belum terbukti (tulis sebagai keterbatasan)

1. Jumlah pelanggan belum dibandingkan dengan catatan pesanan restoran (POS). Ini rencana uji berikutnya.
2. Dataset v7 belum ditraining. Angka model v7 belum ada.
3. Fitur R14, R15, D3, D4, P2, P3 masih "sedang dikembangkan" karena belum ada uji yang mencapai 80%.
4. Teori manajemen restoran (bagian 3.10) hanya membenarkan pilihan fitur. Dampak RCIS ke pendapatan restoran belum diukur.
5. Izin pemilik Social Monkey belum tercatat.
6. Uji gender/usia memakai 150 orang dari satu restoran. Hasil bisa berbeda di restoran lain.

---

## 7. Contoh jawaban untuk mentor

> "Deteksi objek memakai YOLO dari Redmon dkk. (CVPR 2016), versi YOLO11 dari Ultralytics. Model dilatih ulang dengan metode transfer learning dari dataset COCO memakai rekaman asli Baba Bistro dan Social Monkey. Hasil validasinya mAP50 0,944. Pelacakan orang memakai ByteTrack (Zhang dkk., ECCV 2022) yang berbasis Kalman filter. Akurasi fitur diuji dengan ground truth manual di data 12 Juli yang tidak pernah dipakai training, dan dilaporkan dengan interval Wilson 95% sesuai saran Brown dkk. (2001) untuk sampel kecil. Contohnya, hitung orang di dapur benar 38 dari 40 cuplikan, 95% dengan rentang 83–99%. Fitur dipilih berdasarkan teori revenue management restoran (Kimes dkk., 1998) dan hubungan waktu tunggu dengan kepuasan pelanggan (Davis & Vollmann, 1990)."

---

## 8. Daftar pustaka (format APA)

Beck, K. (2003). *Test-driven development: By example*. Addison-Wesley. ○

Bewley, A., Ge, Z., Ott, L., Ramos, F., & Upcroft, B. (2016). Simple online and realtime tracking. *2016 IEEE International Conference on Image Processing (ICIP)*, 3464–3468. https://doi.org/10.1109/ICIP.2016.7533003 ✓

Brown, L. D., Cai, T. T., & DasGupta, A. (2001). Interval estimation for a binomial proportion. *Statistical Science, 16*(2), 101–133. https://doi.org/10.1214/ss/1009213286 ✓

Codd, E. F. (1970). A relational model of data for large shared data banks. *Communications of the ACM, 13*(6), 377–387. https://doi.org/10.1145/362384.362685 ○

Davis, M. M., & Vollmann, T. E. (1990). A framework for relating waiting time and customer satisfaction in a service operation. *Journal of Services Marketing, 4*(1), 61–69. https://doi.org/10.1108/EUM0000000002506 ✓

Everingham, M., Van Gool, L., Williams, C. K. I., Winn, J., & Zisserman, A. (2010). The PASCAL Visual Object Classes (VOC) challenge. *International Journal of Computer Vision, 88*(2), 303–338. https://doi.org/10.1007/s11263-009-0275-4 ✓

Hevner, A. R., March, S. T., Park, J., & Ram, S. (2004). Design science in information systems research. *MIS Quarterly, 28*(1), 75–105. https://doi.org/10.2307/25148625 ✓

Jaccard, P. (1912). The distribution of the flora in the alpine zone. *New Phytologist, 11*(2), 37–50. https://doi.org/10.1111/j.1469-8137.1912.tb05611.x ○

Jocher, G., & Qiu, J. (2024). *Ultralytics YOLO11* (Version 11.0.0) [Computer software]. AGPL-3.0. https://github.com/ultralytics/ultralytics ✓

Jonker, R., & Volgenant, A. (1987). A shortest augmenting path algorithm for dense and sparse linear assignment problems. *Computing, 38*(4), 325–340. https://doi.org/10.1007/BF02278710 ○

Kalman, R. E. (1960). A new approach to linear filtering and prediction problems. *Journal of Basic Engineering, 82*(1), 35–45. https://doi.org/10.1115/1.3662552 ✓

Kimes, S. E., Chase, R. B., Choi, S., Lee, P. Y., & Ngonzi, E. N. (1998). Restaurant revenue management: Applying yield management to the restaurant industry. *Cornell Hotel and Restaurant Administration Quarterly, 39*(3), 32–39. https://hdl.handle.net/1813/71952 ✓

Kimes, S. E., & Thompson, G. M. (2004). Restaurant revenue management at Chevys: Determining the best table mix. *Decision Sciences, 35*(3), 371–391. https://doi.org/10.1111/j.0011-7315.2004.02531.x ✓

Krawczyk, H., Bellare, M., & Canetti, R. (1997). *HMAC: Keyed-hashing for message authentication* (RFC 2104). IETF. https://doi.org/10.17487/RFC2104 ○

Kuhn, H. W. (1955). The Hungarian method for the assignment problem. *Naval Research Logistics Quarterly, 2*(1–2), 83–97. https://doi.org/10.1002/nav.3800020109 ○

Little, J. D. C. (1961). A proof for the queuing formula: L = λW. *Operations Research, 9*(3), 383–387. https://doi.org/10.1287/opre.9.3.383 ○ (dipakai di rancangan dapur D3–D5)

LeCun, Y., Bottou, L., Bengio, Y., & Haffner, P. (1998). Gradient-based learning applied to document recognition. *Proceedings of the IEEE, 86*(11), 2278–2324. https://doi.org/10.1109/5.726791 ○

Lin, T.-Y., Maire, M., Belongie, S., Hays, J., Perona, P., Ramanan, D., Dollár, P., & Zitnick, C. L. (2014). Microsoft COCO: Common objects in context. *Computer Vision – ECCV 2014*, LNCS 8693, 740–755. https://doi.org/10.1007/978-3-319-10602-1_48 ✓

Liu, X., Zhao, H., Tian, M., Sheng, L., Shao, J., Yi, S., Yan, J., & Wang, X. (2017). HydraPlus-Net: Attentive deep features for pedestrian analysis. *2017 IEEE International Conference on Computer Vision (ICCV)*, 350–359. https://doi.org/10.1109/ICCV.2017.46 ✓ (sumber dataset PA-100K untuk model gender dan usia)

Redmon, J., Divvala, S., Girshick, R., & Farhadi, A. (2016). You only look once: Unified, real-time object detection. *2016 IEEE Conference on Computer Vision and Pattern Recognition (CVPR)*, 779–788. https://doi.org/10.1109/CVPR.2016.91 ✓ (judul, halaman, IEEE Xplore 7780460, arXiv:1506.02640 dicek; DOI ○)

Republik Indonesia. (2022). *Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi*. Lembaran Negara RI Tahun 2022 Nomor 196. ✓ (Pasal 4 dicek; nomor Lembaran Negara ○)

Rumelhart, D. E., Hinton, G. E., & Williams, R. J. (1986). Learning representations by back-propagating errors. *Nature, 323*, 533–536. https://doi.org/10.1038/323533a0 ○

Schulzrinne, H., Rao, A., & Lanphier, R. (1998). *Real time streaming protocol (RTSP)* (RFC 2326). IETF. https://doi.org/10.17487/RFC2326 ○

Shorten, C., & Khoshgoftaar, T. M. (2019). A survey on image data augmentation for deep learning. *Journal of Big Data, 6*, 60. https://doi.org/10.1186/s40537-019-0197-0 ○

Wilson, E. B. (1927). Probable inference, the law of succession, and statistical inference. *Journal of the American Statistical Association, 22*(158), 209–212. https://doi.org/10.1080/01621459.1927.10502953 ✓ (judul, jurnal, dan halaman dicek; DOI ○)

Yosinski, J., Clune, J., Bengio, Y., & Lipson, H. (2014). How transferable are features in deep neural networks? *Advances in Neural Information Processing Systems 27 (NIPS 2014)*, 3320–3328. ○

Zhang, Y., Sun, P., Jiang, Y., Yu, D., Weng, F., Yuan, Z., Luo, P., Liu, W., & Wang, X. (2022). ByteTrack: Multi-object tracking by associating every detection box. *Computer Vision – ECCV 2022*, LNCS 13682, 1–21. https://doi.org/10.1007/978-3-031-20047-2_1 ✓

**Dataset:** Restaurant Tables (`insper-erh3j/restaurant-tables-ymr9k`, Roboflow Universe), lisensi CC BY 4.0, dicek 16 Nov 2026 dengan `scripts/check_datasets.py`.
