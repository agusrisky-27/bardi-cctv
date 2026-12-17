# Landasan Teori dan Metode Penelitian RCIS

Dokumen ini dipakai untuk menyusun laporan magang (Bab Landasan Teori, Metode, dan Hasil). Isinya: teori apa yang dipakai, siapa penemunya, sumber aslinya, dan **di bagian mana teori itu diterapkan di RCIS beserta buktinya** (file kode + angka uji).

Dibuat 2 Desember 2026. Perbarui saat ada model atau hasil uji baru.

**Tanda sumber:**
1. ✓ = judul, penulis, jurnal, dan DOI sudah dicocokkan di sumber online pada 2 Des 2026 (penerbit, arXiv, atau repositori universitas); rujukan pelabelan (Scudder, Lee, Xie, Settles, Monarch) dicek 17 Des 2026.
2. ○ = referensi standar yang belum dibuka pada sesi ini. Buka DOI-nya sekali sebelum dikutip di laporan.

---

## 1. Ringkasan: teori, penerapan, dan bukti

1. **Metodologi penelitian**: Design Science Research
   1. Penemu (tahun): Hevner dkk. (2004) ✓
   2. Dipakai di RCIS untuk: Kerangka kerja: bangun artefak (sistem) lalu evaluasi
   3. File kode: seluruh repo
   4. Bukti: riwayat `DOKUMENTATION.md`
2. **Computer vision / AI**: YOLO (deteksi objek satu kali lihat)
   1. Penemu (tahun): Redmon dkk. (2016) ✓
   2. Dipakai di RCIS untuk: Deteksi orang, meja, piring, pelayan, kendaraan
   3. File kode: `src/rcis/detection/`, `src/rcis/restaurant.py`
   4. Bukti: mAP50 0,944 (model restoran v4)
3. **Computer vision / AI**: YOLO11 (implementasi Ultralytics)
   1. Penemu (tahun): Jocher & Qiu (2024) ✓
   2. Dipakai di RCIS untuk: Model yang benar-benar dipakai (`yolo11s`, detektor restoran, `yolo11n-pose`)
   3. File kode: `models/`, `training/*/*.ipynb`
   4. Bukti: lihat bagian 5
4. **Computer vision / AI**: Dataset COCO (bobot awal)
   1. Penemu (tahun): Lin dkk. (2014) ✓
   2. Dipakai di RCIS untuk: Model awal sebelum dilatih ulang dengan data restoran
   3. File kode: `training/*/train_restaurant_detector*.ipynb`
   4. Bukti: –
5. **Machine learning**: Transfer learning
   1. Penemu (tahun): Yosinski dkk. (2014) ○
   2. Dipakai di RCIS untuk: Melatih ulang model COCO dengan frame Baba Bistro + Social Monkey
   3. File kode: notebook `training/`
   4. Bukti: v3–v7 dataset
6. **Machine learning**: Augmentasi data
   1. Penemu (tahun): Shorten & Khoshgoftaar (2019) ○
   2. Dipakai di RCIS untuk: Flip horizontal + kecerahan ±20% di Roboflow
   3. File kode: dataset Roboflow
   4. Bukti: 3 gambar per frame
7. **Pelacakan objek**: Tracking-by-detection (SORT)
   1. Penemu (tahun): Bewley dkk. (2016) ✓
   2. Dipakai di RCIS untuk: Pola dasar: deteksi tiap frame lalu sambungkan jadi lintasan
   3. File kode: `src/rcis/tracking/byte_tracker.py`
   4. Bukti: –
8. **Aljabar linear / kontrol**: Kalman filter
   1. Penemu (tahun): Kalman (1960) ✓
   2. Dipakai di RCIS untuk: Memperkirakan posisi orang di frame berikutnya
   3. File kode: dalam `BYTETracker` Ultralytics
   4. Bukti: –
9. **Riset operasi**: Masalah penugasan (assignment)
   1. Penemu (tahun): Kuhn (1955) ○; Jonker & Volgenant (1987) ○
   2. Dipakai di RCIS untuk: Mencocokkan kotak baru dengan orang lama
   3. File kode: dalam `BYTETracker` (`lap.lapjv`)
   4. Bukti: –
10. **Pelacakan objek**: ByteTrack
   1. Penemu (tahun): Zhang dkk. (2022) ✓
   2. Dipakai di RCIS untuk: Kotak skor rendah tetap dipakai untuk menyambung orang
   3. File kode: `byte_tracker.py` (`track_low_thresh` 0,1)
   4. Bukti: kotak hilang-muncul −52%
11. **Geometri**: IoU (indeks Jaccard)
   1. Penemu (tahun): Jaccard (1912) ○
   2. Dipakai di RCIS untuk: Pengelompokan meja, piring dapur, pelayan vs tamu
   3. File kode: `analytics.py`, `kitchen.py`
   4. Bukti: –
