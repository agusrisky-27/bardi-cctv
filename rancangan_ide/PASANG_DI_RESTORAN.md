# Memasang RCIS di restoran

Satu file untuk semua urusan pemasangan di restoran: alat yang dibeli, langkah pasang, meja dan pelayan, ukur sebelum fitur dibuka, rompi penanda pelayan, dan privasi. Gabungan `ALAT_DAN_BAHAN.md`, `RESTORAN_BARU.md`, dan `PENANDA_PELAYAN.md` (16 Des). Untuk tim dan agen AI.

## 1. Alat dan bahan

Alat yang perlu dibeli untuk memasang RCIS di satu restoran, beserta harga dan perkiraan biaya. Diperbarui 20 November 2026. Alasan teknis pemilihannya ada di `RANCANGAN.md` bagian 10 dan 14.

Harga di bawah adalah perkiraan dari marketplace, 20 November 2026. Cek ulang sebelum membeli.

### 1.1 Kamera

1. Syarat: kamera IP **berkabel PoE**, 4MP (2560×1440), H.265, mendukung RTSP dan ONVIF.
2. Lensa: 2,8 mm (sudut lebar) untuk ruang makan; 4 mm untuk meja saji dan parkiran.
3. Contoh TP-Link VIGI 4MP:
   1. VIGI C240I-4 (dome, dalam ruang): sekitar Rp600 ribu;
   2. VIGI C440I-4 (turret, dalam ruang): sekitar Rp540 ribu;
   3. VIGI C340-4 (luar ruang, warna penuh malam hari, cocok parkiran): sekitar Rp800 ribu.
4. Hikvision dan Dahua (seri 4MP) juga cocok. Harganya belum dicek.
5. Kamera lama milik restoran dicek dulu: kalau sudah PoE dan mendukung RTSP, cukup dipakai ulang.

### 1.2 Mini PC

1. **Mac mini M4 16 GB** (sekitar Rp10 juta, stok mulai langka): kode kita langsung jalan tanpa diubah, dingin dan senyap. Paling aman untuk restoran percontohan.
2. **Mini PC Intel N150 16 GB** (sekitar Rp3,3–3,8 juta, contoh Beelink EQ14, BMAX B4 Turbo): paling murah dan hemat listrik (6 W). Model perlu dikonversi ke OpenVINO dan memakai YOLO versi kecil. Kecepatannya belum diuji, jadi beli satu dulu untuk tes.
3. **NVIDIA Jetson Orin Nano Super** (harga resmi US$249; di Indonesia Rp3,8–7 juta): paling kencang untuk 3 kamera atau lebih (7–25 W). Pemasangannya lebih sulit (Linux ARM, TensorRT).
4. Usul: restoran percontohan pakai Mac mini atau laptop kita. Untuk dijual, pakai N150 kalau tesnya lancar untuk 2–3 kamera di 5 FPS per kamera; kalau tidak, Jetson.
5. Training tidak pernah di mini PC. Training tetap di Colab atau Kaggle; mini PC hanya menjalankan model.

### 1.3 Perkiraan biaya per restoran (2 kamera)

1. Kamera 2 × Rp600 ribu = Rp1,2 juta.
2. Switch PoE dan kabel: sekitar Rp0,5–1 juta (belum dicek).
3. Mini PC N150: sekitar Rp3,5 juta.
4. Total sekitar Rp5–6 juta, di luar biaya pasang.


### 1.4 Belum dicek harganya

1. Kamera Hikvision dan Dahua 4MP.
2. Switch PoE 4 atau 8 port.
3. Kabel LAN outdoor dan konektor.
4. UPS kecil untuk mini PC dan switch (pilihan, supaya tidak mati saat listrik padam).
5. Tablet dapur untuk fitur lama masak (D7, bukan versi 1).

### 1.5 Sumber harga

