# Status Project RCIS (per Rabu, 2 Desember 2026)

Catatan final posisi project: apa yang sudah jadi, buktinya, apa yang belum, dan langkah berikutnya. Untuk tim, mentor, dan AI agent (Claude, agy) yang melanjutkan. Detail harian ada di `DOKUMENTATION.md`; daftar semua kode fitur di `rancangan_ide/FITUR.md`.

## 1. Ringkasan

RCIS (*Restaurant CCTV Intelligence System*) mengubah video CCTV restoran menjadi angka dan peringatan untuk pemilik/manajer: orang di dalam, meja kosong/terisi, lama duduk, ukuran rombongan, waktu makanan datang, pelayan ada atau tidak, dapur, dan parkiran. Semua berjalan lokal (mesin Python di MacBook Air M4, dashboard Laravel + MySQL, bot Telegram), tanpa cloud dan tanpa pengenalan wajah.

| Hal | Kondisi 2 Des 2026 |
|---|---|
| Repo | GitHub `agusrisky-27/bardi-cctv`, **public**, branch `main`, 83 commit, kontributor utama Risky; Ryan (PR #11) belum di-merge |
| Test | 158 test Python (`pytest --collect-only`) + 66 test Laravel (`php artisan test --list-tests`) |
| Model terpasang | Model restoran **v4** (CoreML), YOLO11s orang (CoreML), gender + usia (CoreML), YOLO11n-pose (R15), kendaraan (opsional) |
| Dataset terbaru | Roboflow `object-direction-4hzkg` **versi 7** (7.454 gambar), siap ditraining; belum ditraining |
| Demo | `bash scripts/uji.sh demo` (Mac) / `python scripts/demo.py` (Windows), database `rcis_demo`; data disimpan sampai presentasi Jumat 4 Des (`RCIS_DEMO_KEEP=1`) |
| Issue terbuka | 10 (#1–#10), lihat bagian 7 |

## 2. Arsitektur singkat

```
CCTV (RTSP) / video demo
   -> mesin Python per CCTV (src/rcis): YOLO orang + ByteTrack -> detektor restoran (meja/piring/pelayan)
      -> analitik (duduk, sesi meja, makanan, staf, dapur, parkiran) -> MySQL (rcis / rcis_demo)
      -> web kecil port 8000+N-1: video live + foto alert (link bertanda HMAC)
   -> dashboard Laravel (port 8080): Beranda, Laporan, Peringatan, Akun
   -> bot Telegram (php artisan rcis:bot): perintah + peringatan otomatis + rekap harian 17:30
```

- Satu proses mesin per CCTV (`--camera N`). Lokasi (ruang makan/dapur/parkiran) dan fitur dipilih per CCTV di dashboard (tabel `cameras`).
- Fitur yang belum terbukti 80–100% benar diberi `'ready' => false` di `dashboard/config/rcis.php`: tetap terlihat di form sebagai "Sedang dikembangkan", tidak tampil di Beranda/Laporan/Telegram.
- Privasi: tanpa face recognition, potongan gambar orang tidak disimpan, foto alert diburamkan. Sejak 20 Nov gender dan kelompok usia boleh ditebak per kunjungan (keputusan Risky + mentor).

## 3. Fitur saat ini (sumber: `dashboard/config/rcis.php`)

### Ruang makan

| Kode | Fitur | Tampil di | Status | Bukti / catatan |
|---|---|---|---|---|
| R1 | Pengunjung hari ini (semua yang masuk, reset 00:00) | Beranda; Laporan kartu "Pengunjung datang" | Siap | Perkiraan dari `visits` karena garis pintu belum digambar (issue #8) |
| R2 | Orang di dalam sekarang | Beranda | Siap | Dipakai di demo; akurasi belum diukur |
| R4 | Meja kosong/terisi (denah nyata, jumlah orang per meja) | Beranda | Siap | Model v4 mengenali 8–9 meja di kamera A5 Baba Bistro |
| R6 | Waktu tunggu makanan + papan tugas | Beranda, Laporan | Siap (dibuka agy 1 Des) | Piring terdeteksi 63/89 (71%) di A5 15 Jul, 35 deteksi salah (issue #1) |
| R7 | Lama duduk | Laporan | Siap | Belum dibandingkan dengan hitungan manual |
| R11 | Ukuran rombongan (sendiri / berdua / rombongan 3+) | Laporan | Siap | Belum dibandingkan dengan catatan pesanan restoran |
| R18 | Telegram: ruang makan penuh (semua meja terisi ≥ 2 menit, per CCTV, nama CCTV) | Telegram | Siap | Test kode lulus; hanya menghitung meja yang terbaca model |
| R19 | Telegram: tanpa pelayan ≥ 5 menit saat ada tamu duduk (per CCTV; barista bar tidak dihitung) | Telegram | Siap | Bergantung pengenalan pelayan (issue #3) |
| R28 | Jenis kelamin + usia (anak/dewasa) | Laporan | Siap (dibuka agy 1 Des) | 150 orang: gender ditebak 36%, benar 84%; usia benar 88%, **anak 0/7**; dihitung per kunjungan (bisa dobel) (issue #2, #10) |
| R14 | Lama meja dibersihkan | – | Sedang dikembangkan | Menunggu data |
| R15 | Bersih meja sesuai jadwal + foto bukti | – | Sedang dikembangkan | Belum ada rekaman bersih-bersih asli |
| R24 | Skor layanan | – | **Dihapus 2 Des** | Diganti kartu "Pengunjung datang" (keputusan Risky) |
| R13 | Tamu belum disapa | – | **Dihapus 2 Des** | Arti "disapa" ambigu dari kamera (keputusan Risky) |

### Dapur

| Kode | Fitur | Status | Bukti |
|---|---|---|---|
| D1 | Pegawai di dapur sekarang | Siap | Benar 38/40 cuplikan (95%) di `uji_18` |
| D2 | Dapur kosong di jam buka | Siap | Kosong terdeteksi 2/2 |
| D3 | Lama piring menunggu diantar | Sedang dikembangkan | Butuh video meja saji + `kitchen_detector` (issue #7) |
| D4 | Piring keluar per jam | Sedang dikembangkan | Sama dengan D3. Arti: jumlah piring yang diambil dari meja saji (pass) tiap jam = berapa masakan yang dikeluarkan dapur per jam; masih dipertimbangkan Risky |

### Parkiran

| Kode | Fitur | Status | Bukti |
|---|---|---|---|
| P8 | Kendaraan sekarang (motor/mobil/bus-truk) | Siap | Hanya demo video YouTube Jepang |
| P1 | Masuk/keluar per jam lewat garis gerbang | Siap | Hanya demo; garis gerbang digambar per kamera |
| P2 | Slot parkir terisi/kosong | Disembunyikan | Kotak slot membingungkan (26 Nov); dengan sudut kamera seperti video demo sangat sulit, dipertimbangkan lagi saat ada kamera parkiran asli (2 Des) |
| P3 | Peringatan parkir penuh | Disembunyikan | Ikut P2 |

### Umum

- Laporan: perbandingan dengan periode sebelumnya (U9), grafik pelanggan duduk per jam, log per jam, meja + riwayat, "Yang perlu diketahui".
- Unduh Excel (CSV, hanya fitur yang dicentang + siap) dan Simpan PDF (dokumen bertabel).
- Menu **Peringatan**: riwayat alert 30 hari, saring rentang/CCTV/jenis, foto buram dibuka sebagai pop-up.
- Bot Telegram: `/status /tugas /rekap /meja N /diam N /bersih /bantuan`; mesin offline > 5 menit; rekap harian 17:30.
- Tombol admin "Kenali ulang meja" (kalibrasi cepat), tambah/ubah CCTV dari dashboard, akun admin/petugas.

## 4. Model dan data

| Model | File | Hasil | Status |
|---|---|---|---|
| Restoran (meja/piring/pelayan) **v7** | `models/restaurant_detector.mlpackage` (+ `.pt`) | Kaggle: P 0,929, R 0,920, mAP50 0,943. Mac, 164 gambar A5 15 Jul: mAP50 0,903 (v4 0,891); piring 0,784 (v4 0,756) | **Terpasang 3 Des** |
| Restoran v4 | `models/backup/restaurant_detector_kaggle_v4_2026-11-26.*` | P 0,944, R 0,906, mAP50 0,944 | Cadangan |
| Orang | `models/yolo11s.mlpackage` | bawaan COCO | Terpasang |
| Gender / usia | `gender_classifier.mlpackage`, `age_classifier.mlpackage` | lihat R28 | Terpasang |
| Makanan terpisah | `models/food_detector.pt` | mAP50 0,738 vs `plate_food` v4 0,756 | **Tidak dipakai** (tidak lebih baik) |
| Dapur | `kitchen_detector` | – | Notebook siap (`MODEL="dapur"`), belum ada data dapur |
| Kendaraan | `vehicle_detector.pt` | mAP50 0,969 (validasi); lemah untuk kamera dekat | Opsional, bawaan tetap YOLO COCO |

**Dataset restoran (Roboflow, privat):**

| Versi | Isi | Catatan |
|---|---|---|
| v3 (25 Nov) | 1.424 frame SSD Baba Bistro 4/5/11/15/18 Jul | 15 Jul = validasi |
| v4 (26 Nov) | v3 + 39 pelayan + 84 piring yang terlewat | model terpasang sekarang |
| v5 (29 Nov) | v4 + 104 frame 11 Jul dicek manual | 4.174 gambar |
| v6 (2 Des) | v5 + 1.099 frame Social Monkey | **Jangan dipakai**: pelayan ±60%, piring ±35% berlabel |
| **v7 (2 Des)** | v6 dengan label Social Monkey dilengkapi (+163 pelayan, +89 piring) | 7.454 gambar (train 7.259, valid 190, test 5); notebook `PIN = 7` |

- **Baba Bistro** (data Fajar, izin pemilik ada): kamera A5 "Floor2-Stair" (ruang bar) dan A16 "Floor2-Back". Rekaman **12 Juli khusus uji/demo**, tidak pernah ditraining.
- **Social Monkey** (Monkey Forest Ubud, dicari rekan 2 Des): 4 kamera (ch01 bar "Office", ch02 "Floor2", ch03 teras "Ubud Kantin", ch14 "Entrance"), rekaman 7 Nov 2026. Diunggah agy ke `rcis/social-monkey`, dilabel Claude: 6.724 meja (peta per kamera), 595 pelayan (kaos hitam), 498 piring. Jam DVR tertulis 00–07 padahal siang (Dugaan: jam DVR UTC). Izin pemilik belum tercatat.
- Workspace Roboflow: pribadi `riskynotrisk` (dipakai notebook training, kunci `ROBOFLOW_API_KEY`) dan tim `rcis` (kunci `ROBOFLOW_API_KEY_TIM`). Panduan unggah rekan: `rancangan_ide/UNGGAH_ROBOFLOW.md`.

## 5. Keputusan penting (ringkas, terbaru dulu)

- 2026-12-03: Demo 4 CCTV (1 Baba Bistro, 2 Social Monkey ch14, 3 dapur, 4 parkiran); Laporan per CCTV; D3/D4/P2/P3 tampil sebagai "uji coba"; Laporan dapur D1/D2 dari tabel `kitchen_staff`. Drive tim tidak punya kamera dapur.
- 2026-12-02: R13 tamu belum disapa dihapus (ambigu); R14/R15 tetap menunggu data; P2/P3 dipertimbangkan ulang sesuai sudut kamera parkiran asli.
- 2026-12-02: Skor layanan (R24) dihapus; diganti total pengunjung di Laporan. R1 kembali sebagai "Pengunjung hari ini" di Beranda (reset 00:00).
- 2026-12-02: Label dari tebakan model wajib diaudit sebelum training; v6 dibatalkan karena objek yang tidak ditebak model jadi tanpa label (contoh negatif palsu).
- 2026-12-02: Video demo/uji Social Monkey lewat Drive `deteksi` (privat), bukan git; data wajah tidak pernah ke repo public.
- 2026-12-02: Data rekan masuk Roboflow lewat agen (agy) di laptop rekan, bukan lewat Mac (Mac tidak panas, tidak ada salinan ganda).
- 2026-12-01: Fitur ruang makan diringkas: R18/R19 per CCTV dengan nama CCTV; R13 dan bersih meja ditunda sampai ada data.
- 2026-12-01: Model makanan terpisah dicoba, tidak dipasang (tidak lebih baik).
- 2026-11-28: "Pelanggan" = orang yang duduk di meja ≥ 20 dtk dan bukan pelayan; kategori sendiri/berdua/rombongan 3+.
- 2026-11-27: Dashboard hanya menampilkan fitur yang 80–100% benar.
- 2026-11-24: Ruang makan hanya memakai rekaman asli restoran (video internet ruang makan dihapus).
- 2026-11-20: Gender dan usia boleh ditebak per kunjungan; tetap tanpa pengenalan wajah dan tanpa menebak hubungan tamu.
- 2026-11-16: Project khusus restoran; meja dari model, bukan digambar.

## 6. Cara menjalankan

```bash
cd /Users/agusrisky/Documents/cctv
RCIS_DEMO_KEEP=1 bash scripts/uji.sh demo   # demo 4 CCTV, data rcis_demo dipertahankan (sampai 4 Des)
bash scripts/uji.sh                         # kamera asli, database rcis ASLI
bash scripts/bersihkan.sh                   # matikan sisa proses RCIS (mematikan demo yang sedang jalan!)
PYTHONPATH=src .venv/bin/python -m pytest -p no:cacheprovider -o addopts="" -q
cd dashboard && php artisan test
```

Rekan Windows: `rancangan_ide/MULAI_DI_LAPTOP_BARU.md` (`scripts/ambil_data.py` + `scripts/demo.py`). Dashboard http://localhost:8080. Training hanya lewat notebook `colab/` (Kaggle/Colab), tidak pernah di Mac.

## 7. Masalah yang belum beres (issue GitHub)

| Issue | Masalah |
|---|---|
| #1 | Piring/makanan masih lemah dari kamera jauh (R6) |
| #2 | Akurasi gender/usia belum layak, anak tidak dikenali (R28) |
| #3 | Tamu bergaun/berbaju gelap masih dikira pelayan (R19 ikut terpengaruh) |
| #4 | Meja di restoran lain harus dikenali tanpa digambar |
| #5 | `demo.py` dan `ambil_data.py` belum diuji di Windows |
| #6 | Belum ada file LICENSE (Ultralytics + ByteTrack AGPL-3.0) |
| #7 | D3/D4 butuh video meja saji |
| #8 | Garis pintu belum digambar (R1 masih perkiraan) |
| #9 | Test kecepatan kadang gagal saat Mac sibuk |
| #10 | Gender/usia dihitung per kunjungan, bisa dobel |

Lainnya:
- Laporan dan bot belum memisahkan angka per CCTV di lokasi yang sama (`camera_id` belum difilter di `StatsService`, ekspor, `TelegramBot`).
- Auto-start belum dipasang; video live `/video` tidak diburamkan (hanya foto alert).
- Label v7 belum sempurna: sebagian piring kecil/tertutup dan staf ch02 di balik kasir masih tanpa label.
- PR #11 Ryan (`fitur/dapur-parkiran`) konflik dengan `main`; Ryan belum tercatat di Contributors sampai PR di-merge.

## 8. Langkah berikutnya

1. **Risky:** training model restoran v7 di Kaggle (`PIN = 7`, Secret `ROBOFLOW_API_KEY` workspace `riskynotrisk`), unduh `best.pt`.
2. **Claude:** pasang `best.pt`, ekspor CoreML, bandingkan dengan v4 di klip uji 12 Juli (meja, piring, pelayan). Dipasang hanya kalau lebih baik.
3. **Rekan/agy:** unggah video satu channel Social Monkey (ch03 atau ch14, ±1–2 jam, sebaiknya hari selain 7 Nov) ke Drive `deteksi/social_monkey/` untuk demo CCTV 2; putuskan dapur pindah ke CCTV 3 atau jadi 4 CCTV.
4. Presentasi Jumat 4 Des dengan data `rcis_demo` (Laporan "Kemarin"); setelah itu `rcis_demo` boleh dikosongkan.
5. Selesaikan konflik + merge PR #11 (Ryan); data dapur → `dapur-cctv` → training `MODEL="dapur"` → uji D3/D4.
6. Gender/usia per sesi meja (#10) dan putuskan R6/R28 tetap "siap" atau dikunci lagi.
