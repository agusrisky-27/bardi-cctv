# Rancangan Fitur RCIS

Rancangan fitur RCIS (*Restaurant CCTV Intelligence System*), dibuat 19 November 2026 untuk dianalisis. Perkiraan usaha di dokumen ini masih dugaan.

Arti tanda:

| Tanda | Arti |
|---|---|
| ✅ | Sudah ada |
| 🟡 | Sudah ada, tapi belum akurat |
| 🆕 | Belum dibuat |
| 💤 | Disembunyikan (data tetap dicatat) |
| ❌ | Dihapus atau ditolak |

---

## 1. Apa hubungannya dengan manajer?

### 1.1 Pekerjaan manajer restoran

Pekerjaan manajer restoran bisa dibagi menjadi empat:

| Pekerjaan | Contoh | Bisa dibantu kamera? |
|---|---|---|
| **Mengawasi** | Berkeliling melihat meja, memastikan tamu dilayani, memastikan meja bersih | ✅ Ya, paling banyak |
| **Mencatat dan melapor** | Menulis rekap harian, menghitung tamu, mencatat jam ramai | ✅ Ya |
| **Merencanakan** | Menyusun jadwal pelayan, menyiapkan bahan untuk hari ramai | 🟡 Sebagian: kamera memberi data, manajer yang menyusun |
| **Memutuskan dan bertindak** | Menegur pelayan, menenangkan tamu yang komplain, mengubah menu | ❌ Tidak, tetap manusia |

Sebagian besar waktu manajer habis untuk dua pekerjaan pertama: **mengawasi** dan **mencatat**. Dua pekerjaan itulah yang diambil alih RCIS.

### 1.2 Peran RCIS dalam satu kalimat

> RCIS seperti **asisten yang berdiri di pojok ruangan sepanjang hari**, memegang stopwatch untuk setiap meja, lalu memberi tahu manajer jika ada yang terlambat.

RCIS punya tiga peran:

1. **Mata:** melihat semua meja sekaligus, tanpa perlu berkeliling.
2. **Stopwatch:** mencatat berapa lama tamu menunggu disapa, menunggu makanan, dan berapa lama meja dibiarkan kotor.
3. **Pelapor:** memberi peringatan saat ada masalah, dan mengirim rekap otomatis setiap malam.

### 1.3 Contoh sebelum dan sesudah

**Tanpa RCIS**

> Jam 12 siang restoran penuh. Manajer sibuk di kasir. Meja 7 di pojok sudah duduk 12 menit tanpa disapa pelayan. Tamunya kesal lalu pergi. Malamnya manajer menulis laporan dari ingatan: "hari ini ramai".

**Dengan RCIS**

> Jam 12:05 HP manajer berbunyi: "Meja 7: tamu duduk 5 menit, belum disapa." Manajer menyuruh pelayan ke meja 7. Malamnya Telegram mengirim rekap: 64 tamu, skor layanan 82, terendah di kecepatan bersihkan meja. Minggu depan manajer menambah satu pelayan di jam 12.

### 1.4 Mempermudah atau menggantikan?

- **Restoran yang punya manajer:** RCIS **mempermudah**. Manajer tidak perlu berkeliling dan menulis laporan, jadi waktunya bisa dipakai untuk tamu dan staf.
- **Restoran kecil tanpa manajer:** RCIS **menggantikan sebagian peran manajer**. Pemilik bisa memantau dari HP walau tidak berada di restoran.
- **Yang tidak bisa digantikan:** keputusan, cara berbicara dengan tamu, dan memimpin staf.

---

## 2. Ringkasan fitur yang direkomendasikan

Fitur 1 adalah dasar. Fitur lain tidak akurat jika fitur 1 belum benar.

