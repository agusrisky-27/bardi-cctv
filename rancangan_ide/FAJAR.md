# FAJAR.md: tugas data rekaman HDD 14 Des 2026 (unggah, label, uji)

Untuk Fajar (tim data) dan agen Claude yang dipakai Fajar. Dibuat 15 Des 2026 oleh Risky + Claude (agen A).
Agen: baca seluruh file ini sebelum menjalankan apa pun, kerjakan berurutan, dan berhenti di setiap titik "LAPOR KE RISKY".

## 1. Tujuan

1. Semua rekaman baru di HDD Fajar (11 folder, sama dengan folder Drive "Senin 14-12-26") dipakai untuk membuat model ruang makan lebih bagus.
2. 10 folder = bahan training. Semua klipnya diambil frame-nya, diunggah ke Roboflow, dilabel, lalu dipakai training di Colab.
3. 1 folder (20 Juli) = bahan uji. Tidak pernah dilabel untuk training, tidak pernah diunggah. Dipakai untuk menguji model lama dan model baru lawan catatan manual Fajar.

## 2. Aturan wajib (dilanggar = data bocor atau nilai uji palsu)

1. Repo GitHub `cctv` publik. **Jangan pernah commit/push** video, frame, folder `data/`, file `.env`, atau kunci API. Sebelum commit apa pun, jalankan `git status` dan pastikan tidak ada file dari `data/`.
2. Frame berisi wajah tamu: hanya boleh ke project Roboflow **private** workspace `rcis`. Tidak ke Drive publik, chat, atau layanan lain.
3. **Jangan training di laptop**, walau 1 epoch. Training hanya lewat notebook `colab/` yang dijalankan Risky.
4. **Jangan hapus, pindah, rename, atau ubah apa pun di HDD.** Skrip hanya membaca dari HDD; hasil ditulis ke `data/frames/` di laptop.
5. Folder **`A5 A14 A16_20JUL_1500_2100`** = set uji: jangan diambil frame-nya, jangan diunggah, jangan dilabel. Skrip unggah menolak folder ini.
6. Kunci `ROBOFLOW_API_KEY_TIM` diminta ke Risky lewat pesan pribadi, ditulis di `.env`, tidak pernah ditampilkan atau disalin ke file lain.
7. Social Monkey (folder `SOCIAL_*`) **hanya diunggah setelah Risky memastikan izin pemilik restoran**. Sebelum itu, frame Social Monkey boleh dibuat di laptop tapi tidak diunggah.
8. Ragu = berhenti dan tanya Risky. Jangan menebak nama project, kamera, atau keputusan label.

## 3. Daftar folder di HDD

Jam di nama file = jam DVR. Klip Juli (Baba Bistro) sudah jam asli. Social Monkey: jam DVR **7 jam di belakang** (00:00 DVR = 07:00 asli), jadi folder 00:00–08:59 = 07:00–15:59 asli.

### 3.1 Set uji (JANGAN dilabel / diunggah / ditraining)

1. `A5 A14 A16_20JUL_1500_2100`: Baba Bistro, 20 Juli 2026, 16:00–±21:00. `ch05` 26 klip (A5, lantai 1 depan), `ch14` 6 klip (A14, bar), `ch16` 142 klip (A16, lantai 1 belakang + depan dapur). Salinan sudah ada di Mac Risky (`data/videos/fajar_14des/`). Catatan manual Fajar untuk folder ini disimpan Risky sebagai `data/eval/gold_20jul_fajar.yaml`.

### 3.2 Baba Bistro (project Roboflow `baba-bistro`)

1. `A5_06JUL_1700-2300`: `ch05`, 124 klip, 6 Juli 17:00–22:58. Split **train**.
2. `A5_07JUL_1700-2300`: `ch05`, 77 klip, 7 Juli 17:00–22:58. Split **train**.
3. `A5_08DEC_1700-2200`: `ch05`, 60 klip, isinya **8 Juli** (bukan Desember; nama folder salah ketik), 17:00–21:58. Split **valid**.
4. `A16_06JUL_1500-2300`: `ch16`, 284 klip, 6 Juli 17:00–22:58. Split **train**.
5. `A16_07JUL_1700-2300`: `ch16`, 308 klip, 7 Juli 17:00–22:58. Split **train**.
6. `A16_08JUL_1700-2200`: `ch16`, 174 klip, 8 Juli 17:00–21:58. Split **valid**.