12. **Geometri**: Titik di dalam poligon, sisi garis
   1. Penemu (tahun): geometri analitik
   2. Dipakai di RCIS untuk: Zona meja/dapur/parkir, garis pintu dan gerbang
   3. File kode: `kitchen.py`, `parking.py`, `analytics.py` (`sv.LineZone`)
   4. Bukti: –
13. **Evaluasi model**: Precision, recall, mAP
   1. Penemu (tahun): Everingham dkk. (2010) ✓; Lin dkk. (2014) ✓
   2. Dipakai di RCIS untuk: Menilai model hasil training
   3. File kode: output notebook Kaggle
   4. Bukti: P 0,944, R 0,906
14. **Statistika**: Proporsi + interval Wilson 95%
   1. Penemu (tahun): Wilson (1927) ✓; Brown dkk. (2001) ✓
   2. Dipakai di RCIS untuk: Rentang akurasi uji dengan sampel kecil
   3. File kode: `DOKUMENTATION.md`
   4. Bukti: D1 95% (83–99%)
15. **Statistika**: Voting mayoritas per orang
   1. Penemu (tahun): – (konsep dasar statistika)
   2. Dipakai di RCIS untuk: Tebakan gender/usia dari banyak frame
   3. File kode: `src/rcis/gender.py` (`aggregate_votes`)
   4. Bukti: –
16. **Kalkulus**: Turunan, gradient descent, backpropagation
   1. Penemu (tahun): Rumelhart dkk. (1986) ○
   2. Dipakai di RCIS untuk: Proses training di Kaggle (dijalankan PyTorch/Ultralytics)
   3. File kode: notebook `training/`
   4. Bukti: grafik loss Kaggle
17. **Manajemen restoran**: Restaurant Revenue Management (lama duduk)
   1. Penemu (tahun): Kimes dkk. (1998) ✓
   2. Dipakai di RCIS untuk: Alasan mengukur lama duduk dan pemakaian meja
   3. File kode: `StatsService.php`, `analytics.py`
   4. Bukti: –
18. **Manajemen restoran**: Komposisi meja vs ukuran rombongan
   1. Penemu (tahun): Kimes & Thompson (2004) ✓
   2. Dipakai di RCIS untuk: Alasan mengukur ukuran rombongan (sendiri/berdua/3+)
   3. File kode: `analytics.py` (`party_size`)
   4. Bukti: –
19. **Manajemen layanan**: Waktu tunggu ↔ kepuasan pelanggan
   1. Penemu (tahun): Davis & Vollmann (1990) ✓
   2. Dipakai di RCIS untuk: Alasan mengukur waktu tunggu makanan dan piring dapur
   3. File kode: `analytics.py`, `kitchen.py`
   4. Bukti: –
20. **Jaringan komputer**: RTSP
   1. Penemu (tahun): Schulzrinne dkk. (1998) ○
   2. Dipakai di RCIS untuk: Ambil video CCTV, cari kamera dengan `DESCRIBE`
   3. File kode: `src/rcis/video/`, `scripts/cari_kamera.py`
   4. Bukti: 3 test lulus
21. **Keamanan informasi**: HMAC
   1. Penemu (tahun): Krawczyk dkk. (1997) ○
   2. Dipakai di RCIS untuk: Link video dashboard bertanda tangan
   3. File kode: `src/rcis/web/` (`sign`)
   4. Bukti: –
22. **Hukum / etika**: UU Pelindungan Data Pribadi
   1. Penemu (tahun): UU No. 27 Tahun 2022 ✓
   2. Dipakai di RCIS untuk: Tanpa pengenalan wajah, foto diburamkan, data wajah privat
   3. File kode: `security.py` (`blur_faces`)
   4. Bukti: –
23. **Rekayasa perangkat lunak**: Test-Driven Development
   1. Penemu (tahun): Beck (2003) ○
   2. Dipakai di RCIS untuk: Test dulu, lalu kode
   3. File kode: `tests/`, `dashboard/tests/`
   4. Bukti: 160 test Python + 65 test Laravel lulus
24. **Machine learning**: Pseudo-labeling / self-training (semi-supervised)
   1. Penemu (tahun): Scudder (1965) ✓ (ide self-training); Lee (2013) ✓ (nama "pseudo-label" untuk deep learning); dikembangkan Xie dkk. (2020) ✓ (Noisy Student, teacher-student)
   2. Dipakai di RCIS untuk: label manual sedikit → model → model melabel 5.700 frame → dicek → training berikutnya
   3. File kode: `data/label_agy/alat/prelabel.py`, `tahap1.py`, `training/kaggle/train_rcis_label_tim_kaggle.ipynb`
   4. Bukti: 723 frame manual → mAP50 0,843 (17 Des); 5.700 frame dilabel otomatis oleh model itu
