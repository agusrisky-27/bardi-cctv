# Progres RCIS 28 November – 3 Desember 2026 (bahan cerita ke mentor)

Isi: tampilan dan alur kerja, tanpa kode. Ditulis 3 Des 2026 untuk presentasi Jumat 4 Des.

## 1. Gambaran besar

Minggu lalu sistem hanya memantau 1 ruang makan. Sekarang sistem memantau **4 CCTV sekaligus** dengan fungsi berbeda:

1. **Ruang makan 1:** Baba Bistro, ruang bar.
2. **Ruang makan 2:** Social Monkey Ubud, kamera di pintu masuk. Ini restoran kedua.
3. **Dapur.**
4. **Parkiran.**

Setiap CCTV diberi jenis ruangan, lalu admin mencentang fitur yang mau dipakai. Dashboard hanya menampilkan fitur yang dicentang.

## 2. Alur kerja

1. CCTV merekam, lalu mesin di MacBook mengenali orang, meja, piring, pelayan, dan kendaraan.
2. Hasilnya berupa angka (bukan video) yang disimpan ke database.
3. Dashboard web menampilkan angka itu:
   1. **Beranda:** kondisi saat ini.
   2. **Laporan:** rekap harian, mingguan, dan bulanan.
   3. **Peringatan:** riwayat kejadian.
4. Telegram mengirim peringatan ke HP manajer, lengkap dengan foto yang diburamkan.

## 3. Yang baru di tampilan

1. **Beranda**
   1. Tab per CCTV di bagian atas.
   2. Angka "Pengunjung hari ini", "Pelanggan duduk hari ini", dan "Rombongan hari ini". Angka kembali ke nol setiap tengah malam.
   3. Denah meja sesuai posisi asli di kamera: meja kosong bergaris putus-putus, meja terisi berwarna biru dengan jumlah orangnya.
   4. Papan tugas makanan: meja yang menunggu makanan dan meja yang sudah dapat makanan.
   5. Parkiran: jumlah kendaraan per jenis, slot yang terisi, dan banner merah kalau ada kendaraan saat restoran tutup.
2. **Laporan**
   1. Laporan dibuat per CCTV, jadi dua ruang makan punya angkanya sendiri.
   2. Ruang makan: pelanggan duduk, rombongan, meja terlayani, rata-rata orang per meja, perputaran meja, lama duduk, meja yang paling sering dipakai, grafik pelanggan per jam (klik batang untuk melihat meja di jam itu), ukuran rombongan (sendiri, berdua, rombongan 3+), gender dan usia tamu sebagai angka tanpa persen.
   3. Kotak "Yang perlu diketahui" berisi kesimpulan otomatis, misalnya "Jam paling ramai 12:00–13:00" atau "Meja 8 paling sering dipakai".
   4. Dapur: rata-rata pegawai per jam, jam dapur paling sibuk, berapa menit dapur kosong.
   5. Parkiran: kendaraan masuk dan keluar gerbang, jam parkir paling ramai, jumlah kejadian kendaraan di luar jam buka.
   6. Tombol **Unduh Excel** dan **Simpan PDF** mengikuti tab CCTV yang sedang dibuka.
3. **Menu Peringatan (baru)**
   1. Riwayat semua peringatan selama 30 hari.
   2. Bisa disaring per tanggal, per CCTV, dan per jenis peringatan.
   3. Foto bukti yang diburamkan terbuka sebagai pop-up.
   4. Termasuk "Meja digabung tamu" (lihat bagian 6).
4. **Telegram**
   1. Makanan terlambat (20 menit).
   2. Ruang makan penuh.
   3. Tidak ada pelayan selama 5 menit, padahal ada tamu duduk.
   4. Kamera atau mesin mati.
   5. Dapur kosong.
   6. Kendaraan di parkiran di luar jam buka, dengan foto buram supaya plat nomor tidak terbaca.
   7. Rekap harian otomatis pukul 22:30.
   8. Perintah yang bisa diketik: `/status`, `/tugas`, `/rekap`, `/meja`, `/diam`.
