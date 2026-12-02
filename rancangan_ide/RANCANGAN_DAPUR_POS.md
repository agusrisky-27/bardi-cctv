# Rancangan Dapur, POS, Web, dan Telegram

Bahan diskusi dengan mentor dan pegangan agen (agy/Claude) untuk tahap berikutnya. Dibuat 2 Des 2026.

Status: **rancangan**. Bagian bertanda "Keputusan user" belum diputuskan. Jangan dibangun sebelum user memilih.

---

## 1. Posisi project (untuk dijelaskan saat demo Jumat 4 Des)

| CCTV | Lokasi | Status | Kalimat untuk mentor |
|---|---|---|---|
| 1 | Ruang makan | Fitur inti jalan dan teruji (lihat `LANDASAN_TEORI.md` bagian 5) | "Ruang makan sudah berjalan: tamu duduk, rombongan, lama duduk, makanan datang, pelayan, alert Telegram." |
| 2 | Dapur | D1 (orang di dapur) dan D2 (dapur kosong) jalan. D3/D4 menunggu data meja saji | "Kami sedang merancang fitur dapur dari data dapur asli, dengan landasan teori supaya tidak salah arah." |
| 3 | Parkiran | P1 (kendaraan masuk/keluar) jalan. P2/P3 sulit dengan sudut kamera sekarang | "Slot parkir butuh kamera dari atas. Dengan sudut sekarang kami hanya menghitung kendaraan lewat gerbang." |

Pesan utama untuk mentor: **RCIS tidak menggantikan POS, manajer, atau pelayan.** RCIS adalah "mata tambahan" yang mencatat hal fisik yang tidak tercatat di POS, lalu memberi tahu saat perlu tindakan.

---

## 2. Apa itu POS, dan bedanya dengan CCTV

**POS (Point of Sale)** adalah sistem kasir dan pesanan restoran. Isi umumnya:

| Bagian POS | Fungsi | Data yang dihasilkan |
|---|---|---|
| Input pesanan (kasir / tablet pelayan) | Pelayan mencatat pesanan per meja | nomor meja, menu, jumlah, jam pesan, jumlah tamu (*covers*) |
| KDS (*Kitchen Display System*) / printer dapur | Pesanan muncul di layar/kertas dapur. Koki menekan "mulai" / "selesai" | jam mulai masak, jam selesai |
| Pembayaran | Tagihan, diskon, metode bayar | total belanja, jam bayar |
| Menu dan stok | Harga, bahan habis | stok |
| Laporan | Penjualan per jam/menu/kasir | omzet |

POS dan CCTV saling melengkapi:

| | POS tahu | CCTV (RCIS) tahu |
|---|---|---|
| Sumber | Tombol yang ditekan manusia | Yang terlihat di kamera |
| Kuat di | **Apa** yang dipesan, **berapa** uangnya, **menu mana** | **Kejadian fisik**: tamu duduk, meja kosong/terisi, piring datang, pelayan ada/tidak, piring menunggu di meja saji |
| Buta di | Tamu yang duduk tapi belum dilayani, tamu yang pergi tanpa pesan, makanan yang sudah siap tapi belum diantar | Isi pesanan, menu, harga, identitas pesanan |

Catatan: sistem POS kantor belum kami lihat. Tabel di atas adalah POS restoran pada umumnya.

---

## 3. Cara CCTV + POS dipadukan

Kunci penghubungnya adalah **nomor meja + jam**. POS mencatat "meja 5, pesan 12:03". RCIS mencatat "meja 5, tamu duduk 11:58, makanan datang 12:21".

Syarat: nama meja RCIS (otomatis dari model) dipetakan sekali ke nomor meja POS oleh admin.

### 3.1 Insight yang hanya muncul jika keduanya digabung

