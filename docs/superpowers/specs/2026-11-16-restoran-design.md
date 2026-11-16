# Rancangan: perombakan RCIS dari kantor ke restoran

Tanggal: 16 November 2026. Status: menunggu persetujuan user.

## 1. Tujuan dan alasan

Project berpindah dari kasus kantor ke **kasus restoran** sebagai satu-satunya kasus. Pemilik restoran ingin tahu:
- berapa orang masuk dan keluar, dan lewat mana paling banyak
- di bagian ruangan mana orang duduk
- berapa lama orang tinggal
- berapa lama makanan datang
- jenis rombongan pengunjung

Di restoran, **meja dan kursi sering dipindah**. Karena itu meja harus dikenali otomatis oleh model, bukan digambar.

Uji coba tetap dilakukan di **ruang kantor user** dengan **satu CCTV** (BARDI, RTSP), sebelum dipasang di restoran.

## 2. Sasaran

**Sasaran**
- Meja dikenali otomatis oleh model `table` (training di Colab), tanpa digambar.
- Ruangan dibagi otomatis lewat `area_grid` (`[1, 1]` untuk uji kantor, `[3, 3]` untuk restoran).
- Jenis rombongan dari jumlah orang per sesi meja: sendiri (1) / berdua (2) / kelompok (3–4) / rombongan (5+).
- Pintu bernama (bisa lebih dari satu) digambar sekali; jika belum ada, kembali ke sisi gambar.
- Dashboard satu halaman sesuai mockup A.

**Bukan sasaran (sekarang)**
- Multi-kamera, HTTPS, alert jumlah orang maksimal, integrasi kasir/POS.

**Anti-sasaran (gagal walaupun "jalan")**
- Menebak usia, hubungan (pasangan, keluarga, teman), atau identitas pengunjung.
- Menyimpan foto/video pengunjung (kecuali foto alert yang kepalanya diburamkan, seperti sekarang).
- Mengharuskan user menggambar meja.
- Training di Mac.

## 3. Batasan

- Semua berjalan lokal di MacBook M4. Tanpa biaya cloud, satu proses = satu kamera.
- Model orang tetap YOLO11s COCO (`models/yolo11s.mlpackage`). Model kedua (`restaurant_detector.pt`: `table`, `plate_food`, `waiter`) dilatih user di Colab dari dataset Roboflow "Restaurant Tables" (CC BY 4.0).
- Database MySQL XAMPP `rcis`, dibaca Laravel. Tabel dibuat dari `dashboard/database/rcis.sql` dan migrasi Laravel. Test memakai `tests/memdb.py`.
- Privasi: lihat `docs/PRIVACY.md`. Gender tetap estimasi agregat.

## 4. Pendekatan yang dipertimbangkan

| | Pendekatan | Untung | Rugi |
|---|---|---|---|
| **Dipilih** | Meja dari model hasil training (`table`), diperbarui berkala | Meja boleh dipindah, tidak perlu menggambar | Perlu training di Colab; akurasi bergantung dataset |
| Ditolak | Meja dari YOLO COCO bawaan (`dining table`) | Tanpa training | Diuji 15 Nov: 0 meja terdeteksi di kamera user dan `sample.mp4` |
| Ditolak | Meja digambar tangan (zona `table`, cara lama) | Paling akurat | User harus menggambar ulang setiap meja dipindah |

| | Bagian ruangan | Alasan |
|---|---|---|
| **Dipilih** | Grid otomatis (`area_grid`) | Meja yang dipindah tetap masuk area yang benar |
| Ditolak | Nomor per meja | Nomor tertukar saat meja dipindah |
| Ditolak | Area bernama digambar | User harus menggambar |

| | Jenis rombongan | Alasan |
|---|---|---|
| **Dipilih** | Jumlah orang per sesi meja | Tanpa tebakan usia atau hubungan |
| Ditolak | + tanda "ada anak" | Tebakan usia (sensitif), sering salah saat duduk |
| Ditolak | Label keluarga/pasangan/teman | Menilai hubungan pribadi, murni tebakan |

| | Pintu | Alasan |
|---|---|---|
| **Dipilih** | Garis pintu bernama, dengan cadangan sisi gambar | Pintu tidak berpindah; akurat jika digambar, tetap jalan jika belum |

| | Dashboard | Alasan |
|---|---|---|
| **Dipilih** | Satu halaman (mockup A) | Pilihan user |

## 5. Keputusan rinci

### Mesin analitik (Python)

**Dihapus (khusus kantor)**
- Deteksi laptop: `laptop_*` di `AnalyticsConfig`/`detection.yaml`, pemisahan laptop di `pipeline.process_frame`, `_near_laptop`/`_update_laptop`/`_close_laptop`/`_laptop_active` di `analytics.py`, `add_activity` di `storage.py`, dan tabel `activity_events`.
- Zona `sisi_kiri`/`sisi_kanan` di dokumentasi. Mekanisme zona tetap ada untuk zona `restricted` dan `staff`.
- Zona jenis `table` gambar tangan diganti meja otomatis.
- Folder kosong `src/rcis/analytics/`, `src/rcis/storage/`, `src/rcis/events/`.