| No. | Fitur | Peran RCIS | Status | Usaha |
|---|---|---|---|---|
| 1 | Status meja akurat | Mata | ✅ (19 Nov, belum diuji di kamera) | Sedang |
| 2 | Papan tugas langsung | Mata + Pelapor | 🆕 | Sedang |
| 3 | Waktu tunggu disapa | Stopwatch | 🆕 | Sedang |
| 4 | Waktu tunggu makanan | Stopwatch | ✅ | – |
| 5 | Waktu meja dibersihkan | Stopwatch | 🆕 | Sedang |
| 6 | Tamu memanggil (angkat tangan) | Mata | 🆕 | Besar |
| 7 | Peringatan Telegram | Pelapor | 🟡 Sebagian (makanan telat, mesin offline) | Kecil |
| 8 | Laporan harian Telegram | Pelapor | ✅ (19 Nov) | Kecil |
| 9 | Skor layanan harian | Pelapor | 🆕 | Kecil |
| 10 | Riwayat meja (untuk komplain) | Stopwatch | 🟡 Di Telegram (`/meja N`), belum di web | Kecil |
| 11 | Saran jumlah pelayan | Perencana | 🆕 | Sedang |

Usaha: kecil ± 1 hari, sedang ± 2–4 hari, besar ± 1 minggu.

---

## 3. Penjelasan setiap fitur

### Fitur 1 — Status meja akurat 🟡

**Apa ini:** denah yang menunjukkan setiap meja sedang kosong, terisi, menunggu makanan, atau kotor.

**Masalah manajer:** manajer harus berkeliling untuk tahu meja mana yang terisi.

**Kondisi sekarang:**
- Denah sudah ada di dashboard.
- Aturan duduk sekarang: kaki tamu berada di area meja dan diam selama 30 detik.
- Masalahnya, posisi kaki yang terbaca kamera sering bergeser, jadi meja jarang berubah menjadi "terisi".

**Cara kerja yang baru:**
- Tamu dianggap duduk jika kotak badannya menempel ke kotak meja selama ± 5 detik.
- Meja dianggap kosong lagi jika tidak ada yang menempel selama ± 60 detik.
- Meja tetap dikenali otomatis oleh model (tidak perlu digambar).

**Contoh tampilan:**

```
┌────────┐ ┌────────┐ ┌────────┐
│ Meja 1 │ │ Meja 2 │ │ Meja 3 │
│ Terisi │ │ Kosong │ │ Kotor  │
│ 3 org  │ │        │ │ 6 mnt  │
└────────┘ └────────┘ └────────┘
```

**Syarat:** –

**Risiko:** orang yang berdiri lama di samping meja bisa dikira duduk.

---

### Fitur 2 — Papan tugas langsung 🆕

**Apa ini:** daftar tugas yang dibuat otomatis oleh RCIS, berisi meja mana yang perlu diurus sekarang. Ini fitur utama yang menggantikan kebiasaan manajer berkeliling.

**Masalah manajer:** manajer tidak bisa melihat semua meja sekaligus, apalagi saat sibuk.

**Cara kerja:**
- RCIS memeriksa semua meja setiap beberapa detik.
- Jika ada yang melewati batas waktu, muncul satu baris tugas.
- Tugas diurutkan dari yang paling lama menunggu.
- Tugas **hilang sendiri** saat masalahnya selesai: pelayan datang, makanan sampai, atau meja bersih. Tidak ada tombol yang perlu ditekan.

**Contoh tampilan:**

```
TUGAS SEKARANG
🔴 Meja 3   Belum disapa pelayan     7 mnt
🔴 Meja 5   Tamu memanggil           1 mnt
🟠 Meja 1   Makanan belum datang    18 mnt
🟠 Meja 2   Belum dibersihkan        9 mnt
```

**Syarat:** fitur 1. Isi tugas bertambah seiring fitur 3, 5, dan 6 selesai.

**Risiko:** jika deteksi sering salah, pelayan berhenti percaya pada papan tugas. Batas waktu dibuat agak longgar di awal.

---

### Fitur 3 — Waktu tunggu disapa 🆕

**Apa ini:** berapa menit tamu duduk sebelum didatangi pelayan untuk pertama kali.

**Masalah manajer:** tamu yang lama tidak disapa adalah penyebab komplain yang paling umum, dan sering tidak terlihat oleh manajer.