25. **Machine learning**: Active learning (memilih data yang paling berguna untuk dilabel)
   1. Penemu (tahun): survei Settles (2009) ✓
   2. Dipakai di RCIS untuk: memilih 2.500 dari 5.700 frame (ramai, model ragu, beragam; frame kembar dibuang)
   3. File kode: `data/label_agy/alat/tahap1.py`
   4. Bukti: 584 frame kembar dibuang, 2.599 frame disimpan untuk tahap 2
26. **Machine learning**: Human-in-the-loop / model-assisted labeling
   1. Penemu (tahun): Monarch (2021) ✓ (buku acuan)
   2. Dipakai di RCIS untuk: model memberi kotak awal, agen AI (agy) membetulkan, Claude dan Risky memeriksa sampel
   3. File kode: `data/label_agy/alat/lanjut.py`, `lembar.py`, `data/label_agy/FRAME.md`
   4. Bukti: lihat bagian 3.14

---

## 2. Metode penelitian yang dipakai

### 2.1 Jenis penelitian: Design Science Research (DSR)

**Sumber:** Hevner, March, Park, & Ram (2004), *MIS Quarterly* ✓.

**Isi teori:** Penelitian sistem informasi punya dua jalur. Jalur perilaku (*behavioral science*) menjelaskan fenomena. Jalur desain (*design science*) **membuat artefak** (sistem, model, metode) untuk memecahkan masalah nyata, lalu **mengevaluasinya** dengan cara yang ketat. Hevner memberi 7 pedoman. Tiga yang paling penting untuk RCIS:
1. Hasilnya berupa artefak yang bisa dipakai.
2. Masalahnya relevan bagi pengguna nyata.
3. Artefak dievaluasi dengan metode yang jelas (uji, ukur, bandingkan).

**Penerapan di RCIS:**

1. **Identifikasi masalah**: Manajer restoran tidak tahu jumlah tamu, lama tunggu makanan, meja kosong/terisi
   1. Bukti: `rancangan_ide/RANCANGAN.md`, `FITUR.md`
2. **Tujuan solusi**: Fitur per lokasi (ruang makan R, dapur D, parkiran P), hanya yang benar 80–100% boleh tampil
   1. Bukti: `dashboard/config/rcis.php` (`ready`)
3. **Desain dan pembuatan**: Mesin Python + model YOLO + dashboard Laravel + bot Telegram
   1. Bukti: `src/rcis/`, `dashboard/`
4. **Demonstrasi**: Demo 4 CCTV dari rekaman asli
   1. Bukti: `scripts/uji.sh demo`
5. **Evaluasi**: Uji akurasi dengan ground truth manual, metrik model
   1. Bukti: bagian 5 dokumen ini
6. **Perbaikan berulang**: Model v1 → v4, dataset v3 → v7, aturan pelayan diubah setelah uji
   1. Bukti: `DOKUMENTATION.md`

### 2.2 Pengumpulan data

1. **Jenis data:** data sekunder berupa rekaman CCTV asli restoran, dengan izin pemilik. Data ini bukan video internet.
   1. Baba Bistro: DVR Hikvision 1080p, kamera A5 dan A16, Juli 2026. Izin pemilik tercatat.
   2. Social Monkey (Monkey Forest, Ubud): 4 kamera, 7 Nov 2026. **Izin pemilik belum tercatat.** Catat izin ini sebelum laporan.
2. **Pengambilan frame:** frame diambil dari klip (`scripts/sample_frames.py`). Frame yang mirip berurutan dilewati supaya data tidak dobel.
3. **Pelabelan:** model memberi label awal, lalu manusia memeriksa. Peta meja digambar sekali per kamera karena kamera diam.
   1. Pelajaran 2 Des: label yang hanya diambil dari tebakan model **melewatkan objek yang tidak pernah ditebak model**. Karena itu setiap dataset diaudit sampel acak sebelum dipakai (v6 ditolak, v7 dipakai).
   2. Sejak 16–17 Des: metode *pseudo-labeling* dengan verifikasi (*model-assisted labeling*, *human-in-the-loop*) dan pemilihan frame ala *active learning*. Rincian dan bukti di bagian 3.14.

### 2.3 Pembagian data (mencegah kebocoran)

Data dibagi **berdasarkan tanggal**, tidak acak per frame. Frame berurutan dari hari yang sama hampir identik. Kalau dibagi acak, frame yang mirip bisa masuk ke data latih dan data uji sekaligus, sehingga nilai uji terlihat terlalu bagus.

