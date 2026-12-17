# Pembagian tugas (4 orang)

Pembagian kerja RCIS. Diperbarui 16 Desember 2026 (Ryan ikut parkiran bersama Atha, dapur belum pasti dipakai, Fajar hanya data). Pembagian akhir dirapikan lagi menjelang akhir magang. Masing-masing boleh memakai AI agent; agent hanya mengerjakan bagian pemiliknya.

1. **A**: **Risky** (ITB STIKOM Bali)
   1. Bagian: **Ruang makan** CCTV 1 dan 2 (prioritas utama) + fondasi bersama (mesin, database, pengaturan CCTV, dashboard umum) + **model dan data** (orang, piring/makanan, meja, pelayan), termasuk model yang juga dipakai dapur
2. **B**: **Ryan** (Putu Ryan Raditya, ITB STIKOM Bali)
   1. Bagian: **Fitur dapur** (logika dan tampilan dashboard; model orang dari A) dan **parkiran bersama Atha** (fitur daya tarik restoran, lihat bagian 7)
   2. Dapur statusnya belum pasti dipakai: data dapur kurang bagus dan ruang makan didahulukan
3. **C**: **Fajar** (Universitas Bina Nusantara)
   1. Bagian: **Data**: mengumpulkan rekaman dan foto sesuai permintaan anggota tim. Tidak menulis kode. Label dikerjakan AI agent dan diperiksa A
4. **D**: **Atha** (Universitas Udayana)
   1. Bagian: **Parkiran** (kendaraan, slot, parkir penuh) dan **daya tarik restoran** P10 bersama Ryan

**Laptop baru / belum bisa menjalankan project:** ikuti `MULAI_DI_LAPTOP_BARU.md` dulu (clone, database, `.env`, model, video uji, demo).

**Bacaan minimal untuk AI agent (hemat token):** `CLAUDE.md` (folder utama) → file ini, hanya bagian 1 dan bagian pemilikmu → `RANCANGAN.md` bagian 6 (kontrak bersama). File lain dibaca hanya kalau dibutuhkan tugasnya.

---

## 1. Aturan kerja dan alur git

1. Semua aturan `CLAUDE.md` berlaku: tidak ada training di Mac (training lewat notebook `training/` di Colab/Kaggle), privasi, isi `.env` rahasia, logika baru wajib test dulu (TDD), ubah skema di 3 tempat, commit tanpa `Co-Authored-By` dan tanpa `--no-verify`.
2. Repo: GitHub `agusrisky-27/bardi-cctv` (publik: jangan pernah commit video, frame, foto CCTV, atau data tamu).
   1. **A (Risky) bekerja di `main`.** `main` = versi yang sudah diperiksa.
   2. **B (Ryan) bekerja di branch `fitur/dapur`**, **D (Atha) di branch `fitur/parkiran`**. Buat dari `main` terbaru (`git switch main && git pull && git switch -c fitur/parkiran`), dan `git merge main` ke branch sebelum mulai tugas baru.
   3. Jangan push ke `main`, jangan `--force`, jangan push `.env`, video, frame, atau model (`*.pt`, `*.mlpackage`).
3. **Alur review (B atau D → A):**
   1. Selesai satu tugas → semua test lulus → commit kecil per tugas → push branch → buka Pull Request ke `main` (atau kabari Risky nama branch-nya).
   2. Di deskripsi PR tulis: tugas apa (kode di bagian 5 atau 7), file yang diubah, hasil test (angka lulus), dan cara mengujinya (video apa, hasilnya apa, dicocokkan dengan hitungan manual berapa).
   3. Agent A memeriksa: sesuai tugas, hanya file milik pengirim, ada test yang gagal dulu lalu lulus, test lama tetap lulus, tidak ada rahasia/data pribadi. **Sesuai → di-merge ke `main`. Tidak sesuai → A menulis daftar perbaikan di PR**, pengirim memperbaiki di branch yang sama.
4. Ubah hanya file milik sendiri (bagian 4, 5, 7). Perlu mengubah file orang lain (misalnya `pipeline.py`, `camera.py`, `storage.py`, skema database)? Tulis permintaannya di PR atau ke pemiliknya; jangan diubah sendiri.
5. File bersama yang dibagi per bagian: `dashboard/resources/views/dashboard.blade.php` dan `dashboard/config/rcis.php`. B hanya bagian dapur (kode `D*`), D hanya bagian parkiran (kode `P*`). Kalau keduanya mengubah file yang sama, merge `main` dulu sebelum PR agar tidak konflik.
6. Test otomatis tidak boleh memakai database `rcis` asli: pakai `tests/memdb.py` atau MariaDB sementara (`CLAUDE.md` bagian Perintah). Demo/video memakai `rcis_demo` otomatis lewat `bash scripts/uji.sh demo|video`.
7. Data dari C diserahkan lewat Google Drive tim atau Roboflow workspace **RCIS** (private), bukan lewat git.
8. Fitur hanya dibuka ("tampil") bila terbukti ≥ 80% benar dibandingkan hitungan manual; sisanya berlabel "uji coba".
9. Catat hasil harian di `DOKUMENTATION.md` (folder utama).