1. [TP-Link VIGI C240I-4](https://poinxtra.cimbniaga.co.id/TD/27576809/TP-Link-VIGI-4MP-4mm-IR-Dome-Network-Camera-VIGI-C240I-4), [C440I-4](https://poinxtra.cimbniaga.co.id/TD/27571903/TP-Link-VIGI-4MP-4mm-Lens-IR-Turret-Network-Camera-VIGI-C440I-4/1069), [C340-4](https://poinxtra.cimbniaga.co.id/TD/27573941/TP-Link-VIGI-4MP-4mm-Lens-Outdoor-Full-Color-Bullet-Network-Camera-VIGI-C340-4)
2. [Beelink EQ14 N150](https://tokopedia.com/juragantablet/minipc-beelink-eq14-2025-intel-twin-lake-n150-16-500gb-ssd-dual-lan-wifi6-windows-11-pro), [BMAX B4 Turbo N150](https://www.tokopedia.com/barcodiaindo/mini-pc-bmax-b4-turbo-intel-twinlake-n150-gen13-16-512gb-ssd-hdmi-windows-11-pro-1730812097966147175)
3. [Jetson Orin Nano Super (NVIDIA)](https://blogs.nvidia.com/blog/jetson-generative-ai-supercomputer), [harga Indonesia](https://www.industry.co.id/read/153407/nvidia-bikin-komputer-ai-seharga-rp4-jutaan-yang-bisa-jalankan-chatgpt-tanpa-internet)
4. [Mac mini M4 (detikINET)](https://inet.detik.com/consumer/d-7737445/mac-mini-m4-spesifikasi-dan-harga-di-indonesia)

## 2. Pasang dan lihat dulu (hari pertama)

1. Sambungkan CCTV dan cari alamatnya: `python scripts/cari_kamera.py`, lalu `python scripts/inspect_camera.py --camera N`.
2. Di dashboard, atur lokasi CCTV (ruang makan / dapur / parkiran) dan centang fiturnya.
3. Jalankan mesin 10 menit saat ada tamu.
4. Buka denah meja di Beranda. Hitung meja asli di gambar CCTV, lalu bandingkan dengan meja di denah.
   1. Kalau minimal 9 dari 10 meja muncul: selesai, lanjut ke bagian 4.
   2. Kalau kurang: lanjut ke bagian 3.

## 3. Kalau meja tidak dikenali

1. **Supaya bisa langsung dipakai:** gambar meja sekali dengan `python scripts/draw_zones.py --source rtsp --camera N` (jenis `table`). Selama ada meja gambar di file zona CCTV itu, meja otomatis dari model dimatikan.
2. **Supaya benar untuk jangka panjang:**
   1. Ambil 50–100 frame dari CCTV restoran itu: `python scripts/sample_frames.py FOLDER_VIDEO`. Pilih jam ramai dan jam sepi.
   2. Unggah ke Roboflow privat (cara di `DATA.md` bagian 3, tanpa dobel).
   3. Beri label lengkap: semua meja, semua piring berisi makanan, semua pelayan. Frame yang tidak bisa dilabel lengkap jangan dipakai.
   4. Boleh memakai label awal dari LocateAnything di Colab (`LANDASAN_TEORI.md` bagian 3.2), tetapi tetap dicek manusia di minimal 20 frame acak.
   5. Masukkan ke versi dataset berikutnya bersama perbaikan lain, lalu training **sekali** di Kaggle/Colab.
3. Setelah model baru dipasang dan mejanya muncul di denah, hapus meja gambar dari `configs/zones_cctvN.yaml` supaya meja otomatis aktif lagi.

## 4. Pelayan restoran itu

1. Lihat seragam pelayannya. Kalau mirip pakaian tamu (misalnya kaos hitam biasa), model akan lebih sering salah.
2. Gambar zona `staff` untuk tempat yang hanya dimasuki pegawai (bar, kasir, pintu dapur). Orang yang masuk zona ini langsung dianggap pegawai.
3. Kalau pelayan masih sering dikira tamu (atau sebaliknya):
   1. Tambahkan frame restoran itu ke dataset (label pelayan lengkap, tamu tidak dilabel).
   2. Latih ulang model klasifikasi staf: `training/colab/train_staff_classifier.ipynb` (Colab) atau `training/kaggle/train_staff_classifier_kaggle.ipynb` (Kaggle).
4. Kalau restoran setuju, pakai rompi warna mencolok sebagai penanda pelayan (bagian 6).

## 5. Ukur sebelum fitur dibuka

1. Rekam satu jam ramai dari CCTV restoran itu.
2. Buat gold set (jawaban benar dari manusia) dan ukur dengan `scripts/rekam_deteksi.py`, `scripts/lembar_label.py`, `scripts/putar_ulang.py` (cara lengkap di `PEKERJAAN.md` bagian 3).
3. Fitur hanya dibuka kalau minimal 80% benar. Di bawah itu, fitur tetap berlabel "uji coba" atau "Sedang dikembangkan".

## 6. Penanda pelayan (rompi atau celemek berwarna)

Ide dari mentor (12 Des 2026): pelayan memakai penanda khas supaya RCIS mudah membedakan pelayan dan tamu. Bagian ini menjelaskan hasil uji, penanda yang cocok, dan cara memakainya.

### 6.1 Hasil uji di CCTV 1 (Baba Bistro, rekaman 12 Juli)

1. Diukur dari 1.874 kotak orang (19 pelayan, 16 tamu) pada rekaman gold set. Potongan gambar hanya ada di memori, tidak disimpan.
2. Seragam yang sekarang (kaos putih, celana gelap, celemek hijau tua) bukan penanda yang cukup kuat.
3. Warna paling pembeda adalah badan bawah yang gelap. Tamu yang salah tertangkap hanya 3%, tetapi pelayan yang tertangkap hanya 48%.
4. Kaos putih terlihat abu-abu di bawah lampu kuning, jadi hampir tidak membantu.
5. 8 dari 19 pelayan sama sekali tidak menunjukkan warna penanda (barista di balik bar, atau orang yang jauh).
6. Simulasi warna gelap sebagai penanda di CCTV 1: hanya 28% suara pelayan yang kena (hampir semuanya satu pelayan yang memang sudah dikenali model), dan 2% tamu ikut kena. Tidak dipasang.
7. CCTV 2 (Social Monkey): pelayan tampak biru tua (navy) di kamera, tetapi tamu berbaju gelap juga. Diuji penuh dengan putar ulang: ketepatan pelayan turun dari 0,857 menjadi 0,253, dan pelayan yang tertangkap tidak bertambah (0,792). Tidak dipasang.
8. Kesimpulan: warna seragam yang sekarang tidak bisa dijadikan penanda di kedua CCTV. Perlu penanda baru yang besar dan berwarna mencolok.

### 6.2 Penanda yang cocok dan yang tidak

1. Cocok: rompi berwarna mencolok, karena terlihat dari depan dan belakang. Ini pilihan terbaik.
2. Cukup: celemek berwarna mencolok (dari belakang hanya terlihat talinya) atau selempang lebar.
3. Tidak cocok: name tag. Di CCTV hanya sekitar 12 × 4 piksel, jadi tidak terbaca.
4. Kurang cocok: topi. Ukurannya kecil, sering tertutup, dan tamu juga bisa bertopi.
5. Warna yang disarankan: hijau stabilo, oranye, kuning terang, atau pink. Hindari hitam, putih, abu-abu, dan biru tua karena sering dipakai tamu.

### 6.3 Cara kerja di RCIS

1. Untuk setiap orang, RCIS mengukur berapa bagian badannya (dada sampai pinggang) yang berwarna penanda.
2. Jika warna itu menutup minimal 15% badan, orang itu mendapat satu suara "pelayan".
3. Suara dikumpulkan sepanjang kunjungan, sama seperti model pelayan yang sudah ada. Satu kali rompi tertutup tidak langsung mengubah keputusan.
4. Tidak perlu training. Warna diatur sekali per CCTV.
5. Jika restoran juga punya model pelayan, rompi yang terlihat selalu menang. Jika rompi tidak terlihat, model yang memutuskan.

### 6.4 Cara memakai

1. Pilih warna rompi, lalu jalankan mesin dengan pilihan warnanya, misalnya `--staff-marker hijau`.
2. Pilihan nama warna: `hijau`, `kuning`, `oranye`, `pink`, `merah`, `biru`.
3. Jika warna rompi tidak pas dengan pilihan itu, isi 6 angka HSV, misalnya `--staff-marker 35,120,110,85,255,255`.
4. Batas 15% bisa diubah lewat `staff_marker_share` di pengaturan model.

### 6.5 Langkah uji sebelum membeli banyak rompi

1. Minta izin pemilik restoran.
2. Minta 1 sampai 2 pelayan memakai rompi selama 1 jam di jam ramai, lalu rekam CCTV-nya.
3. Rekam deteksi dengan penanda: `scripts/rekam_deteksi.py FOLDER --out data/eval/rekaman_rompi.pkl --staff-marker hijau`.
4. Buat label gold untuk rekaman itu, lalu ukur dengan `scripts/putar_ulang.py`.
5. Target: pelayan tertangkap minimal 90%, dan tamu yang salah dikira pelayan maksimal 5%.
6. Jika target tercapai, rompi dipakai semua pelayan dan menjadi bagian dari paket pemasangan RCIS.

### 6.6 Risiko

1. Butuh kerja sama restoran: semua pelayan harus selalu memakai rompi.
2. Lampu malam atau lampu kuning bisa mengubah warna. Rentang warna mungkin perlu disesuaikan per kamera.
3. Tamu yang kebetulan memakai warna yang sama bisa dikira pelayan. Karena itu pilih warna yang sangat jarang dipakai.

## 7. Privasi

1. Video dan frame berisi wajah tamu hanya disimpan di laptop (folder yang diabaikan git) dan di Roboflow/Drive **privat**.
2. Minta izin pemilik restoran sebelum rekaman dipakai untuk training, dan catat izinnya di `DATA.md` bagian 3.