### 3.3 Social Monkey (project Roboflow `social-monkey`, tunggu izin, lihat aturan 7)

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
   3. `A5_08DEC_1700-2200` `--channel ch05`, out `data/frames/A5_08JUL_ch05`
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
4. Setelah disetujui, unggah sisanya. `--split` mengikuti daftar bagian 3 (hari 8 Juli dan 12 Nov = `valid`, lainnya `train`). `--batch` = nama folder out. Project: `baba-bistro` untuk A5/A16, `social-monkey` untuk SM (hanya setelah izin).
5. Koneksi putus: jalankan perintah yang sama lagi. Skrip mencatat file terkirim di `data/unggahan_roboflow/<project>.txt` dan hanya mengirim sisanya. Jangan hapus file catatan itu.
6. Biaya (Core Plan, per 1 kredit): unggah 10.000 gambar, simpan 5.000 gambar per bulan, buat versi 20.000 gambar. Fitur Label Assist / Auto Label Roboflow **jangan dipakai** (memakan kredit; kotak usulan sudah dibuat model kita).

## 7. Label di Roboflow

Kelas hanya tiga, sama persis dengan project yang ada: `waiter`, `table`, `plate_food`. Jangan menambah kelas baru (orang biasa tidak dilabel; orang dideteksi model lain).

### 7.1 Aturan label

1. `plate_food`: piring, mangkuk, gelas saji, atau nampan berisi makanan/minuman di meja **atau sedang dibawa pelayan**. Piring kosong yang belum diangkat tetap dilabel. Botol air (misalnya Equil) di meja ikut dilabel.
2. `waiter`: semua staf: pelayan, barista, kasir, termasuk yang berbaju mirip tamu (misalnya kaos putih + jeans di Baba Bistro, kaos hitam di Social Monkey). Kotak menutup seluruh badan yang terlihat.
3. `table`: satu kotak per **meja fisik**. Dua meja yang digabung tetap dua kotak (sistem sendiri yang menggabungkan). Meja kosong tetap dilabel.
4. Terpotong tepi gambar: tetap dilabel bila ±1/3 objek terlihat.
5. Sangat kecil/kabur sampai manusia tidak yakin: jangan dilabel. Jangan menebak.
6. Gambar tanpa objek sama sekali: biarkan kosong lalu setujui (contoh negatif juga berguna).

### 7.2 Cara kerja

1. Buka Annotate, pilih batch. Gambar datang dengan kotak usulan model (belum masuk dataset).
2. Per gambar: hapus kotak salah, betulkan kotak yang meleset, tambah yang terlewat. Fokus utama: piring yang dibawa pelayan (A16), staf di bar, pelayan berbaju mirip tamu, meja yang tertutup orang.
3. Setelah selesai, setujui / tambahkan ke dataset dengan split sesuai bagian 3.
4. Dibagi berdua dengan Risky: Fajar mengerjakan batch Baba Bistro, Risky batch Social Monkey (atau sesuai kesepakatan). Tulis siapa mengerjakan batch apa di pesan grup agar tidak dobel.
5. Batch pertama: setelah ±50 gambar, **LAPOR KE RISKY** dengan 3 contoh hasil label agar aturan disamakan sebelum lanjut.

## 8. Buat versi dataset

1. Setelah semua batch satu project selesai dilabel: Generate, buat versi baru.
2. Preprocessing dan augmentasi: **samakan dengan versi terakhir project yang sama** (social-monkey versi 4; baba-bistro ikut pengaturan social-monkey v4). Jangan resize ke 640: training memakai 960 dan piring kecil hilang di 640.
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

1. Semua 10 folder (atau 6 folder Baba Bistro bila izin Social Monkey belum ada) sudah jadi frame, diunggah, dan tercatat di `data/unggahan_roboflow/`.
2. Semua batch dilabel dan disetujui, versi dataset baru dibuat, nomor versi dilaporkan.
3. Folder 20 Juli tidak pernah diunggah atau dilabel.
4. `git status` bersih dari file `data/`, tidak ada commit berisi frame/video/kunci.
5. Laporan akhir ke Risky: jumlah frame per kamera, jumlah gambar berlabel per kelas, nomor versi, sisa kredit.