1. **Latih**: Baba Bistro 4, 5, 11, 18 Jul + Social Monkey 7 Nov
2. **Validasi**: Baba Bistro A5 15 Jul
3. **Uji / demo**: Baba Bistro 12 Jul (**tidak pernah dipakai training**)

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
1. Metode lama (misalnya R-CNN) mencari kandidat lokasi objek dulu, lalu mengklasifikasi setiap kandidat. Cara ini akurat tetapi lambat.
2. YOLO menganggap deteksi sebagai **satu soal regresi**. Gambar dibagi menjadi grid. Dalam **satu kali proses jaringan**, setiap sel grid langsung memprediksi kotak (x, y, lebar, tinggi), skor keyakinan, dan peluang tiap kelas.
3. Hasilnya cepat: model dasar 45 FPS di makalah aslinya. Karena itu YOLO cocok untuk video CCTV waktu nyata.
4. Kotak yang tumpang tindih untuk objek yang sama disaring dengan *Non-Maximum Suppression* (NMS), memakai ukuran IoU (bagian 3.6).

**Versi yang dipakai: YOLO11** (Ultralytics, Glenn Jocher & Jing Qiu, rilis September 2024) ✓. YOLO11 tidak punya makalah ilmiah. Sitasi resminya adalah perangkat lunak (GitHub Ultralytics, versi 11.0.0). Lisensinya **AGPL-3.0**: kalau sistem ini dijual, perlu lisensi Enterprise.

**Penerapan di RCIS:**

1. **`yolo11s` (bawaan COCO)**: orang, kendaraan
   1. Fungsi: Hitung orang, kendaraan parkiran
   2. File: `models/yolo11s.mlpackage`
2. **Detektor restoran (YOLO11 dilatih ulang)**: `table`, `plate_food`, `waiter`
   1. Fungsi: Meja otomatis, makanan datang, pelayan vs tamu
   2. File: `models/restaurant_detector.mlpackage`
3. **`yolo11n-pose`**: 17 titik tubuh (COCO keypoints)
   1. Fungsi: R15: gerakan tangan saat membersihkan meja
   2. File: `models/yolo11n-pose.pt`
4. **Klasifikasi gender dan usia**: pria/wanita; anak/dewasa/lansia
   1. Fungsi: R28
   2. File: `models/gender_classifier.mlpackage`, `age_classifier.mlpackage`

Pengaturan yang dipakai (`configs/detection.yaml`): ukuran input 960 piksel, batas keyakinan orang 0,10 untuk menyambung dan 0,35 untuk orang baru, piring 0,20, pelayan 0,5.

**Pembanding: NVIDIA LocateAnything-3B** (saran mentor 3 Des 2026; dibaca dari model card Hugging Face, belum dijalankan di data RCIS). Model bahasa + gambar yang mencari benda apa pun lewat kata, tanpa training. Tidak dipakai sebagai pengganti YOLO karena: ukurannya ±7,7 GB (±400× `restaurant_detector.pt`), model card hanya menyebut GPU NVIDIA di Linux, butuh beberapa detik per gambar (tidak real-time), dan lisensinya hanya untuk riset non-komersial. Kegunaan yang masuk akal: pembantu label awal untuk restoran baru di Colab/Kaggle (kotak dicek manusia di Roboflow, lalu YOLO dilatih ulang). Catatan lengkap diarsipkan di `~/Documents/RANCANGAN_RCIS/LOCATEANYTHING_VS_YOLO.md`.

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
1. `track_activation_threshold` 0,35: orang baru hanya dibuat dari kotak yakin.
2. `track_low_thresh` / `confidence_threshold` 0,10: kotak lemah hanya menyambung orang lama. Ini persis ide ByteTrack.
3. **Bukti (uji 21 Nov, video `uji_12`):** kotak hilang-muncul turun 52%, dan orang terlacak per frame naik dari 2,0 menjadi 3,1.
4. Tambahan buatan sendiri: *relink*. ID baru yang muncul dekat ID yang baru hilang (≤ 3 detik, ukuran kotak mirip) dianggap orang yang sama. Bukti: kunjungan < 30 detik turun dari 34 menjadi 23, rata-rata kunjungan naik dari 29 menjadi 40 detik (5 menit `uji_12`).

### 3.6 Geometri: IoU, titik dalam poligon, sisi garis

**IoU (Intersection over Union)** = luas irisan ÷ luas gabungan dua kotak. Nilainya 0 sampai 1. Konsep ini sama dengan **indeks Jaccard** (Paul Jaccard, 1912 ○).

Dipakai di RCIS:

1. **Kotak meja dari banyak putaran dikelompokkan jadi satu meja**: ≥ 0,5
   1. File: `analytics.py` (`_refresh_tables`)
2. **Nama meja lama dipertahankan**: ≥ 0,3
   1. File: `analytics.py`