**Cara kerja:**
- Waktu mulai: tamu duduk (fitur 1).
- Waktu selesai: orang yang dikenali sebagai pelayan pertama kali mendekati meja itu.
- Pelayan dikenali dengan salah satu cara:
  - keluar dari zona dapur (zona ini kamu gambar sekali);
  - terdeteksi model sebagai pelayan (berseragam);
  - mendatangi 3 meja atau lebih.

**Contoh tampilan:** kartu "Rata-rata tunggu disapa: 4 mnt", dan kolom per meja.

**Syarat:** fitur 1, zona dapur digambar.

**Risiko:** pelayan berbaju bebas yang tidak pernah lewat dapur bisa dikira tamu.

---

### Fitur 4 — Waktu tunggu makanan ✅

**Apa ini:** berapa menit dari tamu duduk sampai makanan datang. Ini fitur nomor 4 dari daftar kamu.

**Masalah manajer:** tidak tahu apakah dapur lambat, kecuali tamu komplain.

**Cara kerja:**
- Model mengenali piring berisi makanan di atas meja.
- Piring harus terlihat minimal 3 detik supaya tidak salah baca.
- Piring yang sudah ada sebelum tamu duduk tidak dihitung.

**Contoh tampilan:** kartu "Rata-rata tunggu makanan: 15 mnt", dan kolom per meja.

**Syarat:** sudah jalan, tapi baru akurat setelah fitur 1 diperbaiki.

**Risiko:** makanan yang tertutup badan tamu atau pelayan terlambat terbaca.

---

### Fitur 5 — Waktu meja dibersihkan 🆕

**Apa ini:** berapa menit meja dibiarkan kotor setelah tamu pergi. Ini fitur nomor 3 dari daftar kamu.

**Masalah manajer:** meja kotor dibiarkan lama, padahal tamu baru menunggu meja.

**Cara kerja:**
- Waktu mulai: tamu terakhir pergi dari meja.
- Waktu selesai: pelayan mendatangi meja **dan** piring tidak terlihat lagi.
- Selama menunggu, status meja di denah menjadi "kotor".

**Contoh tampilan:** kartu "Rata-rata meja dibersihkan: 6 mnt", dan status "Kotor 6 mnt" di denah.

**Syarat:** fitur 1, zona dapur, dan kemungkinan dataset piring kosong.

**Risiko:** model sekarang dilatih untuk piring **berisi makanan**. Piring kosong atau kotor bisa tidak terlihat, sehingga meja dianggap bersih terlalu cepat. Jika terjadi, perlu label ± 300–500 gambar piring kosong dari video sendiri, lalu training ulang di Kaggle.

---

### Fitur 6 — Tamu memanggil (angkat tangan) 🆕

**Apa ini:** RCIS tahu saat tamu mengangkat tangan memanggil pelayan.

**Masalah manajer:** tamu melambai, tapi tidak ada pelayan yang melihat.

**Cara kerja:**
- Memakai model pose (YOLO11-pose). Model ini membaca titik tubuh: bahu, siku, dan pergelangan tangan.
- Model ini sudah jadi dari Ultralytics, jadi **tidak perlu training**.
- Tamu yang duduk dan mengangkat tangan lebih tinggi dari bahu selama 2 detik atau lebih dianggap memanggil.
- Dicatat juga berapa lama sampai pelayan datang ke meja itu.

**Contoh tampilan:** baris 🔴 "Meja 5: tamu memanggil" di papan tugas, dan meja berkedip di denah.

**Syarat:** fitur 1, model pose diunduh dan dikonversi ke CoreML supaya ringan.

**Risiko:**
- Tamu yang meregangkan badan atau memotret makanan bisa dikira memanggil.
- Tangan yang tertutup orang lain tidak terlihat.
- Beban Mac bertambah, jadi kecepatannya perlu diukur.

**Catatan:** ini fitur paling menarik untuk demo, karena penonton bisa langsung mencoba di depan kamera.

---

### Fitur 7 — Peringatan Telegram 🆕

**Apa ini:** pesan Telegram ke HP manajer untuk masalah yang paling mendesak. Ini fitur nomor 6 dari daftar kamu.