---

## 2. Sudah selesai (jangan dikerjakan ulang)

Bug di bagian ini dilaporkan ke pemilik bagiannya, tidak ditulis ulang.

1. Mesin: deteksi orang (model khusus CCTV, CoreML), BYTETracker, detektor restoran (meja, piring berisi makanan, pelayan), model pembeda pelayan/tamu per restoran, gender, usia.
2. Fondasi: tabel `cameras` (nama, aktif, lokasi, fitur, jadwal bersih), tab per CCTV, tambah CCTV dari dashboard, `camera_id` di semua tabel data, mesin `--camera N`, `run_engine.sh` semua CCTV aktif, database demo terpisah `rcis_demo`, demo 4 CCTV (`bash scripts/uji.sh demo`).
3. Ruang makan: daftar dan statusnya di `FITUR.md`. Alat ukur gold set (`scripts/rekam_deteksi.py`, `putar_ulang.py`).
4. Dapur: D1 jumlah pegawai (95% benar pada 40 cuplikan), D2 dapur kosong di jam buka, D11 jam dapur tersibuk, D12 orang di dapur di luar jam buka, D13 beban dapur per jam. D3, D4, D5 dihapus 6 Des.
5. Parkiran: P1 kendaraan lewat gerbang per jenis, P2 slot terisi (uji coba), P3 parkir penuh (uji coba), P7 kendaraan di luar jam buka, P8 jumlah kendaraan live, P9 jam parkir teramai, P10 corong depan restoran (uji coba, belum diuji dengan video jalan). Sepeda tidak dihitung.
6. Dashboard Laravel (Beranda, Laporan, Peringatan, Akun), bot Telegram, MySQL dengan antrian + backup + retensi.

---

## 3. Data yang sudah ada

1. **Ruang makan: hanya rekaman asli** Baba Bistro (`data/videos/bababistro/`, 11 Juli = training, 12 Juli = uji) dan Social Monkey (`data/videos/socialmonkey_ch14`). Jangan dicampur data uji dan data training.
2. Dapur: `data/videos/dapur_demo` (siaran CCTV publik, sementara sampai ada rekaman dapur restoran).
3. Parkiran: `data/videos/parkir_demo` (siaran CCTV publik, sementara). Video jalan depan restoran dari samping untuk P10: belum ada.
4. Roboflow tim: workspace **RCIS** (private; wajah tamu terlihat, jangan dibagikan ke luar tim).
5. Ditunggu: rekaman restoran baru dari Fajar (13 Des), dengan 1 jam saat ramai dipisah ke folder `uji` yang tidak pernah dipakai training.

---

## 4. A (Risky): ruang makan + fondasi + model (orang, makanan, meja, pelayan)

File milik A:

1. `src/rcis/analytics.py`, `camera.py`, `cli.py`, `pipeline.py`, `storage.py`, `gender.py`, `restaurant.py`, `cleaning.py`, `security.py`, `replay.py`, `video/`, `web/`
2. `configs/detection.yaml` (bagian umum dan ruang makan), `configs/zones*.yaml`, `configs/demo_ruang_makan*.yaml`
3. `tests/unit/` selain `test_kitchen.py`, `test_parking.py`, `test_passerby.py`; `tests/memdb.py`
4. migrasi baru, `dashboard/database/rcis.sql`, Beranda bagian ruang makan, Laporan, kode `R*` dan `U*` di `dashboard/config/rcis.php`
5. `training/` selain bagian dapur dan parkir
6. `scripts/` (kecuali yang khusus dapur/parkiran)

Dikerjakan sekarang:

1. Uji model sekarang pada folder `uji` rekaman restoran baru ("sebelum training"), lalu training dan uji "sesudah training".
2. Siap pasang: auto-start, skrip pasang satu perintah, uji 24 jam.
3. Memeriksa PR dari B dan D.

---

## 5. B (Ryan): dapur + parkiran bersama Atha

Dapur belum pasti dipakai (data dapur kurang bagus, ruang makan didahulukan). Model orang yang dipakai dapur milik A; Ryan mengerjakan logika dan tampilan fiturnya. Tugas parkiran Ryan ada di bagian 7.

File milik B:

1. `src/rcis/kitchen.py`, `tests/unit/test_kitchen.py`
2. bagian dapur di Beranda (`dashboard.blade.php`) dan kode `D*` di `dashboard/config/rcis.php`
3. `training/*/train_kitchen_and_table_state*.ipynb` bagian dapur

Dikerjakan sekarang:

1. **B1.** Uji D2, D11, D12, D13 dengan hitungan manual (minimal 1 jam rekaman) dan tulis angkanya di PR.
2. **B2.** Saat rekaman dapur restoran asli datang dari C: uji ulang D1 (jumlah pegawai) di rekaman itu.

---

## 6. C (Fajar): data

Fajar fokus mengumpulkan data. Anggota tim yang butuh data memberi tahu Fajar apa yang dibutuhkan.

