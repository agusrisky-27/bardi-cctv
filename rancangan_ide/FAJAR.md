# FAJAR.md: tugas data rekaman HDD 14 Des 2026 (unggah, label, uji)

Untuk Fajar (tim data) dan agen Claude yang dipakai Fajar. Dibuat 15 Des 2026 oleh Risky + Claude (agen A).
Agen: baca seluruh file ini sebelum menjalankan apa pun, kerjakan berurutan, dan berhenti di setiap titik "LAPOR KE RISKY".

## 1. Tujuan

1. Semua rekaman baru di HDD Fajar (11 folder, sama dengan folder Drive "Senin 14-12-26") dipakai untuk membuat model ruang makan lebih bagus.
2. 10 folder = bahan training. Semua klipnya diambil frame-nya, diunggah ke Roboflow, dilabel, lalu dipakai training di Colab.

**Pembagian sejak 15 Des sore:** HDD dicolok ke Mac Risky. **Claude di Mac Risky** mengerjakan bagian 5 (ambil frame, 1 per 30 detik dari 99 jam video, paling banyak 12.210 frame) dan bagian 6 (unggah). **Fajar mengerjakan bagian 7 (label) dan bagian 9 (catatan uji 20 Juli).** Bagian 4 sampai 6 tetap ditulis lengkap untuk dipakai bila Fajar perlu mengulang dari laptopnya.
3. 1 folder (20 Juli) = bahan uji. Tidak pernah dilabel untuk training, tidak pernah diunggah. Dipakai untuk menguji model lama dan model baru lawan catatan manual Fajar.

## 2. Aturan wajib (dilanggar = data bocor atau nilai uji palsu)

1. Repo GitHub `cctv` publik. **Jangan pernah commit/push** video, frame, folder `data/`, file `.env`, atau kunci API. Sebelum commit apa pun, jalankan `git status` dan pastikan tidak ada file dari `data/`.
2. Frame berisi wajah tamu: hanya boleh ke project Roboflow **private** workspace `rcis`. Tidak ke Drive publik, chat, atau layanan lain.
3. **Jangan training di laptop**, walau 1 epoch. Training hanya lewat notebook `colab/` yang dijalankan Risky.
4. **Jangan hapus, pindah, rename, atau ubah apa pun di HDD.** Skrip hanya membaca dari HDD; hasil ditulis ke `data/frames/` di laptop.
5. Folder **`A5 A14 A16_20JUL_1500_2100`** = set uji: jangan diambil frame-nya, jangan diunggah, jangan dilabel. Skrip unggah menolak folder ini.
6. Kunci `ROBOFLOW_API_KEY_TIM` diminta ke Risky lewat pesan pribadi, ditulis di `.env`, tidak pernah ditampilkan atau disalin ke file lain.
7. Izin pemilik Baba Bistro dan Social Monkey untuk mengunggah rekaman ke Roboflow private **sudah ada** (dikonfirmasi Risky 15 Des). Tetap hanya ke workspace `rcis`, tidak ke tempat lain.
8. Ragu = berhenti dan tanya Risky. Jangan menebak nama project, kamera, atau keputusan label.

## 3. Daftar folder di HDD

Jam di nama file = jam DVR. Klip Juli (Baba Bistro) sudah jam asli. Social Monkey: jam DVR **7 jam di belakang** (00:00 DVR = 07:00 asli), jadi folder 00:00–08:59 = 07:00–15:59 asli.

### 3.1 Set uji (JANGAN dilabel / diunggah / ditraining)

1. `A5 A14 A16_20JUL_1500_2100`: Baba Bistro, 20 Juli 2026, 16:00–±21:00. `ch05` 26 klip (A5, lantai 1 depan), `ch14` 6 klip (A14, bar), `ch16` 142 klip (A16, lantai 1 belakang + depan dapur). Salinan sudah ada di Mac Risky (`data/videos/fajar_14des/`). Catatan manual Fajar untuk folder ini disimpan Risky sebagai `data/eval/gold_20jul_fajar.yaml`.

