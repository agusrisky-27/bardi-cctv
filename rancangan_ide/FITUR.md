# Fitur RCIS

Satu-satunya daftar fitur RCIS: cara restoran memilih fitur per CCTV, lalu semua fitur per lokasi dengan statusnya. Diperbarui 27 November 2026 (fitur di bawah 80% jadi "Dikembangkan"). Menggantikan `PILIH_FITUR_CCTV.md` (digabung ke sini).

Kode fitur (R6, D3, P2, ...) dipakai di dashboard (`dashboard/config/rcis.php`), di `PEMBAGIAN_TUGAS.md`, dan di `NOTULEN.md`.

Status:

- **Jalan**: sudah dibuat dan lulus test. Catatan menyebut kalau belum diuji di kamera asli.
- **Sebagian**: sebagian sudah jalan, sisanya disebut di catatan.
- **Dikembangkan** (sejak 27 Nov): kodenya ada, tapi belum diperkirakan 80–100% benar di rekaman asli. Di form CCTV tampil dengan tanda "Sedang dikembangkan" dan tidak bisa dicentang. Tidak tampil di Beranda/Laporan dan tidak mengirim Telegram. Centang lama tetap tersimpan. Diatur dengan `'ready' => false` di `dashboard/config/rcis.php`. Kembali tampil setelah lolos uji ground truth (lihat `NOTULEN.md` bagian Prioritas 27 November).

Bagian 2 = fitur yang sudah ada. Bagian 3 = rekomendasi fitur berikutnya (belum dibuat), urut dari yang paling layak dikerjakan dulu.

Kolom "Tampil di" = tempat pemilik melihat fitur itu setelah dicentang: Beranda (tab CCTV), Laporan, atau Telegram. Tanda "-" berarti tidak bisa dicentang (selalu ikut).

---

## 1. Cara memilih fitur per CCTV

Disepakati dengan user 20 November 2026.

1. Tim memasang kamera dan memasukkan alamatnya (`RCIS_RTSP_URL`, `RCIS_RTSP_URL_2`, ... di `.env`). Pemilik tidak mengetik alamat kamera karena berisi password.
2. Beranda punya tab CCTV 1, CCTV 2, dan seterusnya. Jumlah awal dari `RCIS_CAMERAS` di `dashboard/.env` (bawaan 2); CCTV lain bisa ditambah dari web.
3. Tab yang belum diatur menampilkan form: pilih lokasi (Ruang makan / Dapur / Parkiran), lalu centang fitur. Hanya fitur lokasi itu yang muncul.
4. Setelah disimpan, tab hanya menampilkan yang dicentang, dan namanya jadi "CCTV 1 · Ruang makan". Tombol "Ubah pengaturan" untuk mengubahnya lagi.
5. Hanya admin yang boleh mengatur. Petugas melihat "CCTV ini belum diatur, minta admin".
6. Video kamera selalu tampil di tiap tab.

Cara kerja teknis:

- Tabel `cameras`: `id` (nomor CCTV), `name`, `enabled`, `location`, `features` (JSON daftar kode), `cleaning` (jadwal R15).
- Mesin dijalankan per CCTV: `python -m rcis.cli --camera N`. Mesin menulis `live_status` baris N dan menyiarkan video di port `8000 + N − 1`.
- Mesin membaca centangan saat mulai, supaya lebih ringan:
    - detektor meja/piring/pelayan hanya dimuat kalau ada fitur meja (R4, R6, R7, R11, R14, R15, R18, R19);
    - model jenis kelamin dan usia hanya kalau R28 dicentang;
    - CCTV dapur/parkiran hanya menulis angka live, peringatan, piring dapur, dan kendaraan; bukan kunjungan atau sesi meja;
    - CCTV yang belum diatur: semua aktif.
- Demo 4 CCTV: `bash scripts/uji.sh demo` (1 ruang makan Baba Bistro, 2 ruang makan Social Monkey, 3 dapur, 4 parkiran; sejak 3 Des). D3, D4, P2, P3 tampil sebagai "uji coba".

Belum: paket harga (batas jumlah fitur), dibahas di rapat.

---

## 2. Fitur yang sudah ada

### 2.1 Semua kamera (selalu ikut)