3. **Piring dapur sama dengan piring sebelumnya**: ≥ 0,3
   1. File: `kitchen.py`
4. **Orang bertumpuk (tidak dipakai untuk kunci pelayan)**: ≥ 0,3
   1. File: `analytics.py` (`CROWD_IOU`)
5. **Tamu tertutup di kursinya tetap orang yang sama**: ≥ 0,5
   1. File: `analytics.py` (`SAME_SPOT_IOU`)

**Titik dalam poligon** (`cv2.pointPolygonTest`) dipakai untuk menentukan apakah titik tengah piring ada di meja saji dapur (`kitchen.py`) dan apakah kendaraan ada di slot parkir (`parking.py`).

**Sisi garis** (tanda hasil perkalian silang vektor) dipakai untuk menentukan apakah orang melintas garis pintu dan ke arah mana (`supervision.LineZone`, `analytics.py`). Lintasan baru dihitung setelah orang ≥ 1 detik di sisi baru (`DOOR_CONFIRM_SECONDS`), supaya goyangan kotak tidak terhitung dua kali.

**Median** dipakai untuk posisi akhir meja (rata-rata berjalan, lalu median) supaya satu kotak meleset tidak menggeser meja.

### 3.7 Evaluasi model: precision, recall, mAP

**Sumber:** PASCAL VOC, Everingham dkk. (2010) ✓, untuk mAP50. COCO, Lin dkk. (2014) ✓, untuk mAP50-95.

**Rumus:**
1. Precision = TP ÷ (TP + FP): dari semua tebakan, berapa yang benar.
2. Recall = TP ÷ (TP + FN): dari semua objek asli, berapa yang ketemu.
3. Tebakan dianggap benar (TP) bila IoU dengan label ≥ 0,5.
4. AP = luas di bawah kurva precision–recall untuk satu kelas. mAP = rata-rata AP semua kelas. mAP50 memakai IoU 0,5. mAP50-95 adalah rata-rata untuk IoU 0,5 sampai 0,95.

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
1. Model punya jutaan bobot. *Loss* mengukur seberapa salah tebakan model.
2. **Turunan parsial** (kalkulus, aturan rantai) menunjukkan arah perubahan bobot yang menurunkan loss. Perhitungannya mundur dari lapisan akhir ke lapisan awal (*backpropagation*).
3. **Gradient descent:** bobot diubah sedikit demi sedikit ke arah loss turun, satu kali per batch, selama beberapa epoch.

**Di RCIS (jujur):** Rumus ini tidak kami tulis sendiri. Prosesnya dijalankan PyTorch/Ultralytics di notebook Kaggle (`epochs=60, imgsz=960, batch=8, patience=15`). Yang kami kerjakan adalah memilih data, label, dan pengaturan training, lalu membaca hasilnya. Aljabar matriks juga dipakai di Kalman filter (bagian 3.5).

### 3.10 Manajemen restoran: kenapa fitur-fitur ini diukur

Teori bagian ini **membenarkan pilihan fitur**. Teori ini tidak membuktikan bahwa sistem kita akurat.

1. **Restaurant Revenue Management**: Kimes, Chase, Choi, Lee, & Ngonzi (1998) ✓
   1. Isi singkat: Pendapatan restoran naik bila lama pemakaian meja (*duration*) dikelola, seperti yield management di hotel/maskapai. Ukurannya antara lain RevPASH (pendapatan per kursi per jam).
   2. Fitur RCIS: Lama duduk, meja terisi/kosong, tiap meja dipakai berapa kali
2. **Komposisi meja vs rombongan**: Kimes & Thompson (2004) ✓
   1. Isi singkat: Di Chevys, susunan meja yang sesuai ukuran rombongan bisa menampung ±30% pelanggan lebih banyak tanpa antrean bertambah.
   2. Fitur RCIS: R11 ukuran rombongan (sendiri / berdua / 3+)
3. **Waktu tunggu dan kepuasan**: Davis & Vollmann (1990) ✓
   1. Isi singkat: Semakin lama menunggu, kepuasan turun. Waktu tunggu harus diimbangi dengan jumlah sumber daya (staf).
   2. Fitur RCIS: R6 waktu tunggu makanan, R19 tanpa pelayan, D3/D4 piring menunggu di dapur

### 3.11 Jaringan komputer: RTSP

**Sumber:** RFC 2326, *Real Time Streaming Protocol* (Schulzrinne, Rao, & Lanphier, 1998) ○. Versi 2.0: RFC 7826 (2016) ○.