5. **Pengaturan CCTV**
   1. Fitur yang belum akurat diberi label **"Sedang dikembangkan"** dan tidak bisa dicentang.
   2. Fitur yang sudah jalan tetapi angkanya belum terbukti diberi label **"uji coba"**.
   3. Jam buka restoran mengikuti pola umum restoran Bali, yaitu 07:00–22:00.

## 4. Model dan data

1. Model restoran **v7** dilatih dengan data dari 2 restoran (Baba Bistro dan Social Monkey). Pada 164 gambar uji, deteksi piring yang salah turun dari 35 menjadi 20.
2. Model makanan terpisah sudah dicoba. Hasilnya tidak lebih baik dari model utama, jadi tidak dipakai (eksperimen yang ditolak dengan bukti).
3. Kamera sungguhan kedua (EZVIZ di kantor) berhasil tersambung, jadi sistem bukan hanya jalan di video.
4. Saran mentor NVIDIA LocateAnything-3B sudah dibandingkan dengan YOLO: tidak cocok sebagai pengganti (±7,7 GB, butuh GPU NVIDIA, lisensi non-komersial), tetapi bisa membantu memberi label awal meja di restoran baru. Alasan lengkap di bagian 6 nomor 6; rincian: `rancangan_ide/LOCATEANYTHING_VS_YOLO.md`.
5. Dokumen untuk laporan magang: landasan teori dengan sumber terverifikasi (`LANDASAN_TEORI.md`) dan rancangan dapur yang digabung dengan kasir/POS (`RANCANGAN_DAPUR_POS.md`).

## 5. Hasil uji demo 3 Des

1. Parkiran: peringatan kendaraan di luar jam buka terkirim tepat saat klip malam 22:30 diputar; jam parkir paling ramai 12:00 (4 mobil masuk).
2. Dapur: jam dapur paling sibuk 12:00 (rata-rata 7,4 orang).
3. Ruang makan 2: garis pintu menghitung masuk 1, keluar 2.
4. Tidak ada error dan tidak ada peringatan panas di MacBook.

## 6. Tanya jawab

1. **Jam dari mana?**
   1. Kamera asli: jam Mac saat gambar diterima, bukan tulisan jam di layar CCTV.
   2. Demo: tanggal hari ini + jam dari nama file klip. Contoh `ch04_20261203223000.mp4` = hari ini pukul 22:30.
2. **Demo pakai database apa?**
   1. MySQL XAMPP, database terpisah `rcis_demo`. Database asli `rcis` tidak disentuh.
   2. SQLite hanya untuk test otomatis Laravel (di memori, hilang setelah test).
3. **Kenapa tab "Kemarin" kosong?**
   1. `rcis_demo` hanya berisi data 3 Des; data 2 Des sudah tidak ada (cadangan masih ada di `data/backups/`).
   2. Demo tanpa `RCIS_DEMO_KEEP=1` mengosongkan `rcis_demo` setiap kali dimulai, dan demo selalu mencatat dengan tanggal hari ini.
   3. Saat presentasi Jumat 4 Des, "Kemarin" = data demo 3 Des.
4. **Kalibrasi meja: cukup klik?**
   1. Meja dikenali otomatis oleh model, tidak perlu digambar.
   2. Tombol admin **"Kenali ulang meja"** di denah Beranda menyusun ulang daftar meja dalam beberapa detik. Tanpa diklik, daftar meja diperbarui otomatis setiap 5 menit.
   3. Syarat: model harus bisa mengenali meja di restoran itu. Meja dalam ruangan biasa kemungkinan langsung bisa; meja yang bentuknya beda bisa gagal (contoh: meja kayu outdoor kamera kantor).
   4. Kalau gagal: ambil gambar dari CCTV restoran itu, beri label di Roboflow, latih ulang di Kaggle/Colab. Sementara itu meja bisa digambar manual sekali.
   5. Jadi tiap restoran baru sebaiknya diberi sedikit contoh label dari CCTV-nya sendiri.