### 3.2 Baba Bistro (project Roboflow `baba-bistro`)

1. `A5_06JUL_1700-2300`: `ch05`, 124 klip, 6 Juli 17:00–22:58. Split **train**.
2. `A5_07JUL_1700-2300`: `ch05`, 77 klip, 7 Juli 17:00–22:58. Split **train**.
3. `A5_08JUL_1700-2200` (di Drive bernama `A5_08DEC_1700-2200`, isinya tetap 8 Juli): `ch05`, 60 klip, 17:00–21:58. Split **valid**.
4. `A16_06JUL_1500-2300`: `ch16`, 284 klip, 6 Juli 17:00–22:58. Split **train**.
5. `A16_07JUL_1700-2300`: `ch16`, 308 klip, 7 Juli 17:00–22:58. Split **train**.
6. `A16_08JUL_1700-2200`: `ch16`, 174 klip, 8 Juli 17:00–21:58. Split **valid**.

### 3.3 Social Monkey (project Roboflow `social-monkey`)

1. `SOCIAL_A1 A2 A3_11NOV_0000-0859`: `ch01` 586 klip, `ch02` 573 klip, `ch03` 42 klip, 11 Nov. Split **train**.
2. `SOCIAL_A12 A14_11NOV`: `ch12` 390 klip, `ch14` 416 klip, 11 Nov. Split **train**.
3. `SOCIAL_A1 A2 A3_12NOV_0000_0859`: `ch01` 663 klip, `ch02` 645 klip, 12 Nov. Split **valid**.
4. `SOCIAL_A12 A14_12NOV_0000-0859`: `ch12` 482 klip, `ch14` 416 klip, 12 Nov. Split **valid**.

Kenapa split per hari: frame dari menit yang sama sangat mirip. Kalau train/valid dibagi acak, frame kembar masuk ke dua sisi dan nilai valid terlihat bagus padahal palsu. Satu hari penuh untuk valid = ujian yang jujur.

Jumlah klip di atas dari daftar Drive (dicek 15 Des). Kalau isi HDD berbeda, **LAPOR KE RISKY** sebelum lanjut.

## 4. Siapkan laptop (sekali)