**Di RCIS:**
1. Video kamera BARDI/EZVIZ dibaca lewat RTSP (`src/rcis/video/`).
2. `scripts/cari_kamera.py` mengirim permintaan `DESCRIBE` tanpa password ke port 554/8554 di subnet yang sama.
   1. Jawaban `401 Unauthorized` dengan realm 12 karakter menunjukkan Hikvision/EZVIZ.
   2. Jawaban `200 OK` di port 8554 menunjukkan kamera tanpa password (sering BARDI).
3. Sub-stream 640×360 dipakai karena stream 1080p macet lewat Wi-Fi (diukur 19 Nov: 7 FPS dan putus, sub-stream 20 FPS stabil).

### 3.12 Keamanan dan privasi

1. **HMAC** (RFC 2104, Krawczyk, Bellare, & Canetti, 1997 ○): link video dari dashboard ditandatangani dengan kunci rahasia dan berbatas waktu (`src/rcis/web/`, fungsi `sign`).
2. **UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi** ✓:
   1. Pasal 4 ayat (2) huruf b memasukkan **data biometrik** ke data pribadi yang bersifat spesifik, yang perlindungannya lebih ketat.
   2. Karena itu RCIS **tidak memakai pengenalan wajah** dan tidak menyimpan potongan gambar orang.
   3. Foto alert diburamkan (`blur_faces`).
   4. Rekaman berwajah hanya disimpan lokal atau di Roboflow/Drive privat, tidak di repo publik.
   5. Gender dan kelompok usia disimpan per kunjungan tanpa identitas, atas keputusan user dan mentor pada 20 Nov.

### 3.13 Rekayasa perangkat lunak

1. **Test-Driven Development** (Beck, 2003 ○): logika baru ditulis test-nya dulu. Status 2 Des: 160 test Python lulus (`pytest`) dan 65 test Laravel lulus.
2. **Basis data relasional** (Codd, 1970 ○): MySQL, satu tabel per jenis kejadian (`visits`, `table_sessions`, `kitchen_plates`, `vehicle_crossings`, dan lain-lain), semua dengan `camera_id`.

### 3.14 Pelabelan data: pseudo-labeling, active learning, human-in-the-loop

**Sumber:**
1. **Self-training** pertama kali dirumuskan oleh H. J. Scudder (1965) ✓: mesin pengenal pola yang "mengajari dirinya sendiri" memakai keluarannya sendiri sebagai pengganti guru. Di pengolahan bahasa, ide yang sama dipakai Yarowsky (1995) ○.
2. **Pseudo-label** diperkenalkan untuk jaringan saraf dalam (deep learning) oleh Dong-Hyun Lee (2013) ✓, di Workshop *Challenges in Representation Learning*, ICML 2013. Langkahnya: latih model dengan data berlabel, model menebak label data tanpa label (label semu / *pseudo-label*), lalu model dilatih ulang dengan gabungan keduanya.
3. **Noisy Student** oleh Qizhe Xie, Minh-Thang Luong, Eduard Hovy, dan Quoc V. Le (Google, CVPR 2020) ✓ mengembangkan pola *teacher–student*: model guru membuat label semu untuk 300 juta gambar, model murid dilatih dengan gabungan data dan diberi "gangguan" (augmentasi, dropout). Hasilnya 88,4% top-1 ImageNet.
4. **Active learning** dirangkum oleh Burr Settles (2009) ✓: model tidak perlu semua data dilabel; pilih data yang paling memberi ilmu (model ragu, data beragam) untuk dilabel lebih dulu.
5. **Human-in-the-loop machine learning** oleh Robert (Munro) Monarch (2021) ✓: manusia ikut di putaran kerja model, yaitu memilih data, memeriksa label, dan mengendalikan mutu anotasi. *Model-assisted labeling* (model memberi label awal, manusia membetulkan) adalah salah satu praktiknya.

**Isi teori:** Label manual mahal dan lambat. Dengan sedikit label manual, model awal sudah bisa menebak sebagian besar objek. Tebakan itu dipakai sebagai label awal untuk data yang jauh lebih banyak. Risikonya: kesalahan model ikut dipelajari ulang (misalnya piring yang tidak terdeteksi dianggap "latar belakang"). Karena itu label semu diperiksa dulu sebelum dipakai training.