5. **Meja digabung tamu (misalnya meja 4 + 6)?** (diperbaiki 3 Des)
   1. Kalau model melihat satu meja besar yang menutupi meja 4 dan meja 6, namanya menjadi **meja 4+6** dan rombongannya dihitung satu.
   2. Kejadiannya dicatat sekali di menu Peringatan "Meja digabung tamu", lengkap dengan jamnya. Tidak dikirim ke Telegram supaya tidak terlalu banyak pesan.
   3. Data melanjutkan, tidak mulai dari awal. Riwayat lama meja 4 dan meja 6 tetap ada.
   4. Kalau meja dikembalikan ke tempatnya, namanya kembali menjadi meja 4 dan meja 6 (nomor lama, bukan nomor baru).
   5. Tidak perlu klik kalibrasi; daftar meja diperbarui otomatis setiap 5 menit, atau langsung lewat "Kenali ulang meja".
   6. Keterbatasan: kalau model masih melihat 2 meja terpisah, tetap 2 meja. Belum diuji dengan video asli karena belum ada rekaman meja digabung.
6. **Kenapa tetap YOLO, tidak pakai NVIDIA LocateAnything-3B?**
   1. **Terlalu berat untuk CCTV.** Model YOLO kita 19 MB, LocateAnything ±7,7 GB (sekitar 400 kali lebih besar). YOLO memproses puluhan gambar per detik di MacBook. LocateAnything butuh beberapa detik per gambar walaupun di GPU server (contoh model card: 4 gambar di A100 ±8 detik).
   2. **Butuh GPU NVIDIA.** Model card hanya menyebut GPU NVIDIA dan Linux. Mac tidak disebut. Kalau dipaksakan di MacBook Air tanpa kipas, mesin akan panas.
   3. **Lisensi non-komersial.** LocateAnything hanya boleh untuk riset atau akademik. Untuk laporan magang boleh, tetapi tidak boleh dipakai di produk yang dijual ke restoran.
   4. **YOLO sudah terbukti di data kita.** Model v7 mencapai mAP50 0,903 di 164 gambar Baba Bistro. LocateAnything belum pernah diukur di data kita.
   5. **Kelebihan LocateAnything:** bisa mencari benda apa saja cukup dengan menulis namanya, tanpa training. Karena itu model ini berguna sebagai **pembantu memberi label** untuk restoran baru: LocateAnything menandai meja di Colab, manusia mengecek di Roboflow, lalu YOLO dilatih ulang. Mesin di restoran tetap YOLO yang ringan.
   6. Langkah berikutnya (kalau disetujui): uji LocateAnything di Colab memakai 164 gambar uji yang sama, lalu bandingkan angkanya dengan YOLO v7.

## 7. Yang perlu disampaikan jujur

1. **Jam pada video demo dapur dan parkiran adalah simulasi.** Video disusun supaya terlihat satu hari penuh. Gambar dapur berganti antara dapur sepi dan dapur ramai, karena tidak ada video gratis dari satu dapur yang punya keduanya.
2. **Rekaman Social Monkey ikut dipakai untuk training.** Hasil di CCTV 2 terlihat terlalu bagus dan belum bisa dijadikan bukti akurasi.
3. **Belum ada uji akurasi dengan catatan pesanan asli dari restoran.** Ini langkah berikutnya.
4. **Tamu yang berpakaian mirip seragam masih kadang dikira pelayan.** Perbaikannya butuh contoh data tambahan.

## 8. Urutan demo yang disarankan

1. Beranda CCTV 1: denah meja dan papan tugas.
2. Laporan CCTV 1: kesimpulan otomatis dan grafik per jam.
3. CCTV 2: hitungan pengunjung dari garis pintu.
4. Dapur: jam tersibuk.
5. Parkiran: banner dan foto Telegram kendaraan di luar jam buka.
6. Menu Peringatan.
7. Tutup dengan bagian 7 dan rencana berikutnya.

## 9. Cara menjalankan demo

1. Mac (data demo sebelumnya tetap ada, untuk tab "Kemarin"): `RCIS_DEMO_KEEP=1 bash scripts/uji.sh demo`
2. Mac (database demo dikosongkan dulu): `bash scripts/uji.sh demo`
3. Windows: `python scripts/demo.py`
4. Buka `http://localhost:8080`. Hanya CCTV yang tab-nya sedang dibuka yang berjalan, supaya Mac tidak panas.
5. Kalau klip dapur/parkir belum ada: `python scripts/buat_klip_demo.py`
6. Matikan semua: Ctrl+C, atau `bash scripts/bersihkan.sh`