1. Ambil kode: `git clone` repo `cctv` (atau `git pull` kalau sudah ada). Pastikan ada `scripts/sample_frames.py` dengan opsi `--every` dan `--channel`, dan `scripts/unggah_roboflow.py`.
2. Python 3.12 + venv + paket, ikuti `rancangan_ide/MULAI_DI_LAPTOP_BARU.md` langkah 1 sampai 3. Perintah Python di bawah memakai venv: Windows `.venv\Scripts\python`, Mac/Linux `.venv/bin/python`.
3. Model untuk pre-label: `python scripts/ambil_data.py <link folder Drive deteksi dari Risky>`. Wajib ada `models/restaurant_detector.pt`.
4. Salin `.env.example` ke `.env`, isi `ROBOFLOW_API_KEY_TIM` (dari Risky). Cek terisi tanpa menampilkan isinya.
5. Colok HDD. Catat path-nya (Windows misalnya `E:\`, Mac `/Volumes/<nama>`). Path berisi spasi: selalu pakai tanda kutip.
6. Cek: `PYTHONPATH=src python -m pytest -q tests/unit/test_video_source.py tests/unit/test_unggah_roboflow.py` harus lulus semua. Windows PowerShell: `$env:PYTHONPATH="src"` dulu.

## 5. Ambil frame dari semua klip

1. Satu perintah per folder per kamera. Pola:
   `python scripts/sample_frames.py "<HDD>/<folder>" --channel <chNN> --every 30 --prelabel --out "data/frames/<folder tanpa spasi>_<chNN>"`
2. Artinya: 1 frame tiap 30 detik dari **setiap** klip; di tiap titik dipilih yang paling tajam dari 3 frame berjarak 0,5 detik; frame yang hampir sama dengan sebelumnya dibuang; `--prelabel` menambah kotak usulan (`table`, `plate_food`, `waiter`) dari model sekarang.
3. Daftar lengkap (Baba Bistro dulu):
   1. `A5_06JUL_1700-2300` `--channel ch05`, out `data/frames/A5_06JUL_ch05`
   2. `A5_07JUL_1700-2300` `--channel ch05`, out `data/frames/A5_07JUL_ch05`
   3. `A5_08JUL_1700-2200` `--channel ch05`, out `data/frames/A5_08JUL_ch05`
   4. `A16_06JUL_1500-2300` `--channel ch16`, out `data/frames/A16_06JUL_ch16`
   5. `A16_07JUL_1700-2300` `--channel ch16`, out `data/frames/A16_07JUL_ch16`
   6. `A16_08JUL_1700-2200` `--channel ch16`, out `data/frames/A16_08JUL_ch16`
   7. `SOCIAL_A1 A2 A3_11NOV_0000-0859` tiga kali: `ch01`, `ch02`, `ch03`, out `data/frames/SM_11NOV_ch01` dan seterusnya
   8. `SOCIAL_A12 A14_11NOV` dua kali: `ch12`, `ch14`, out `data/frames/SM_11NOV_ch12`, `SM_11NOV_ch14`
   9. `SOCIAL_A1 A2 A3_12NOV_0000_0859` dua kali: `ch01`, `ch02`, out `data/frames/SM_12NOV_ch01`, `SM_12NOV_ch02`
   10. `SOCIAL_A12 A14_12NOV_0000-0859` dua kali: `ch12`, `ch14`, out `data/frames/SM_12NOV_ch12`, `SM_12NOV_ch14`
4. Setiap perintah mencetak `N frame -> ...`. Catat N per kamera.
5. Laptop panas atau lambat: jalankan satu per satu, jangan paralel.
6. **LAPOR KE RISKY**: jumlah frame per kamera + total, dan 3 contoh gambar per kamera (kirim pribadi, bukan ke grup publik). Tunggu persetujuan sebelum unggah.

## 6. Unggah ke Roboflow

1. Mulai dari **satu kamera saja** (`data/frames/A5_06JUL_ch05`):
   `PYTHONPATH=src python scripts/unggah_roboflow.py data/frames/A5_06JUL_ch05 --project baba-bistro --batch A5_06JUL_ch05 --split train`
2. Buka Roboflow, workspace `rcis`, project `baba-bistro`: pastikan batch `A5_06JUL_ch05` muncul, gambar terlihat, dan kotak usulan ada di gambar yang punya kotak. Cek juga sisa kredit di Settings, Usage.
3. **LAPOR KE RISKY**: batch pertama berhasil atau error (kirim pesan error lengkapnya, tanpa kunci API), dan kredit sebelum/sesudah.
4. Setelah disetujui, unggah sisanya. `--split` mengikuti daftar bagian 3 (hari 8 Juli dan 12 Nov = `valid`, lainnya `train`). `--batch` = nama folder out. Project: `baba-bistro` untuk A5/A16, `social-monkey` untuk SM.
5. Koneksi putus: jalankan perintah yang sama lagi. Skrip mencatat file terkirim di `data/unggahan_roboflow/<project>.txt` dan hanya mengirim sisanya. Jangan hapus file catatan itu.
6. Biaya (Core Plan, per 1 kredit): unggah 10.000 gambar, simpan 5.000 gambar per bulan, buat versi 20.000 gambar. Fitur Label Assist / Auto Label Roboflow **jangan dipakai** (memakan kredit; kotak usulan sudah dibuat model kita).

## 7. Label di Roboflow (dikerjakan Fajar)

Pembagian: **Fajar melabel semua batch.** Risky memeriksa 50 gambar pertama dan sampel acak tiap batch. Kalau Risky ikut melabel, batch yang diambil Risky ditulis dulu di grup supaya tidak dobel.

### 7.1 Isi Roboflow sekarang (dicek lewat API 15 Des)

1. `baba-bistro`: 1.525 gambar berlabel (kotak: `waiter` 2.235, `table` 12.201, `plate_food` 1.236), versi terakhir 4.
2. `social-monkey`: 1.355 gambar berlabel (kotak: `waiter` 852, `table` 8.162, `plate_food` 949), versi terakhir 4, semua `train` (belum ada `valid`).
3. Kelas yang dibutuhkan sudah lengkap, **jangan menambah kelas baru**:
   1. detektor restoran memakai ketiga kelas;
   2. model orang dilabel otomatis oleh model "guru" dari frame yang sama, jadi orang biasa (tamu) **tidak** dilabel;
   3. model staf memakai kotak `waiter`: setiap orang tanpa kotak `waiter` dianggap tamu. **Staf yang terlewat = model belajar staf itu tamu.**
4. Kelas paling kurang: `plate_food` (piring jauh lebih sedikit dari meja). Utamakan membetulkan dan menambah kotak piring.

### 7.2 Aturan label per kelas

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

### 7.3 Cara kerja

1. Buka Annotate, pilih batch. Gambar datang dengan kotak usulan model (belum masuk dataset).
2. Per gambar: hapus kotak salah, betulkan kotak yang meleset, tambah yang terlewat. Fokus: piring dibawa pelayan, semua staf, meja tertutup orang.
3. Selesai satu gambar: setujui / tambahkan ke dataset dengan split sesuai bagian 3 (8 Juli dan 12 Nov = `valid`, lainnya `train`).
4. Jangan memakai Label Assist / Auto Label / Smart Polygon Roboflow (memakan kredit).
5. Setelah ±50 gambar pertama: **LAPOR KE RISKY** dengan 3 contoh hasil label. Risky memeriksa dan menyamakan aturan sebelum Fajar lanjut.
6. Setiap selesai satu batch: kirim ke Risky nama batch, jumlah gambar, dan jumlah kotak per kelas (terlihat di halaman project).

## 8. Buat versi dataset

1. Setelah semua batch satu project selesai dilabel: Generate, buat versi baru.
2. Preprocessing dan augmentasi: **samakan dengan versi 4 project yang sama** (dicek lewat API: preprocessing hanya Auto-Orient, **tanpa Resize**; augmentasi Brightness + Flip, ±3 gambar per frame). Jangan menambah Resize ke 640: training memakai 960 dan piring kecil hilang di 640.
3. Catat nomor versi baru dan jumlah gambar train/valid. **LAPOR KE RISKY**.
4. Yang dilakukan Risky + Claude setelah itu (bukan tugas Fajar): menambah `("rcis", "baba-bistro", None)` ke `DATASETS` dan nomor versi ke `PIN` di `colab/train_restaurant_detector*.ipynb`, menjalankan training di Colab, ekspor CoreML di Mac, lalu menguji di folder 20 Juli.

## 9. Folder uji 20 Juli (tugas Fajar yang tersisa)

1. Jangan diproses dengan skrip mana pun di laptop.
2. Lengkapi catatan manual yang masih kosong (bagian 7 log Fajar):
   1. rombongan 1: jam minuman sampai (16:45–16:57) dan makanan sampai (±16:57:30) di A5;
   2. rombongan 3: jam makanan sampai (±20:32) di A16;
   3. jam pulang ketiga rombongan (kalau sebelum ±21:00; rekaman berakhir ±21:00);
   4. Orderbil 20 Juli: jam pesanan masuk sistem untuk ketiga meja.
3. Kirim tambahan itu ke Risky dalam format yang sama dengan log 20 Juli. Risky/Claude yang memasukkannya ke `gold_20jul_fajar.yaml`.

## 10. Selesai jika

1. Semua 10 folder sudah jadi frame, diunggah, dan tercatat di `data/unggahan_roboflow/`.
2. Semua batch dilabel dan disetujui, versi dataset baru dibuat, nomor versi dilaporkan.
3. Folder 20 Juli tidak pernah diunggah atau dilabel.
4. `git status` bersih dari file `data/`, tidak ada commit berisi frame/video/kunci.
5. Laporan akhir ke Risky: jumlah frame per kamera, jumlah gambar berlabel per kelas, nomor versi, sisa kredit.