**Di RCIS (urutan kerja):**
1. **Label manual awal (16 Des):** 740 frame dibagi 4 orang (Risky, Ryan, Atha, Fajar) @185, diperiksa agen AI + Claude; 17 frame lensa tertutup dibuang → 723 frame.
2. **Model guru (17 Des):** YOLO11s dilatih di Kaggle dari 723 frame itu. Hasil valid: mAP50 0,843 (pelayan 0,871, meja 0,980, makanan/minuman 0,677). Dipasang sebagai `models/restaurant_detector.mlpackage`.
3. **Label semu (17 Des):** model guru + model orang melabel 5.700 frame Baba Bistro (6–8 Jul) dan Social Monkey (11–12 Nov) (`prelabel.py`). Hari uji 12 Jul dan 20 Jul tidak ikut.
4. **Pemilihan frame (active learning):** `tahap1.py` membuang 584 frame yang hampir kembar, lalu memilih 1.777 frame baru (paling ramai, paling banyak kotak ragu, tersebar sepanjang hari) + 723 frame lama = 2.500 frame. Sisa 2.599 frame dicatat untuk tahap 2.
5. **Verifikasi (human-in-the-loop):** 2.500 frame dibagi 4 (±625/orang). Kotak yakin dipakai otomatis, kotak ragu harus dipilih. Agen AI (agy, Gemini) membetulkan kelas makanan/minuman, membuang vas/HP/menu, menambah yang terlewat, membedakan pelayan dan tamu. Claude memeriksa lembar sampel tiap ±60 frame dan memperbaiki pola salah.
6. **Model murid:** dilatih dari 2.500 frame terverifikasi, 4 kelas (pelayan, meja, makanan, minuman). Bila hasil kurang, frame tahap 2 ditingkatkan lalu training lagi (pola iteratif seperti Noisy Student, tanpa label semu yang tidak dicek).

**Istilah untuk laporan:** "Pelabelan memakai *pseudo-labeling* (self-training) dengan verifikasi: model hasil label manual membuat label awal (*model-assisted labeling*), agen AI dan manusia memeriksa (*human-in-the-loop*), dan frame dipilih dengan pendekatan *active learning*."

**Bukti:** angka di atas dari `data/label_agy/tahap1/` dan `frame/tahap1_*.jsonl` (17 Des 2026). Hasil model murid ditulis setelah training.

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

1. **Model restoran v4 (validasi)**: Baba Bistro A5 15 Jul
   1. Hasil: P 0,944, R 0,906, mAP50 0,944
   2. Interval Wilson 95%: –
   3. Sumber: `rancangan_ide/STATUS.md`
2. **D1 jumlah orang di dapur**: 40 cuplikan, tiap 25 detik
   1. Hasil: 38/40 = 95%
   2. Interval Wilson 95%: 83,5–98,6%
   3. Sumber: `DOKUMENTATION.md`
3. **Piring terdeteksi (`food_conf` 0,20)**: 89 piring, A5 15 Jul
   1. Hasil: 63/89 = 71%, 35 tebakan salah
   2. Interval Wilson 95%: 60,6–79,2%
   3. Sumber: `CLAUDE.md`, skill `rcis-uji-akurasi`
4. **Jenis kelamin: yang bisa ditebak**: 118 orang jelas
   1. Hasil: 43/118 = 36%
   2. Interval Wilson 95%: –
   3. Sumber: `DOKUMENTATION.md` (28 Nov)
5. **Jenis kelamin: tebakan benar**: 43
   1. Hasil: 36/43 = 84%
   2. Interval Wilson 95%: 70,0–91,9%
   3. Sumber: sama
6. **Usia: tebakan benar**: 67
   1. Hasil: 59/67 = 88%
   2. Interval Wilson 95%: 78,2–93,8%
   3. Sumber: sama
7. **Usia: anak dikenali**: 7 anak
   1. Hasil: 0/7 = 0%
   2. Interval Wilson 95%: 0–35,4%
   3. Sumber: sama
8. **Pelacakan (ByteTrack + skor rendah)**: 5 menit `uji_12`
   1. Hasil: kotak hilang-muncul −52%
   2. Interval Wilson 95%: –
   3. Sumber: `CLAUDE.md` bagian Logika
9. **Model makanan terpisah vs `plate_food`**: 164 frame A5 15 Jul
   1. Hasil: mAP50 0,738 vs 0,756 (tidak lebih baik, tidak dipakai)
   2. Interval Wilson 95%: –
   3. Sumber: `CLAUDE.md`
10. **Audit dataset v7 (Social Monkey)**: 24 frame acak
   1. Hasil: pelayan ±85%, piring ±55–60% berlabel
   2. Interval Wilson 95%: –
   3. Sumber: `STATUS.md`

**Kesimpulan jujur dari angka:**
1. Hitung orang di dapur (D1) sudah layak.
2. Jenis kelamin benar 84%, tetapi hanya 36% orang yang bisa ditebak, karena orang kecil atau jauh di gambar.
3. Anak belum dikenali sama sekali (0/7). Angka usia 88% terlihat tinggi hanya karena hampir semua tamu dewasa.
4. Piring masih banyak terlewat (71%).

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

Lee, D.-H. (2013). Pseudo-label: The simple and efficient semi-supervised learning method for deep neural networks. *Workshop on Challenges in Representation Learning, ICML 2013*, 3. ✓ (dicek dari kutipan dan salinan draf, 17 Des; halaman prosiding resmi ○)