1. **C1. Rekaman restoran baru** (prioritas): ruang makan saat ramai; 1 jam dipisah ke folder `uji`, sisanya untuk training. Catat nama restoran, nomor CCTV, dan jam.
2. **C2. Rekaman dapur** restoran asli (untuk B) dan **video jalan depan restoran dari samping** (untuk B dan D, fitur P10).
3. **C3.** Label tidak lagi dikerjakan Fajar: label dikerjakan AI agent (`data/label_agy/FRAME.md`) dan diperiksa A.
4. **C4.** Video internet hanya boleh untuk dapur dan parkiran. Ruang makan wajib rekaman restoran asli.

Cara menyerahkan: video lewat Google Drive tim (catat sumber dan izin), label lewat Roboflow tim; kabari A nama folder atau project dan versinya.

---

## 7. D (Atha) + B (Ryan): parkiran dan daya tarik restoran

Parkiran tidak hanya menghitung kendaraan, tapi juga mengukur daya tarik restoran bagi orang yang lewat, supaya pemilik restoran mendapat insight (misalnya apakah event atau spanduk membuat lebih banyak orang menoleh dan mampir). Atha dan Ryan mengerjakannya bersama; sebelum mulai, sepakati siapa memegang file mana (satu file satu orang per PR) supaya tidak bentrok di git.

Isi fitur daya tarik restoran (P10) yang diusulkan, dari data lewat, menoleh, melambat, dan masuk:

1. Jumlah yang lewat per jam dan per hari (seberapa ramai jalan depan).
2. Persen yang menoleh ke restoran (pengendara motor dan pejalan kaki; pengemudi mobil tidak terlihat).
3. Persen yang melambat di depan restoran (tanda tertarik).
4. Persen yang mampir: dari yang lewat, berapa yang masuk parkiran.
5. Corong per hari, misalnya 1.000 lewat, 120 menoleh, 40 melambat, 15 mampir.
6. Perbandingan hari event atau promo dengan hari biasa: pemilik menandai tanggal event di dashboard, sistem menunjukkan naik atau turun berapa persen.
7. Uji spanduk atau papan nama: persen menoleh sebelum dan sesudah dipasang.
8. Jam terbaik: jam paling ramai lewat dibandingkan jam paling banyak mampir, sebagai saran jam promo.

Batasan: plat nomor dan wajah tidak dibaca; malam hari dan helm membuat menoleh sulit terbaca; kamera harus melihat jalan dari samping; belum diuji dengan video jalan asli (minta ke Fajar).

File milik D (dan B untuk bagian P10 yang disepakati):

1. `src/rcis/parking.py`, `src/rcis/passerby.py`, `tests/unit/test_parking.py`, `tests/unit/test_passerby.py`
2. `configs/demo_parkiran*.yaml`, bagian parkiran di `configs/detection.yaml`
3. bagian parkiran di Beranda (`dashboard.blade.php`) dan kode `P*` di `dashboard/config/rcis.php`
4. `training/*/train_kitchen_and_table_state*.ipynb` bagian `MODEL = "parkir"`

Titik awal: CCTV parkiran jalan lewat `--camera N` (lokasi parkiran dipilih di dashboard) dan menulis `live_status` baris N. Demo: `bash scripts/uji.sh demo` (CCTV 4 = parkiran). Garis gerbang, slot, dan garis jalan (`jalan*`) digambar dengan `python scripts/draw_zones.py --source rtsp --camera N`. Kendaraan memakai YOLO COCO bawaan (mobil, motor, bus, truk; sepeda dibuang).

Dikerjakan sekarang:

1. **D1.** Pelajari alur parkiran: `parking.py`, `passerby.py`, test-nya, dan bagian Parkiran di `FITUR.md`. Jalankan demo CCTV 4.
2. **D2.** Uji P1 (kendaraan masuk/keluar) dengan hitungan manual di `parkir_demo` dan tulis angkanya di PR.
3. **D3.** Buktikan P2 slot dan P3 parkir penuh (sekarang uji coba): bandingkan dengan hitungan manual, perbaiki sampai ≥ 80% atau tulis alasannya.
4. **D4.** Saat video jalan dari C datang: uji P10 corong depan restoran (lewat, menoleh, melambat, masuk).
5. Plat nomor tidak dibaca (privasi).

---

## 8. Urutan kerja

1. Sekarang: A, B, C, D berjalan bersamaan sesuai bagian masing-masing.
2. B atau D selesai satu tugas → PR → A memeriksa → merge atau daftar perbaikan (bagian 1 nomor 3).
3. Data C datang → A memisahkan folder `uji` dan training → satu kali training → uji sebelum dan sesudah.

---

## 9. Tugas dianggap selesai jika

1. Test baru ditulis dulu dan sempat gagal, lalu lulus.
2. Semua test lama tetap lulus:
   1. `PYTHONPATH=src .venv/bin/python -m pytest -p no:cacheprovider -o addopts="" -q`
   2. `cd dashboard && php artisan test`
3. Diuji dengan video yang ada, dan hasilnya dicocokkan dengan isi video (tulis angkanya di PR).
4. Status fitur di `FITUR.md` diperbarui, dan hasilnya dicatat di `DOKUMENTATION.md`.