| Insight | Rumus | Gunanya |
|---|---|---|
| Waktu pesan → makanan sampai di meja | jam piring terlihat di meja (RCIS) − jam pesan (POS) | Waktu layanan nyata per pesanan dan per menu |
| Tamu duduk tapi belum pesan | sesi meja terbuka (RCIS) tanpa pesanan POS > X menit | Alert "meja 5 belum dilayani" |
| Tamu pergi tanpa transaksi (*walk-out*) | sesi meja selesai (RCIS) tanpa pesanan/bayar POS | Tahu berapa tamu hilang |
| Pendapatan per kursi per jam (RevPASH, Kimes dkk. 1998) | omzet (POS) ÷ jam-kursi terpakai (RCIS) | Ukuran utama revenue management restoran |
| Belanja per orang | omzet (POS) ÷ jumlah orang duduk (RCIS) | Dibandingkan per jam/hari |
| **Uji akurasi RCIS** | jumlah tamu per pesanan (POS *covers*) vs `party_size` (RCIS) | POS menjadi ground truth untuk membuktikan akurasi kita (bukti untuk laporan) |
| Status "sudah diantar" otomatis | pesanan meja 5 di POS + piring terlihat di meja 5 | Pelayan tidak perlu menekan tombol "diantar" |

### 3.2 Cara teknis (bertahap, dari paling mudah)

| Tahap | Cara | Usaha | Keuntungan |
|---|---|---|---|
| A | Ekspor CSV POS harian, diimpor ke RCIS | Kecil | Uji akurasi + laporan gabungan, tanpa mengubah POS |
| B | RCIS membaca database POS (akun *read-only*) | Sedang | Laporan otomatis tiap hari |
| C | POS mengirim kejadian ke RCIS (`POST /api/pos/...` webhook) saat pesan/selesai/bayar | Butuh tim POS | Alert langsung ("belum dilayani", "sudah diantar") |

**Rekomendasi:** mulai dari tahap A, karena tahap A sudah cukup untuk membuktikan akurasi di laporan. Tahap C hanya dibuat bila kantor setuju membuka API POS.

Keputusan user: tahap mana yang ditawarkan ke kantor.

### 3.3 Kasus "pelanggan tidak tahu makanannya sedang dibuat"

Pendapat kami: **ini bukan tugas CCTV dapur, tetapi tugas POS/KDS.**
- Status "diterima → dimasak → siap" paling akurat dari tombol koki di KDS.
- Kamera dapur tidak bisa tahu piring mana milik pesanan siapa. Uap, banyak alat masak, dan makanan yang mirip membuat pelacakan per pesanan tidak realistis. Ini sama dengan fitur D7/D8 di `FITUR.md` yang diberi prioritas rendah.

Bagian yang bisa dibantu CCTV:
1. **"Siap tapi belum diantar":** piring menunggu di meja saji (*pass*) lebih dari X menit memicu alert ke pelayan (D3). Kamera hanya melihat zona meja saji, tanpa melacak per pesanan.
2. **"Sudah diantar":** piring terlihat di meja tamu (R6 ruang makan, sudah ada) menandai status akhir.

Jadi status untuk pelanggan = KDS (dimasak/siap) + RCIS (diantar). Tanpa POS, CCTV hanya bisa memberi alert ke staf, tidak bisa memberi status per pesanan ke pelanggan.

### 3.4 Status meja kosong/terisi untuk staf (diskusi 2 Des)

**Kita tidak membuat POS.** POS sudah dimiliki kantor. Tugas RCIS adalah **menyediakan data** yang bisa ditampilkan oleh POS.

**Apakah info "meja kosong" layak?** Layak, terutama bila ditampilkan di tempat staf sudah bekerja:
- Penerima tamu langsung tahu meja yang bisa dipakai, tanpa berkeliling.
- Di POS, meja dianggap "terisi" selama tagihan masih terbuka. Kamera bisa melihat hal yang tidak tercatat di POS:

| POS | Kamera | Artinya |
|---|---|---|
| Tagihan terbuka | Meja kosong | Tamu sudah pergi tapi belum dibayar / belum ditutup kasir, atau meja perlu dibersihkan |
| Tidak ada tagihan | Meja terisi > X menit | Tamu duduk tapi belum dilayani |