| Kode | Fitur | Status | Tampil di | Catatan |
|---|---|---|---|---|
| U1 | Login, akun admin dan petugas | Jalan | - | |
| U2 | Video kamera langsung per tab | Jalan | Beranda | |
| U3 | Tanda kamera mati + peringatan Telegram | Jalan | Beranda, Telegram | Hanya di jam buka |
| U4 | Bot Telegram: `/status /tugas /rekap /meja /diam /bersih /bantuan` | Jalan | Telegram | |
| U5 | Rekap harian Telegram (17:30) | Jalan | Telegram | `RCIS_REPORT_AT` |
| U6 | Unduh rekap Excel | Jalan | Laporan | |
| U7 | Orang masuk area terlarang | Jalan | Telegram | Perlu zona `restricted` |
| U8 | Gerakan di luar jam buka | Jalan | Telegram | `open_hour`–`close_hour` |
| U9 | Perbandingan dengan periode sebelumnya | Jalan | Laporan | 25 Nov. Hari ini/kemarin vs hari yang sama minggu lalu, 7/30 hari vs 7/30 hari sebelumnya, dipotong di jam yang sama |

### 2.2 Ruang makan

| Kode | Fitur | Status | Tampil di | Catatan |
|---|---|---|---|---|
| R2 | Orang di dalam sekarang | Jalan | Beranda | |
| R1 | Pengunjung hari ini: semua orang yang masuk sejak 00:00, termasuk yang tidak duduk (2 Des) | Jalan, **perkiraan** | Beranda saja (bukan Laporan/PDF/Excel) | Tanpa garis pintu = dari jejak orang (`visits`), tercatat setelah orang keluar, ganti ID > 20 dtk bisa dobel; garis pintu (`draw_zones.py`) = hitungan pintu, langsung. Reset otomatis 00:00 |
| R3 | Masuk dan keluar per pintu | Sebagian | Laporan | Garis pintu belum digambar (`scripts/draw_zones.py`) |
| R4 | Denah meja: kosong atau terisi | Jalan | Beranda | Meja dikenali model, tidak digambar. Tombol admin "Kenali ulang meja" (27 Nov) setelah meja dipindah/disatukan. Status menunggu makanan dan sedang makan kembali setelah R6 siap. Meja yang sudah dapat makanan menampilkan "makanan datang setelah N mnt" (26 Nov) |
| R5 | Papan tugas: meja menunggu makanan, merah setelah 20 menit | Dikembangkan | Beranda | 27 Nov: Ikut R6. |
| R6 | Waktu tunggu makanan | Dikembangkan | Beranda, Laporan | 27 Nov: Piring yang dibawa pelayan hampir tidak terdeteksi; butuh data (`NOTULEN.md`). Laporan: panel Makanan (meja dapat makanan, belum terlihat, rata-rata, tercepat, terlama; 26 Nov) |
| R7 | Lama duduk dan perputaran meja | Jalan | Laporan | |
| R8 | Meja paling sering dipakai | Jalan | Laporan | |
| R9 | Riwayat per meja, untuk komplain | Jalan | Laporan | |
| R10 | Pisahkan pelayan dan tamu | Sebagian | - | Dipakai fitur lain. Label PELAYAN/tamu di video tetap tampil; angka pelayan di Beranda disembunyikan (ikut R19). Tamu bergaun atau berbaju putih di dekat bar masih dikira pelayan (A5 12 Jul); perlu contoh negatif di training berikutnya |
| R11 | Ukuran kunjungan meja: sendiri, berdua, rombongan 3+ (28 Nov; dulu 3–4 dan 5+ dipisah) | Jalan | Beranda, Laporan | 28 Nov: juga **pelanggan duduk** (= orang yang duduk di meja, dasar perbandingan dengan catatan pesanan restoran) dan rombongan per jam; jumlah orang disimpan sejak duduk |
| R14 | Lama meja dibersihkan setelah tamu pergi | Dikembangkan | Laporan | 27 Nov: Bergantung pada piring sisa; belum diuji di kamera. Dilihat dari piring sisa, gelas belum. Belum diuji di kamera |
| R15 | Laporan bersih meja sesuai jadwal, dengan foto bukti | Dikembangkan | Telegram | 27 Nov: Belum ada video bersih meja sungguhan. `/bersih`, pose bawaan tanpa training |
| R18 | Peringatan ruang makan penuh, per CCTV (nama CCTV, mis. "Floor A penuh: 8 dari 8 meja") | Jalan (1 Des) | Telegram, menu Peringatan | Semua meja yang terbaca terisi ≥ 2 menit, sekali per masa penuh. Catatan: meja yang tidak terbaca model tidak ikut dihitung (A5 12 Jul: 8 dari ±10 meja) |
| R19 | Ruang makan tanpa pelayan ≥ 5 menit, per CCTV | Jalan (1 Des) | Telegram, menu Peringatan | `RCIS_NO_STAFF_MINUTES` (5), hanya saat ada tamu duduk, staf di zona `staff` (bar) tidak dihitung. Akurasi ikut pengenalan pelayan (issue #3) |
| R28 | Jenis kelamin dan kelompok usia pengunjung | Dikembangkan | Laporan | 27 Nov: Akurasi di kamera belum diukur (validasi 75–81%). Usia hanya anak / dewasa sejak 26 Nov (keputusan user: lansia terlalu sulit; peluang lansia dari model ditambahkan ke dewasa) |
| R29 | Komposisi tamu per jam dan per hari (usia, jenis kelamin) | Dikembangkan | Laporan | 27 Nov: Ikut R28. 25 Nov. Ikut centangan R28 |

R12 (heatmap area ramai) dihapus 23 Nov karena tidak dipakai dashboard.

### 2.3 Dapur

Kamera di atas meja saji. Area masak tidak dianalisis karena tertutup badan pegawai. Semua baru diuji dengan video, belum dengan kamera dapur asli.

| Kode | Fitur | Status | Tampil di | Catatan |
|---|---|---|---|---|
| D1 | Jumlah pegawai di dapur sekarang | Jalan | Beranda | |
| D2 | Dapur kosong di jam buka | Jalan | Beranda, Telegram | `kitchen_empty_minutes` 5 |
| D3 | Piring menunggu di meja saji terlalu lama | Dikembangkan (29 Nov: belum ada video meja saji untuk uji) | Beranda, Telegram | `plate_late_minutes` 5. Meja saji = zona `pass`; tanpa zona = seluruh gambar |
| D4 | Piring keluar per jam dan per hari | Dikembangkan (sama dengan D3) | Laporan | |

Piring dapur sementara dikenali detektor restoran (`plate_food`). Model khusus dapur (`MODEL = "dapur"`) dipakai otomatis begitu `models/kitchen_detector.pt` ada.

### 2.4 Parkiran

CCTV "Parkiran" mendeteksi kendaraan, bukan orang. Bawaan: YOLO bawaan (mobil, motor, bus, truk), lebih bagus untuk kamera rendah/dekat. Untuk kamera tinggi yang melihat ke bawah, isi `parking_model_path: models/vehicle_detector.pt` di `configs/detection.yaml`. Semua baru diuji dengan video, belum dengan kamera parkir asli.

| Kode | Fitur | Status | Tampil di | Catatan |
|---|---|---|---|---|
| P1 | Mobil dan motor masuk/keluar per jam | Jalan | Laporan | Garis gerbang = `doors` di `configs/zones_cctv3.yaml` |
| P2 | Slot parkir terisi atau kosong | Disembunyikan | Beranda | Slot = zona `slot`, digambar sekali. **2 Des (user): dengan sudut kamera seperti video demo (miring, mobil saling menutupi) slot sangat sulit; pertimbangkan lagi saat ada kamera parkiran asli (sebaiknya tinggi, menghadap slot dari atas/depan)** |
| P3 | Peringatan parkir penuh | Disembunyikan | Beranda, Telegram | Tanpa slot: `parking_capacity`. Foto diburamkan seluruhnya. Ikut catatan sudut kamera P2 (2 Des) |
| P8 | Kendaraan di parkiran sekarang | Jalan | Beranda | |

Kamera luar ruang kena hujan dan gelap malam, dan motor yang parkir rapat bisa terhitung kurang. Uji dengan video lokasi sebelum dijanjikan ke restoran.

---

## 3. Rekomendasi fitur (belum dibuat)

Prioritas: **Tinggi** = data dan model sudah ada, kerja kecil, langsung berguna untuk manajer. **Sedang** = perlu zona, data beberapa minggu, atau fitur lain dulu. **Rendah** = perlu training baru atau alat tambahan.

### 3.1 Ruang makan

| Kode | Fitur | Prioritas | Kenapa berguna | Butuh |
|---|---|---|---|---|
| R30 | Usia dan jenis kelamin per meja / rombongan | Tinggi | Tahu tipe rombongan yang datang, misalnya keluarga dengan anak | R28 (sudah ada) |
| R23 | Saran meja untuk tamu baru | Sedang | Pelayan langsung tahu meja bersih yang kosong | R4, R14 (sudah ada) |
| R16 | Tamu menunggu meja di pintu | Sedang | Tamu tidak dibiarkan berdiri lama saat penuh | Zona pintu |
| R17 | Tamu pergi tanpa duduk | Sedang | Menghitung pelanggan yang hilang karena penuh/tidak dilayani | Zona pintu, R3 |
| R21 | Antrean kasir dan lama antre | Sedang | Tahu kapan kasir perlu tambahan orang | Zona kasir |
| R25 | Kursi terbuang: meja besar diisi 1–2 orang | Sedang | Atur ulang susunan meja | Data 2 minggu |
| R26 | Saran jumlah pelayan per jam | Sedang | Jadwal shift sesuai ramainya restoran | Data 4 minggu |
| R27 | Perkiraan ramai besok | Sedang | Siapkan bahan dan pegawai | Data 4 minggu |
| R20 | Tamu memanggil dengan angkat tangan | Rendah | Pelayan cepat datang | Model pose siap pakai, mudah salah |
| R22 | Coffee shop: dari pesan sampai minuman diterima | Rendah | Lama layanan untuk kafe | Mungkin training |
| R31 | Usia dan jenis kelamin dengan menu yang dipesan | Rendah | Menu laris per kelompok tamu | R28 + kasir/POS |

### 3.2 Dapur

| Kode | Fitur | Prioritas | Kenapa berguna | Butuh |
|---|---|---|---|---|
| D5 | Rata-rata waktu pelayan mengambil piring | Tinggi | Makanan tidak dingin di meja saji | Model sama dengan D3 (sudah ada) |
| D6 | Piring kotor menumpuk di area cuci | Rendah | Tahu kapan area cuci perlu bantuan | Training + video area cuci |
| D7 | Lama masak per menu | Rendah | Menu yang lama dimasak terlihat | Tablet dapur atau POS: kamera tidak tahu kapan pesanan mulai dimasak |
| D8 | Status pesanan untuk pembeli di restoran karcis | Rendah | Pembeli tidak bolak-balik bertanya | D7 + layar |
| D9 | Asap atau api | Rendah | Peringatan dini kebakaran | Training |
| D10 | Kepatuhan seragam dapur: topi koki dan masker | Sedang | SOP kebersihan (standar sistem AI dapur 明厨亮灶 di China) | Training dataset publik topi koki/masker; video demo `uji_18` sudah memperlihatkannya |

### 3.3 Parkiran

| Kode | Fitur | Prioritas | Kenapa berguna | Butuh |
|---|---|---|---|---|
| P4 | Rata-rata lama parkir | Tinggi | Tahu perputaran parkir dan tamu yang lama | P2 (sudah ada) |
| P6 | Kendaraan menghalangi jalan masuk atau pintu darurat | Tinggi | Keamanan, jalur darurat tetap kosong | Zona larangan |
| P5 | Tamu baru tiba di parkiran | Sedang | Pelayan siap menyambut | P1 (sudah ada) |
| P7 | Orang atau kendaraan di parkiran di luar jam buka | Sedang | Keamanan malam | Zona + uji kamera malam |

---

## 4. Tidak disediakan

- R24 Skor layanan harian: dihapus 2 Des (keputusan user). Gantinya kartu "Pengunjung datang" (R1) di ringkasan Laporan.
- R13 Tamu belum disapa pelayan: dihapus 2 Des (keputusan user: arti "disapa" ambigu dari kamera, dan bergantung pada pengenalan pelayan yang belum andal). Dihapus dari dashboard, bot (`/tugas`, peringatan), dan mesin; kolom `table_sessions.greeted_at` dibiarkan (selalu kosong). Riwayat peringatan lama berjenis `not_greeted` tetap terbaca di menu Peringatan.



1. Baca plat nomor. Plat menunjuk ke pemilik kendaraan (data pribadi, UU PDP).
2. Pengenalan wajah dan absensi per karyawan. Privasi; absensi sudah ditangani alat sidik jari atau QR.
3. Nilai kinerja per pelayan. Privasi; sistem tidak mengenali orang.
4. Tebakan hubungan tamu (keluarga, pasangan, teman).
5. Cek alat pelindung dapur (topi, masker). Pegawai sering membelakangi kamera.
6. Hitung masakan per menu dari kamera. Makanan tertutup dan bentuknya mirip; pakai D7.
7. Orang jatuh. Mudah salah, misalnya orang membungkuk atau mengepel.
