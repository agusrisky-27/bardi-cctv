# Unggah data CCTV baru ke Roboflow

Untuk rekan tim dan AI agent-nya (agy / Antigravity). Tugasnya: unggah rekaman CCTV baru dari SSD ke Roboflow, **tanpa mengunggah ulang data yang sudah ada di sana**. Label dan training dikerjakan nanti oleh Risky (label di Roboflow, training di Kaggle).

## 1. Yang SUDAH diunggah (jangan diunggah lagi)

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

## 2. Yang BELUM diunggah (ini yang diunggah sekarang)

- Baba Bistro: tanggal atau kamera lain yang tidak ada di tabel di atas (misalnya A5 13, 14, 16, 17 Juli; A16 selain 11 Juli; kamera lain).
- CCTV dapur (semua): belum ada sama sekali.
- Social Monkey (Monkey Forest): batch 7 November 2026 (`A1`, `A2`, `A3`, `A14`) sudah diunggah ke `rcis/social-monkey` (izin pemilik: sudah ada). Kamera atau tanggal lain belum diunggah.

Nama file data baru bisa berbeda dari format DVR di atas. Ambil semua video (`.mp4`, `.avi`, `.mkv`, `.mov`) dan foto (`.jpg`, `.png`) di folder dan subfoldernya.

## 3. Tujuan di Roboflow

Workspace **`rcis`**. Semua project **Private** (wajah tamu terlihat). Jangan pernah Public atau ke Roboflow Universe.

| Data | Project | Kalau belum ada |
|---|---|---|
| Ruang makan Baba Bistro | `baba-bistro` | sudah ada |
| CCTV dapur | `dapur-cctv` | buat: Object Detection, Private |
| Social Monkey | `social-monkey` | sudah ada (`Private`) |

Nama project di URL bisa mendapat akhiran dari Roboflow (misalnya `dapur-cctv-abcde`). Pakai nama persis dari URL.

## 4. Cara unggah (untuk agy)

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

## 5. Dilarang

- Video, frame, atau kunci ke git / GitHub / Google Drive publik.
- Project atau dataset Public.
- Mulai training. Training hanya lewat notebook `colab/` yang dijalankan Risky.


## 6. Rekaman HDD 14 Des 2026 (dikerjakan di Mac Risky)

HDD Fajar dicolok ke Mac. Frame diambil langsung dari HDD (video tidak disalin): `sample_frames.py --every 30 --prelabel --channel chNN`, keluaran `data/frames/<folder>_<chNN>`. Total 99 jam video, paling banyak 12.210 frame (dihitung 15 Des). Setelah diunggah dan tercatat di `data/unggahan_roboflow/`, frame di Mac boleh dihapus.

### 6.1 Daftar folder HDD (volume `CCTV`, folder `Senin 14-12-26`)

Jam di nama file = jam DVR. Klip Juli (Baba Bistro) sudah jam asli. Social Monkey: jam DVR **7 jam di belakang** (00:00 DVR = 07:00 asli), jadi folder 00:00–08:59 = 07:00–15:59 asli.

#### 6.1.1 Set uji (JANGAN dilabel / diunggah / ditraining)

1. `A5 A14 A16_20JUL_1500_2100`: Baba Bistro, 20 Juli 2026, 16:00–±21:00. `ch05` 26 klip (A5, lantai 1 depan), `ch14` 6 klip (A14, bar), `ch16` 142 klip (A16, lantai 1 belakang + depan dapur). Salinan sudah ada di Mac Risky (`data/videos/fajar_14des/`). Catatan manual Fajar untuk folder ini disimpan Risky sebagai `data/eval/gold_20jul_fajar.yaml`.

#### 6.1.2 Baba Bistro (project Roboflow `baba-bistro`)

1. `A5_06JUL_1700-2300`: `ch05`, 124 klip, 6 Juli 17:00–22:58. Split **train**.
2. `A5_07JUL_1700-2300`: `ch05`, 77 klip, 7 Juli 17:00–22:58. Split **train**.
3. `A5_08JUL_1700-2200` (di Drive bernama `A5_08DEC_1700-2200`, isinya tetap 8 Juli): `ch05`, 60 klip, 17:00–21:58. Split **valid**.
4. `A16_06JUL_1500-2300`: `ch16`, 284 klip, 6 Juli 17:00–22:58. Split **train**.
5. `A16_07JUL_1700-2300`: `ch16`, 308 klip, 7 Juli 17:00–22:58. Split **train**.
6. `A16_08JUL_1700-2200`: `ch16`, 174 klip, 8 Juli 17:00–21:58. Split **valid**.

#### 6.1.3 Social Monkey (project Roboflow `social-monkey`)