**Data sudah ada:** mesin menulis status setiap meja ke `live_status.tables_json` setiap 5 detik (nama, kosong/terisi/menunggu, jumlah tamu). Dashboard sudah memakainya untuk denah R4 (`/live?cam=N`, butuh login).

**Pilihan cara menampilkan:**

| Cara | Isi | Usaha |
|---|---|---|
| 1. API status meja untuk POS | `GET /api/meja?cam=1` dengan header `Authorization: Bearer <RCIS_API_KEY>`, jawaban JSON `[{meja, status, tamu, sejak}]` tanpa video/foto. POS memanggilnya tiap ±5 detik dan mewarnai denah mejanya | RCIS: kecil (1 route + test). POS: tim kantor menambah pemanggilan |
| 2. Halaman ringkas `/meja` di web RCIS | Denah warna saja, tanpa video, untuk tablet staf | Kecil |
| 3. Telegram `/status` | Daftar meja kosong saat ditanya | Sudah ada sebagian |

**Rekomendasi:** cara 1 (API) sebagai bentuk integrasi resmi. Untuk demo tanpa POS kantor, cara 2 bisa dipakai sebagai contoh "tampilan POS".

**Syarat dan pengaman API:**
- Kunci API disimpan di `.env` (`RCIS_API_KEY`), tidak pernah di git. Kunci hanya baca dan bisa diganti kapan saja.
- Hanya jaringan lokal restoran. Kalau POS berjalan di cloud, perlu HTTPS dan IP yang diizinkan.
- Isinya hanya angka dan status, tanpa video, foto, atau data per orang.
- Nama meja RCIS (otomatis dari model) dipetakan sekali ke nomor meja POS oleh admin.
- Akurasi status kosong/terisi belum diuji dengan ground truth. Uji dulu (skill `rcis-uji-akurasi`) sebelum ditawarkan ke kantor.

Keputusan user: membangun API (cara 1), halaman ringkas (cara 2), atau keduanya.

### 3.5 Kalau sudah tertaut POS, laporan diunduh dari mana?

| Tingkat tautan | Cara | Unduh laporan dari |
|---|---|---|
| 1. Tombol | Menu POS diberi tombol "Laporan CCTV" yang membuka web RCIS (login sama atau link bertanda tangan) | RCIS |
| 2. Data | POS mengambil angka RCIS lewat API (status meja, rekap harian) dan menampilkannya di laporannya sendiri | POS (angka RCIS ikut di laporan POS) |
| 3. Laporan gabungan | RCIS mengambil data POS (CSV tahap A atau API), lalu membuat laporan gabungan: tamu + omzet + waktu layanan | RCIS (PDF/Excel yang sudah ada) |

Rekomendasi:
- **Laporan tetap diunduh dari RCIS**, karena RCIS pemilik data kamera dan fitur PDF/Excel-nya sudah ada.
- POS cukup menampilkan info kecil yang dipakai setiap saat (status meja) dan tombol ke laporan RCIS (tingkat 1 + 2).
- Laporan gabungan (tingkat 3) dibuat setelah contoh data POS didapat.

Untuk restoran yang belum punya POS: tawarkan **POS kantor + RCIS sebagai satu paket**. Jangan membuat POS baru, karena POS butuh pembayaran, pajak, stok, dan printer, dan kantor sudah memilikinya.

**Satu aplikasi POS, bukan dua versi.** RCIS dipasang sebagai **modul tambahan (add-on)** yang dinyalakan per restoran:
- Pengaturan POS per restoran: `rcis_aktif` (ya/tidak), alamat server RCIS, dan `RCIS_API_KEY`.
- Restoran A (hanya POS): modul mati, menu CCTV tidak muncul.
- Restoran B (POS + RCIS): modul menyala, muncul status meja dan tombol "Laporan CCTV".
- Perubahan di POS kecil: satu halaman pengaturan, satu menu, satu kartu status meja. POS tidak perlu dirombak.
- Satu kode untuk semua restoran, sehingga perbaikan bug cukup dilakukan sekali. Harga dibedakan lewat lisensi/paket, bukan lewat aplikasi terpisah.