**Masalah manajer:** manajer tidak selalu melihat dashboard.

**Cara kerja:**
- Isinya sama dengan tugas 🔴 di papan tugas.
- Satu masalah di satu meja hanya dikirim sekali, supaya tidak mengganggu.
- Pesan hanya berisi nama meja dan waktu, tanpa foto.

**Batas waktu usulan** (bisa diubah):

| Kejadian | Batas |
|---|---|
| Tamu belum disapa | > 5 menit |
| Makanan belum datang | > 20 menit |
| Meja belum dibersihkan | > 10 menit |
| Panggilan tamu tidak direspons | > 2 menit |

**Contoh pesan:**

```
⚠️ Meja 7: tamu duduk 5 menit, belum disapa pelayan.
```

**Syarat:** fitur 2. Token Telegram sudah ada.

**Risiko:** peringatan palsu yang terlalu sering membuat pesan diabaikan.

---

### Fitur 8 — Laporan harian Telegram 🆕

**Apa ini:** rekap otomatis yang dikirim ke Telegram setiap malam setelah restoran tutup.

**Masalah manajer:** laporan harian ditulis manual dari ingatan.

**Cara kerja:**
- Dikirim otomatis 30 menit setelah jam tutup.
- Berisi angka hari itu, dibandingkan dengan hari yang sama minggu lalu.
- Versi awal bisa langsung dibuat dari data yang sudah ada (jumlah tamu, jam ramai, tunggu makanan). Isinya bertambah saat fitur lain selesai.

**Contoh pesan:**

```
📊 Rekap Rabu, 19 Nov
Pengunjung    : 64 (naik 12% dari Rabu lalu)
Jam ramai     : 12:00 dan 19:00
Tunggu disapa : rata-rata 4 mnt
Tunggu makanan: rata-rata 15 mnt
Meja dibersihkan: rata-rata 6 mnt
Skor layanan  : 82
```

**Syarat:** – (bisa dibuat sekarang).

**Risiko:** kecil.

---

### Fitur 9 — Skor layanan harian 🆕

**Apa ini:** satu angka 0–100 yang menjawab "hari ini layanan kita bagus atau tidak?".

**Masalah manajer:** banyak angka, tapi sulit disimpulkan.

**Cara kerja:**
- Ada tiga bagian dengan bobot sama:

  | Bagian | Target usulan |
  |---|---|
  | Tamu disapa cepat | < 5 menit |
  | Makanan datang cepat | < 20 menit |
  | Meja dibersihkan cepat | < 10 menit |

- Setiap bagian dihitung sebagai persentase meja yang memenuhi target.
- Skor adalah rata-rata dari tiga persentase itu.
- Contoh: disapa 90%, makanan 85%, bersih 70%. Skornya (90 + 85 + 70) ÷ 3 = 82.

**Contoh tampilan:** kartu besar "Skor layanan 82", dengan keterangan bagian yang paling rendah.

**Syarat:** fitur 3, 4, dan 5.

**Risiko:** target harus disepakati dengan pemilik restoran. Restoran cepat saji dan restoran keluarga punya target berbeda.

---

### Fitur 10 — Riwayat meja (untuk komplain) 🆕

**Apa ini:** catatan urutan kejadian di satu meja, untuk menjawab komplain dengan data.

**Masalah manajer:** tamu komplain "saya menunggu 40 menit!", tapi manajer tidak punya bukti.

**Cara kerja:**
- Manajer memilih meja dan jam di dashboard.
- RCIS menampilkan waktu setiap titik siklus meja.
- Hanya teks dan jam. Tidak ada video atau foto yang disimpan.

**Contoh tampilan:**

```
Meja 5, Rabu 19 Nov
12:02  Tamu duduk (3 orang)
12:09  Disapa pelayan     (7 mnt)
12:41  Makanan datang     (39 mnt sejak duduk)
13:15  Tamu pergi
13:22  Meja bersih        (7 mnt)
```

**Syarat:** fitur 3 dan 5.

**Risiko:** kecil. Catatan sesi meja disimpan 30 hari.