Little, J. D. C. (1961). A proof for the queuing formula: L = λW. *Operations Research, 9*(3), 383–387. https://doi.org/10.1287/opre.9.3.383 ○ (dipakai di rancangan dapur D3–D5)

LeCun, Y., Bottou, L., Bengio, Y., & Haffner, P. (1998). Gradient-based learning applied to document recognition. *Proceedings of the IEEE, 86*(11), 2278–2324. https://doi.org/10.1109/5.726791 ○

Lin, T.-Y., Maire, M., Belongie, S., Hays, J., Perona, P., Ramanan, D., Dollár, P., & Zitnick, C. L. (2014). Microsoft COCO: Common objects in context. *Computer Vision – ECCV 2014*, LNCS 8693, 740–755. https://doi.org/10.1007/978-3-319-10602-1_48 ✓

Liu, X., Zhao, H., Tian, M., Sheng, L., Shao, J., Yi, S., Yan, J., & Wang, X. (2017). HydraPlus-Net: Attentive deep features for pedestrian analysis. *2017 IEEE International Conference on Computer Vision (ICCV)*, 350–359. https://doi.org/10.1109/ICCV.2017.46 ✓ (sumber dataset PA-100K untuk model gender dan usia)

Monarch, R. (Munro). (2021). *Human-in-the-loop machine learning: Active learning and annotation for human-centered AI*. Manning. ISBN 9781617296741 ✓

Redmon, J., Divvala, S., Girshick, R., & Farhadi, A. (2016). You only look once: Unified, real-time object detection. *2016 IEEE Conference on Computer Vision and Pattern Recognition (CVPR)*, 779–788. https://doi.org/10.1109/CVPR.2016.91 ✓ (judul, halaman, IEEE Xplore 7780460, arXiv:1506.02640 dicek; DOI ○)

Republik Indonesia. (2022). *Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi*. Lembaran Negara RI Tahun 2022 Nomor 196. ✓ (Pasal 4 dicek; nomor Lembaran Negara ○)

Rumelhart, D. E., Hinton, G. E., & Williams, R. J. (1986). Learning representations by back-propagating errors. *Nature, 323*, 533–536. https://doi.org/10.1038/323533a0 ○

Schulzrinne, H., Rao, A., & Lanphier, R. (1998). *Real time streaming protocol (RTSP)* (RFC 2326). IETF. https://doi.org/10.17487/RFC2326 ○

Scudder, H. J. (1965). Probability of error of some adaptive pattern-recognition machines. *IEEE Transactions on Information Theory, 11*(3), 363–371. https://doi.org/10.1109/TIT.1965.1053799 ✓

Settles, B. (2009). *Active learning literature survey* (Computer Sciences Technical Report 1648). University of Wisconsin–Madison. https://research.cs.wisc.edu/techreports/2009/TR1648.pdf ✓

Shorten, C., & Khoshgoftaar, T. M. (2019). A survey on image data augmentation for deep learning. *Journal of Big Data, 6*, 60. https://doi.org/10.1186/s40537-019-0197-0 ○

Wilson, E. B. (1927). Probable inference, the law of succession, and statistical inference. *Journal of the American Statistical Association, 22*(158), 209–212. https://doi.org/10.1080/01621459.1927.10502953 ✓ (judul, jurnal, dan halaman dicek; DOI ○)

Xie, Q., Luong, M.-T., Hovy, E., & Le, Q. V. (2020). Self-training with Noisy Student improves ImageNet classification. *2020 IEEE/CVF Conference on Computer Vision and Pattern Recognition (CVPR)*. arXiv:1911.04252 ✓ (halaman dan DOI ○)

Yarowsky, D. (1995). Unsupervised word sense disambiguation rivaling supervised methods. *Proceedings of the 33rd Annual Meeting of the Association for Computational Linguistics (ACL)*, 189–196. ○

Yosinski, J., Clune, J., Bengio, Y., & Lipson, H. (2014). How transferable are features in deep neural networks? *Advances in Neural Information Processing Systems 27 (NIPS 2014)*, 3320–3328. ○

Zhang, Y., Sun, P., Jiang, Y., Yu, D., Weng, F., Yuan, Z., Luo, P., Liu, W., & Wang, X. (2022). ByteTrack: Multi-object tracking by associating every detection box. *Computer Vision – ECCV 2022*, LNCS 13682, 1–21. https://doi.org/10.1007/978-3-031-20047-2_1 ✓

**Dataset:** Restaurant Tables (`insper-erh3j/restaurant-tables-ymr9k`, Roboflow Universe), lisensi CC BY 4.0, dicek 16 Nov 2026 dengan `scripts/check_datasets.py`.