Etika: fitur dapur dan staf mengukur **jumlah dan beban** (staf per jam, piring menunggu), bukan menilai satu orang "malas". Penilaian per orang termasuk pemantauan pekerja, yang berisiko privasi (UU PDP) dan kepercayaan staf.

---

## 4. Dapur (CCTV 2): apa yang dihitung, ditampilkan, dan tujuannya

### 4.1 Batasan nyata kamera dapur
- Uap, minyak, dan lensa berkabut menurunkan kualitas deteksi.
- Banyak benda mirip piring (wajan, mangkuk, baskom). Di `uji_18`, wajan kosong terbaca sebagai piring.
- Koki bergerak cepat dan saling menutupi.

Strategi: **fokus ke satu zona sempit dan jelas, yaitu meja saji (*pass*)**. Pass adalah titik serah makanan dari dapur ke pelayan: lebih sedikit uap, benda lebih sedikit, dan maknanya jelas.

### 4.2 Fitur dapur (dinilai ulang)

| Kode | Fitur | Tujuan / insight | Bisa dengan kamera? | Saran |
|---|---|---|---|---|
| D1 | Jumlah orang di dapur sekarang | Staf cukup atau tidak per jam | Ya, teruji 95% (38/40) | Pertahankan |
| D2 | Dapur kosong di jam buka | Keamanan (kompor menyala tanpa orang), SOP | Ya | Pertahankan |
| D3 | Piring menunggu di pass > X menit | Makanan dingin, pelayan kurang | Ya, bila kamera melihat pass | **Prioritas 1** setelah data dapur datang |
| D4 | Piring keluar per jam | Beban/hasil dapur per jam (produktivitas). Bersama D1: piring per koki per jam | Ya, turunan D3 | Prioritas 2. Tanpa POS, angka ini hanya hitungan piring, bukan pesanan |
| D5 | Rata-rata lama piring menunggu diambil | Kecepatan pelayan mengambil | Ya, turunan D3 | Prioritas 2 |
| D7/D8 | Lama masak per menu, status pesanan pelanggan | Info pelanggan | Tidak realistis dengan kamera | Serahkan ke POS/KDS |
| D9 | Asap/api | Keselamatan | Perlu training + data | Nanti |
| D10 | Topi koki + masker | SOP kebersihan | Perlu training | User memutuskan tidak dulu |

**Teori pendukung D3–D5:** Hukum Little (Little, 1961 ○), L = λ × W.
- L = rata-rata piring yang menunggu di pass.
- λ = piring keluar per jam (D4).
- W = rata-rata lama menunggu (D5).

Ketiga angka itu saling terkait, jadi satu bisa dipakai untuk mengecek yang lain. Waktu tunggu yang panjang menurunkan kepuasan pelanggan (Davis & Vollmann, 1990 ✓).

**Contoh insight yang dihasilkan:**
- "Jam 12–13: 48 piring keluar, rata-rata menunggu di pass 4 menit, dapur 3 orang." Artinya dapur cukup, pengantaran yang lambat.
- "Piring menunggu lama terjadi saat pelayan di ruang makan < 2 orang (R19)." Artinya tambah pelayan di jam itu.

### 4.3 Data dapur yang dibutuhkan
1. Rekaman CCTV dapur asli yang **memperlihatkan meja saji** (pass), minimal 1 jam ramai dan 1 jam sepi.
2. Frame diambil, lalu diunggah ke Roboflow privat `riskynotrisk/dapur-cctv`. Label: `plate_food` (piring berisi di pass) dan `alat_masak` (wajan/panci/baskom sebagai pembeda).
3. Training di Kaggle: `colab/train_kitchen_and_table_state_kaggle.ipynb` dengan `MODEL="dapur"`, menghasilkan `kitchen_detector.pt`.
4. Gambar zona `pass` (`scripts/draw_zones.py --camera 2`).
5. Uji D3 dengan ground truth manual (skill `rcis-uji-akurasi`). D3 baru dibuka bila hasilnya ≥ 80%.