---

### Fitur 11 — Saran jumlah pelayan 🆕

**Apa ini:** saran berapa pelayan yang dibutuhkan per jam, berdasarkan pola tamu.

**Masalah manajer:** jadwal disusun dari perasaan. Ada jam pelayan kewalahan, ada jam pelayan menganggur.

**Cara kerja:**
- RCIS menghitung rata-rata tamu per jam pada hari yang sama selama 4 minggu terakhir. Contoh: rata-rata semua hari Sabtu.
- Saran pelayan = perkiraan tamu ÷ target tamu per pelayan. Usulan target: 10 tamu per pelayan, bisa diubah.
- Hanya angka gabungan. Pelayan tidak dinilai per orang.

**Contoh tampilan:**

```
Sabtu depan
11–12   2 pelayan
12–14   3 pelayan   (biasanya 2)
14–17   1 pelayan
```

**Syarat:** data minimal 4 minggu.

**Risiko:** hari libur nasional dan acara khusus tidak terbaca dari pola biasa.

---

## 4. Fitur yang sudah ada

| Fitur | Penjelasan singkat |
|---|---|
| Deteksi dan pelacakan orang | YOLO11s di Neural Engine Mac. Setiap orang diberi nomor sementara supaya geraknya bisa diikuti |
| Jumlah pelanggan | Dihitung dari orang yang terlihat ≥ 10 detik. Hilang > 20 detik = pergi. Pelayan tidak dihitung |
| Grafik pelanggan per jam | Masuk dan keluar per jam, atau per hari untuk 7/30 hari |
| Jam paling ramai | Jam dengan tamu masuk terbanyak |
| Orang di dalam sekarang | Diperbarui setiap 5 detik |
| Meja otomatis | Model mengenali meja sendiri, diperbarui setiap 5 menit. Meja boleh dipindah tanpa menggambar ulang |
| Denah dan status meja | Kosong, terisi, atau menunggu makanan (🟡 belum akurat, lihat fitur 1) |
| Waktu tunggu makanan | Lihat fitur 4 |
| Meja paling sering dipakai | Urutan meja berdasarkan jumlah sesi, lama duduk, dan tunggu makanan |
| Pelayan vs tamu | Dari seragam, zona dapur, atau mendatangi ≥ 3 meja |
| Video kamera langsung | Gambar kamera di dashboard, dengan link aman |
| Unduh rekap | File CSV yang terbuka rapi di Excel |
| Login dan pengguna | `admin` mengatur akun, `petugas` hanya melihat |
| Tema terang/gelap | Pilihan disimpan di browser |
| Tanda online/offline | Memberi tahu jika mesin berhenti mengirim data |
| Penyimpanan aman | Data ditahan jika MySQL putus, backup setiap 1 jam, data lama dihapus otomatis (30 hari / 365 hari) |

---

## 5. Fitur yang dikurangi

### 5.1 Disembunyikan dari dashboard 💤

Data tetap dicatat dan ikut di file unduhan. Fitur ini bisa ditampilkan lagi kapan saja.

| Fitur | Alasan |
|---|---|
| Jenis rombongan (sendiri / berdua / kelompok / rombongan) | Bukan fitur pilihanmu |
| Gender | Akurasi 81%, kurang berguna untuk manajer |
| Arah datang / pintu | Garis pintu belum digambar |
| Area ruangan | Ruang uji kecil |
| Heatmap | Kurang jelas untuk keputusan sehari-hari |
| Alert keamanan (zona terlarang, di luar jam buka) | Masih aktif di mesin. Bisa dimasukkan ke papan tugas |
| Maks. orang bersamaan, rata-rata lama tinggal | Mirip angka lain yang sudah tampil |

### 5.2 Dihapus atau ditolak ❌