1. `SOCIAL_A1 A2 A3_11NOV_0000-0859`: `ch01` 586 klip, `ch02` 573 klip, `ch03` 42 klip, 11 Nov. Split **train**.
2. `SOCIAL_A12 A14_11NOV`: `ch12` 390 klip, `ch14` 416 klip, 11 Nov. Split **train**.
3. `SOCIAL_A1 A2 A3_12NOV_0000_0859`: `ch01` 663 klip, `ch02` 645 klip, 12 Nov. Split **valid**.
4. `SOCIAL_A12 A14_12NOV_0000-0859`: `ch12` 482 klip, `ch14` 416 klip, 12 Nov. Split **valid**.

Kenapa split per hari: frame dari menit yang sama sangat mirip. Kalau train/valid dibagi acak, frame kembar masuk ke dua sisi dan nilai valid terlihat bagus padahal palsu. Satu hari penuh untuk valid = ujian yang jujur.

Jumlah klip di atas dicek di HDD 15 Des (sama dengan daftar Drive).

### 6.2 Label di Roboflow

Siapa melabel batch mana ditulis dulu di grup tim supaya tidak dobel.

#### 6.2.1 Isi Roboflow sekarang (dicek lewat API 15 Des)

1. `baba-bistro`: 1.525 gambar berlabel (kotak: `waiter` 2.235, `table` 12.201, `plate_food` 1.236), versi terakhir 4.
2. `social-monkey`: 1.355 gambar berlabel (kotak: `waiter` 852, `table` 8.162, `plate_food` 949), versi terakhir 4, semua `train` (belum ada `valid`).
3. Kelas yang dibutuhkan sudah lengkap, **jangan menambah kelas baru**:
   1. detektor restoran memakai ketiga kelas;
   2. model orang dilabel otomatis oleh model "guru" dari frame yang sama, jadi orang biasa (tamu) **tidak** dilabel;
   3. model staf memakai kotak `waiter`: setiap orang tanpa kotak `waiter` dianggap tamu. **Staf yang terlewat = model belajar staf itu tamu.**
4. Kelas paling kurang: `plate_food` (piring jauh lebih sedikit dari meja). Utamakan membetulkan dan menambah kotak piring.

#### 6.2.2 Aturan label per kelas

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

#### 6.2.3 Cara kerja

1. Buka Annotate, pilih batch. Gambar datang dengan kotak usulan model (belum masuk dataset).
2. Per gambar: hapus kotak salah, betulkan kotak yang meleset, tambah yang terlewat. Fokus: piring dibawa pelayan, semua staf, meja tertutup orang.
3. Selesai satu gambar: setujui / tambahkan ke dataset dengan split sesuai 6.1 (8 Juli dan 12 Nov = `valid`, lainnya `train`).
4. Jangan memakai Label Assist / Auto Label / Smart Polygon Roboflow (memakan kredit).
5. Setelah ±50 gambar pertama: kirim 3 contoh hasil label ke Risky untuk menyamakan aturan sebelum lanjut.
6. Setiap selesai satu batch: catat nama batch, jumlah gambar, dan jumlah kotak per kelas (terlihat di halaman project).

### 6.3 Buat versi dataset

1. Setelah semua batch satu project selesai dilabel: Generate, buat versi baru.
2. Preprocessing dan augmentasi: **samakan dengan versi 4 project yang sama** (dicek lewat API: preprocessing hanya Auto-Orient, **tanpa Resize**; augmentasi Brightness + Flip, ±3 gambar per frame). Jangan menambah Resize ke 640: training memakai 960 dan piring kecil hilang di 640.
3. Catat nomor versi baru dan jumlah gambar train/valid. Catat.
4. Yang dilakukan Risky + Claude setelah itu : menambah `("rcis", "baba-bistro", None)` ke `DATASETS` dan nomor versi ke `PIN` di `colab/train_restaurant_detector*.ipynb`, menjalankan training di Colab, ekspor CoreML di Mac, lalu menguji di folder 20 Juli.

### 6.4 Folder uji 20 Juli

1. Hanya dipakai untuk uji di Mac (`data/videos/fajar_14des/`), tidak pernah diambil frame-nya untuk training.
2. Catatan manual Fajar yang masih kosong:
   1. rombongan 1: jam minuman sampai (16:45–16:57) dan makanan sampai (±16:57:30) di A5;
   2. rombongan 3: jam makanan sampai (±20:32) di A16;
   3. jam pulang ketiga rombongan (kalau sebelum ±21:00; rekaman berakhir ±21:00);
   4. Orderbil 20 Juli: jam pesanan masuk sistem untuk ketiga meja.
3. Tambahan dari Fajar dimasukkan ke `data/eval/gold_20jul_fajar.yaml`.

## 7. Laporan setelah selesai

Tulis di grup dan tambahkan ke tabel bagian 1 file ini (lalu commit + push file ini saja):

- project, nama batch, jumlah gambar, tanggal rekaman, nama kamera;
- untuk Social Monkey: izin pemilik sudah ada atau belum.