**Meja otomatis**
- `RestaurantDetector.detect()` juga mengembalikan kotak `table` (class `table_classes: ["table"]` di config).
- Daftar meja aktif diperbarui setiap `table_refresh_seconds: 300`: kotak `table` yang muncul di sebagian besar putaran deteksi dalam jendela itu dianggap meja. Meja baru dicocokkan ke meja lama dengan IoU, supaya sesi yang sedang berjalan tidak putus.
- Sebelum model `table` tersedia, fitur meja/makanan/rombongan mati dengan log warning (seperti sekarang jika file model tidak ada). Kunjungan, pintu, lama tinggal, gender, dan alert tetap jalan.

**Area**
- `area_grid: [baris, kolom]`, default `[1, 1]`. Nama area dari posisi titik tengah meja: baris depan/tengah/belakang (depan = bawah gambar, terdekat ke kamera), kolom kiri/tengah/kanan. Untuk `[1, 1]` namanya `ruangan`. Untuk `[2, 2]` dipakai depan/belakang × kiri/kanan.

**Duduk dan sesi meja**
- Duduk: kotak orang bersinggungan dengan kotak meja (diperlebar sedikit), dan orang hampir diam ≥ `sitting_min_seconds: 30`.
- Sesi dibuka saat orang pertama duduk, ditutup saat meja kosong ≥ `table_merge_gap_seconds: 120`.
- `party_size` = jumlah orang terbanyak yang duduk bersamaan di meja itu selama sesi. Pelayan (`is_staff`) tidak dihitung.
- Kategori rombongan dihitung di dashboard dari `party_size`, tidak disimpan.

**Makanan**
- Sama dengan logika sekarang (`_update_food`), tetapi memakai kotak meja hasil deteksi, bukan poligon zona. Piring yang sudah ada sebelum duduk tidak dihitung.

**Pintu**
- `configs/zones.yaml` mendukung `doors: [{name, start, end}]`. Format lama `door_line` tetap dibaca sebagai satu pintu bernama `pintu`.
- `scripts/draw_zones.py`: setelah `l` dan 2 klik, nama pintu diketik di terminal.
- Melintas garis menulis `line_crossings` dengan kolom baru `door`.
- Jika tidak ada pintu, arah datang = sisi gambar (`_edge_side`, seperti sekarang).

**Status live**
- `live_status` ditambah `tables_occupied` dan `tables_waiting_food`. Kolom `laptop_now` dihapus.

### Database

| Tabel | Perubahan |
|---|---|
| `table_sessions` | `table_zone` diganti `area`; tambah `party_size` |
| `line_crossings` | tambah `door` |
| `live_status` | `laptop_now` → `tables_occupied`, `tables_waiting_food` |
| `activity_events` | dihapus |

Perubahan masuk ke migrasi Laravel baru, `dashboard/database/rcis.sql`, dan `tests/memdb.py`.

**Data kantor lama:** dicadangkan dengan `mysqldump` ke `data/backups/`, lalu tabel analitik dikosongkan (akun tidak disentuh). Dikerjakan hanya setelah user mengonfirmasi sekali lagi.

### Dashboard (satu halaman, mockup A)

1. **Atas:** video live dengan kotak meja dan orang, plus angka saat ini: di dalam, meja terisi, meja menunggu makanan.
2. **Ringkasan rentang:** pengunjung, rombongan, rata-rata lama tinggal, rata-rata tunggu makanan.
3. **Grafik masuk/keluar per jam** (atau per hari untuk 7/30 hari), plus pintu terramai (atau sisi datang jika belum ada pintu).
4. **Jenis rombongan:** jumlah per kategori.
5. **Area ruangan:** jumlah rombongan, rata-rata lama duduk, dan rata-rata tunggu makanan per area.
6. **Tunggu makanan per jenis rombongan.**
7. **Gender** dan **alert** tetap ada.

Panel laptop dan sisi kiri/kanan dihapus. CSV disesuaikan dengan panel baru.

### Tetap tanpa perubahan

Koneksi kamera, YOLO orang, tracking dan relink, kunjungan, gender, alert dan blur, penyimpanan dengan antrian, backup, retensi (`activity_events` dikeluarkan dari daftar), server video (`src/rcis/web/`), login, peran admin/petugas, dan autostart.

## 6. Diserahkan ke pelaksana

- Cara tepat mengumpulkan kotak meja dalam satu jendela (aturan "sebagian besar putaran", ambang IoU).
- Margin pelebaran kotak meja untuk aturan duduk.
- Tata letak HTML/CSS dashboard, selama urutan panel sesuai di atas.
- Nama migrasi dan urutan commit.
- (Keputusan pelaksana) Jam alert di luar jam operasional tetap 08–17 untuk uji di kantor; di restoran cukup diubah `open_hour`/`close_hour` di config.

## 7. Selesai jika

- `pytest` dan `php artisan test` lulus, termasuk test baru untuk: refresh meja, duduk di meja, `party_size`, waktu tunggu makanan dengan meja hasil deteksi, beberapa pintu, dan nama area.
- Tanpa `restaurant_detector.pt`, program jalan normal di kamera user (kunjungan dan pintu tercatat), dengan warning fitur meja mati.
- Dashboard menampilkan semua panel di atas, dengan data uji di MariaDB sementara.
- Dokumentasi (`README.md`, `docs/PENJELASAN_PROJECT.md`, `docs/PRIVACY.md`, `docs/ARCHITECTURE.md`, `docs/CHECKLIST_SENIN.md`) sesuai kode baru.
- Uji di kantor dengan model hasil training: dilakukan setelah user selesai training (dikonfirmasi user).