| Fitur | Alasan |
|---|---|
| Jumlah orang duduk | Permintaanmu |
| Kasus kantor | Project khusus restoran sejak 16 November 2026 |
| Meja digambar tangan, nomor meja tetap | Meja sering dipindah |
| Meja dari model umum COCO | Diuji: 0 meja terdeteksi |
| Pengenalan wajah, tebakan usia/keluarga/pasangan | Melanggar privasi |
| Nilai kinerja per pelayan | Melanggar privasi, dan sistem tidak mengenali orang |
| Loitering (orang berdiam lama) | Di restoran tamu memang lama diam |
| Dashboard lama Python + SQLite | Diganti Laravel + MySQL |
| Dataset Ramada | Merusak kelas meja |

---

## 6. Ide cadangan

Ide di bawah ini bagus, tapi tidak masuk rekomendasi utama supaya pekerjaan tetap fokus.

| Ide | Isinya | Alasan ditunda |
|---|---|---|
| Antrean di pintu | Tamu menunggu di pintu, dengan perkiraan kapan meja kosong | Perlu zona pintu, dan orang yang menunggu jemputan bisa dikira antre |
| Lantai tanpa pelayan | Ada tamu, tapi tidak ada pelayan di area makan ≥ 5 menit | Bisa ditambahkan ke papan tugas setelah zona dapur digambar |
| Saran meja | Daftar meja kosong yang sudah bersih untuk tamu baru | Butuh fitur 5 dulu |
| Kursi terbuang | Meja 4 kursi yang sering diisi 1–2 orang | Butuh data cukup lama |
| Perkiraan ramai besok | Perkiraan tamu besok per jam | Butuh data 4 minggu |
| Orang jatuh | Peringatan saat ada yang terjatuh | Mudah salah (orang membungkuk atau mengepel) |
| Integrasi kasir (POS) | Omzet per kursi, lama masak per menu | Restoran harus punya POS dengan API |

---

## 7. Urutan kerja

| Langkah | Pekerjaan | Oleh |
|---|---|---|
| 1 | Simpan pekerjaan sekarang (commit lokal) | Claude |
| 2 | Fitur 1: status meja akurat | Claude |
| 3 | Uji di ruangan dengan database sementara (`bash scripts/uji.sh`) | Kamu + Claude |
| 4 | Fitur 8: laporan harian Telegram (bisa langsung) | Claude |
| 5 | Gambar zona dapur (`.venv/bin/python scripts/draw_zones.py --source rtsp`) | Kamu |
| 6 | Fitur 3 dan 5: tunggu disapa, meja dibersihkan | Claude |
| 7 | Fitur 2 dan 7: papan tugas, peringatan Telegram | Claude |
| 8 | Fitur 9 dan 10: skor layanan, riwayat meja | Claude |
| 9 | Fitur 6: tamu memanggil | Claude |
| 10 | Fitur 11: saran jumlah pelayan (setelah 4 minggu data) | Claude |

### Paket demo yang disarankan

Empat fitur ini paling mudah dipahami saat presentasi:

1. Papan tugas langsung (fitur 2)
2. Tamu memanggil (fitur 6)
3. Riwayat meja (fitur 10)
4. Laporan harian Telegram (fitur 8)

---

## 8. Yang perlu kamu putuskan

1. Apakah penjelasan peran manajer di bagian 1 sudah jelas?
2. Dari 11 fitur rekomendasi, mana yang dipilih dan mana yang dibuang?
3. Apakah ada ide cadangan (bagian 6) yang ingin dinaikkan ke rekomendasi?
4. Berapa batas waktu yang dipakai: disapa 5 menit, makanan 20 menit, bersih 10 menit?
5. Siapa penerima Telegram: pemilik, manajer, atau grup pelayan?
6. Apakah model pose (fitur 6) boleh ditambahkan, walau beban Mac bertambah?

---

## Lampiran: batasan privasi

- Tidak ada pengenalan wajah dan tidak ada identifikasi orang per orang.
- Potongan gambar orang tidak disimpan.
- Database hanya berisi angka dan waktu.
- Foto alert diburamkan di bagian kepala.
- Sistem tidak menebak usia, keluarga, pasangan, atau teman.
- Pelayan tidak dinilai per orang. Semua angka staf berupa angka gabungan.
- Restoran wajib memasang pemberitahuan "area diawasi CCTV" (UU PDP No. 27/2022).