Keputusan user: fitur dapur mana yang dikerjakan (saran: D1 + D2 + D3, lalu D4/D5).

---

## 5. Fungsi web dan Telegram

### 5.1 Pembagian peran (rekomendasi)

| Alat | Untuk siapa | Kapan dibuka | Isi |
|---|---|---|---|
| **Telegram** | Manajer/supervisor (grup) | Tidak perlu dibuka. Pesan datang sendiri | Alert yang butuh tindakan: makanan > 20 menit, tidak ada pelayan 5 menit, ruang makan penuh, piring menunggu di pass, dapur kosong, mesin mati. Rekap harian 17:30. Perintah `/status`, `/meja N` |
| **Web: Laporan** | Pemilik/manajer | Sesekali (harian/mingguan), untuk keputusan | Tren pelanggan, jam ramai, lama duduk, rombongan, dapur per jam, parkir. PDF/Excel untuk rapat |
| **Web: Beranda (live)** | Supervisor | Saat dibutuhkan, atau di satu layar staf | Angka sekarang + video + papan tugas |

**Jawaban pertanyaan utama: apakah web harus terus menyala di tablet?**
- **Mesin dan server harus selalu jalan** (mini PC/Mac di restoran) supaya data tercatat dan Telegram terkirim.
- **Halaman web tidak perlu terus ditampilkan.** Alert sudah ditangani Telegram, jadi tidak ada orang yang harus menatap layar.
- **Tablet staf opsional**, hanya bila restoran mau, misalnya di bar atau dekat pass. Isinya cukup papan tugas: meja menunggu makanan dan piring menunggu di pass. Video tidak perlu ditampilkan.
- **Jangan dipasang di area pelanggan.** Video CCTV memperlihatkan wajah tamu (UU PDP). Status untuk pelanggan, bila ada, datang dari POS/KDS, bukan dari dashboard RCIS.
- Bila digabung dengan POS (tahap C), angka RCIS bisa muncul sebagai satu kartu di layar POS. Pegawai tidak perlu membuka aplikasi baru.

Keputusan user: perlu mode "layar staf" (tablet) atau cukup web + Telegram.

### 5.2 Apakah RCIS memudahkan atau mempersulit?

| Memudahkan | Risiko mempersulit | Cara kami menekan risiko |
|---|---|---|
| Manajer tidak perlu menonton CCTV terus | Alert salah membuat staf kesal lalu mengabaikan Telegram | Hanya fitur yang terbukti ≥ 80% yang ditampilkan (`ready` di `config/rcis.php`). Tiap alert hanya dikirim sekali per kejadian |
| Data jam ramai untuk jadwal staf | Satu aplikasi lagi untuk dibuka | Telegram datang sendiri. Web hanya untuk laporan |
| Bukti layanan (waktu tunggu) tanpa input manual | Privasi tamu | Tanpa pengenalan wajah, foto diburamkan, data wajah privat |

---

## 6. Alur project ke depan (urutan kerja)

1. **Jumat 4 Des, demo:** CCTV 1 (selesai), CCTV 2 + 3 (rancangan ini + D1/D2/P1 yang sudah jalan), `LANDASAN_TEORI.md`.
2. **Data dapur:** agy mengambil rekaman dapur, lalu frame, Roboflow, label, audit (skill `rcis-data-training`).
3. **Training dapur di Kaggle** (oleh user), lalu memasang `kitchen_detector`, menggambar zona pass, dan menguji D3.
4. **Training restoran v7** (oleh user), lalu membandingkan dengan v4 di klip 12 Juli. Dipasang hanya bila lebih baik.
5. **POS tahap A:** minta contoh CSV pesanan dari kantor, lalu uji akurasi jumlah tamu.
6. Setelah itu: layar staf (bila dipilih) dan POS tahap B/C.
