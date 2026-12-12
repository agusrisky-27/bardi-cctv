# Penanda Pelayan (rompi atau celemek berwarna)

Ide dari mentor (12 Des 2026): pelayan memakai penanda khas supaya RCIS mudah membedakan pelayan dan tamu. Dokumen ini menjelaskan hasil uji, penanda yang cocok, dan cara memakainya.

## 1. Hasil uji di CCTV 1 (Baba Bistro, rekaman 12 Juli)

1. Diukur dari 1.874 kotak orang (19 pelayan, 16 tamu) pada rekaman gold set. Potongan gambar hanya ada di memori, tidak disimpan.
2. Seragam yang sekarang (kaos putih, celana gelap, celemek hijau tua) bukan penanda yang cukup kuat.
3. Warna paling pembeda adalah badan bawah yang gelap. Tamu yang salah tertangkap hanya 3%, tetapi pelayan yang tertangkap hanya 48%.
4. Kaos putih terlihat abu-abu di bawah lampu kuning, jadi hampir tidak membantu.
5. 8 dari 19 pelayan sama sekali tidak menunjukkan warna penanda (barista di balik bar, atau orang yang jauh).
6. Simulasi warna gelap sebagai penanda di CCTV 1: hanya 28% suara pelayan yang kena (hampir semuanya satu pelayan yang memang sudah dikenali model), dan 2% tamu ikut kena. Tidak dipasang.
7. CCTV 2 (Social Monkey): pelayan tampak biru tua (navy) di kamera, tetapi tamu berbaju gelap juga. Diuji penuh dengan putar ulang: ketepatan pelayan turun dari 0,857 menjadi 0,253, dan pelayan yang tertangkap tidak bertambah (0,792). Tidak dipasang.
8. Kesimpulan: warna seragam yang sekarang tidak bisa dijadikan penanda di kedua CCTV. Perlu penanda baru yang besar dan berwarna mencolok.

## 2. Penanda yang cocok dan yang tidak

1. Cocok: rompi berwarna mencolok, karena terlihat dari depan dan belakang. Ini pilihan terbaik.
2. Cukup: celemek berwarna mencolok (dari belakang hanya terlihat talinya) atau selempang lebar.
3. Tidak cocok: name tag. Di CCTV hanya sekitar 12 × 4 piksel, jadi tidak terbaca.
4. Kurang cocok: topi. Ukurannya kecil, sering tertutup, dan tamu juga bisa bertopi.
5. Warna yang disarankan: hijau stabilo, oranye, kuning terang, atau pink. Hindari hitam, putih, abu-abu, dan biru tua karena sering dipakai tamu.

## 3. Cara kerja di RCIS

1. Untuk setiap orang, RCIS mengukur berapa bagian badannya (dada sampai pinggang) yang berwarna penanda.
2. Jika warna itu menutup minimal 15% badan, orang itu mendapat satu suara "pelayan".
3. Suara dikumpulkan sepanjang kunjungan, sama seperti model pelayan yang sudah ada. Satu kali rompi tertutup tidak langsung mengubah keputusan.
4. Tidak perlu training. Warna diatur sekali per CCTV.
5. Jika restoran juga punya model pelayan, rompi yang terlihat selalu menang. Jika rompi tidak terlihat, model yang memutuskan.

## 4. Cara memakai

1. Pilih warna rompi, lalu jalankan mesin dengan pilihan warnanya, misalnya `--staff-marker hijau`.
2. Pilihan nama warna: `hijau`, `kuning`, `oranye`, `pink`, `merah`, `biru`.
3. Jika warna rompi tidak pas dengan pilihan itu, isi 6 angka HSV, misalnya `--staff-marker 35,120,110,85,255,255`.
4. Batas 15% bisa diubah lewat `staff_marker_share` di pengaturan model.

## 5. Langkah uji sebelum membeli banyak rompi

1. Minta izin pemilik restoran.
2. Minta 1 sampai 2 pelayan memakai rompi selama 1 jam di jam ramai, lalu rekam CCTV-nya.
3. Rekam deteksi dengan penanda: `scripts/rekam_deteksi.py FOLDER --out data/eval/rekaman_rompi.pkl --staff-marker hijau`.
4. Buat label gold untuk rekaman itu, lalu ukur dengan `scripts/putar_ulang.py`.
5. Target: pelayan tertangkap minimal 90%, dan tamu yang salah dikira pelayan maksimal 5%.
6. Jika target tercapai, rompi dipakai semua pelayan dan menjadi bagian dari paket pemasangan RCIS.

## 6. Risiko

1. Butuh kerja sama restoran: semua pelayan harus selalu memakai rompi.
2. Lampu malam atau lampu kuning bisa mengubah warna. Rentang warna mungkin perlu disesuaikan per kamera.
3. Tamu yang kebetulan memakai warna yang sama bisa dikira pelayan. Karena itu pilih warna yang sangat jarang dipakai.
