# PEKERJAAN.md: daftar kerja lengkap untuk agen AI (Fable, Claude, agy)

Ditulis 6 Des 2026 (setelah presentasi mentor 4 Des). File ini untuk **agen**, boleh bertabel. Isinya: semua masalah yang masih terbuka (dataset, model, tracking, fitur), solusi yang sudah dipikirkan, urutan kerja, dan syarat "selesai". Agen cukup membaca file ini + file di bagian 1, lalu mengerjakan tugas sesuai urutan.

Kalau isi file ini bertentangan dengan `CLAUDE.md`, **`CLAUDE.md` yang menang**. Kalau ada keputusan baru dari user, catat di sini (bagian 7) dan di `CLAUDE.md`.

---

## 1. Baca dulu (urut, jangan dilewati)

1. `CLAUDE.md`: aturan wajib, struktur kode, logika semua angka, perintah test, cara MariaDB sementara.
2. `rancangan_ide/STATUS_PROJECT.md`: posisi project, model, dataset.
3. `rancangan_ide/FITUR.md`: daftar fitur (kode R/D/P/U) dan statusnya.
4. `rancangan_ide/UNGGAH_ROBOFLOW.md`: isi Roboflow sekarang + cara unggah tanpa dobel.
5. `rancangan_ide/DATA.md`: data/video yang dicari tim.
6. Issue GitHub terbuka: `gh issue list --state open` (sumber kebenaran status bug).
7. `git log --oneline -15` dan `git status` sebelum mulai.

Jangan membaca seluruh repo. Baca file yang disebut di tugas saja (pakai offset/limit).

---

## 2. Aturan kerja (wajib, ringkasan + tambahan khusus file ini)

### 2.1 Dari `CLAUDE.md` (diulang karena paling sering dilanggar)

| No | Aturan |
|---|---|
| A1 | **Dilarang training model apa pun di Mac**, walau 1 epoch. Training hanya lewat notebook `colab/` (Colab/Kaggle) yang **dijalankan user**. Agen menyiapkan notebook + dataset, user menekan Run. Ekspor/konversi model (CoreML, OpenVINO) boleh di Mac. |
| A2 | Privasi: tanpa face recognition, tanpa identifikasi individu, crop orang **tidak disimpan ke disk Mac**, foto alert diburamkan. Video/frame berisi wajah tamu hanya di lokal (gitignored) + Roboflow **privat** + Drive privat. Jangan pernah ke git (repo PUBLIC). |
| A3 | Rahasia: jangan tampilkan isi `.env` / `dashboard/.env`. Cek nilai dengan `(terisi)` / `(KOSONG)`. URL RTSP: cetak host:port saja. |
| A4 | Test tidak boleh menulis ke MySQL `rcis` asli, `data/backups/`, `data/alerts/`, `data/exports/`. Unit test: `tests/memdb.py`. Uji nyata: MariaDB sementara port 3307 atau database `rcis_demo`. |
| A5 | Jangan jalankan `uji.sh` / `bersihkan.sh` / `demo.py` kalau user mungkin sedang demo. Tanya dulu. |
| A6 | Logika baru yang tidak sepele = **test dulu (TDD)**. Ubah skema DB = 3 tempat sekaligus (migrasi Laravel, `dashboard/database/rcis.sql`, `tests/memdb.py`). |
| A7 | Git: commit kecil per perubahan, **tanpa** trailer `Co-Authored-By`, **tanpa** `--no-verify`, **tanpa** `--force`. **Push hanya jika user minta.** |
| A8 | Sebelum menghapus / mematikan / memasang sesuatu: jelaskan fungsi + dampak, tunggu konfirmasi. |
| A9 | Proteksi panas MacBook Air M4 (tanpa kipas): cek `pmset -g therm` sebelum dan selama kerja berat. Menghangat = turunkan beban 2× (naikkan `--stride`, kurangi paralel). Masih panas = 3×. Peringatan termal = hentikan, istirahat 5 menit. |
| A10 | Balas user dalam Bahasa Indonesia sederhana. MD untuk manusia: gaya `rancangan_ide/PANDUAN_DASHBOARD.md` (judul bernomor, daftar bernomor, tanpa tabel). |
| A11 | Pisahkan **terverifikasi** (sebut perintah/output/file:baris) dari **dugaan**. Angka di laporan dihitung ulang dari artefak terakhir. |

### 2.2 Aturan tambahan untuk pekerjaan model dan akurasi

| No | Aturan | Alasan |
|---|---|---|
| B1 | **Hari uji tidak boleh masuk training.** Baba Bistro **12 Juli** (A5 `Floor_utama_A5_12`) = data uji akhir. **15 Juli** = validasi saat training. Frame dari hari lain boleh untuk training. | Kalau hari uji ikut training, angka akurasi palsu (terlalu bagus). |
| B2 | Rekaman Social Monkey 7 Nov sudah ikut training v7, jadi **bukan** bukti akurasi. Hasil di sana hanya untuk tampilan demo. | Sama dengan B1. |
| B3 | **Satu kali training per versi dataset, keputusan tegas.** Kumpulkan semua perbaikan dataset (pelayan, piring, minuman, dst.) ke **satu** versi baru, latih sekali, bandingkan dengan model terpasang di data uji yang sama. Jangan putaran v8 → v9 → v10 kecil-kecil. | Keputusan user; tiap training butuh waktu user di Kaggle. |
| B4 | Model baru **dipasang hanya kalau lebih baik** dari model terpasang di data uji yang sama (angka ditulis di `DOKUMENTATION.md`). Model lama dicadangkan ke `models/backup/<nama>_<tanggal>.*` sebelum ditimpa. | Mencegah turun kualitas diam-diam. |
| B5 | Fitur dibuka (`ready` tanpa `false`, tanpa `trial`) hanya kalau **≥ 80% benar** di data uji (keputusan user 27 Nov), dengan interval Wilson 95% dilaporkan. Di bawah itu: tetap "Sedang dikembangkan" atau "uji coba". | Dashboard hanya menampilkan angka yang bisa dipercaya. |
| B6 | Label dari tebakan model (pre-label YOLO / YOLO-World / LocateAnything) **wajib diaudit**: buka ≥ 20 frame acak, hitung objek yang terlewat/salah. Kalau terlewat > 10%, dataset belum layak. | v6 pernah gagal karena label tebakan tidak lengkap. |
| B7 | Objek yang terlihat tapi **tidak dilabel** = diajarkan sebagai "bukan objek". Jadi satu frame harus dilabel **lengkap** untuk semua kelas, atau tidak dipakai sama sekali. | Aturan dasar YOLO (background). |
| B8 | Ubah aturan logika (ambang, kunci, waktu) → uji dengan **replay deteksi terekam** (bagian 3.3), bukan menjalankan video berulang. | Hemat panas, hasil bisa dibandingkan. |
| B9 | Data evaluasi disimpan di `data/eval/` (berisi wajah/posisi tamu). **Tambahkan `data/eval/` ke `.gitignore` sebelum membuat folder itu** (sekarang belum diabaikan git, dicek 6 Des: `git check-ignore data/eval` gagal). | Repo public. |

---

## 3. Alat ukur bersama (dikerjakan PERTAMA sebelum memperbaiki model)

Tanpa alat ukur, perbaikan pelayan/makanan/tracking tidak bisa dibuktikan. Semua tugas Fase 2–5 di bagian 5 memakai alat ini.

### 3.1 Set label emas hari uji (gold set)

Tujuan: jawaban benar yang dibuat manusia untuk klip 12 Juli A5, dipakai semua uji.

1. Pilih **20 klip** dari `data/videos/bababistro/Floor_utama_A5_12` yang berisi: pelayan berjalan, tamu duduk, piring datang, tamu bergaun/berbaju gelap (kasus sulit issue #3). Catat nama klip di `data/eval/gold_12jul.yaml`.
2. Untuk tiap klip, simpan (format YAML, satu file):
   1. **Orang per track** (setelah replay 3.3 dibuat, ID tracker tetap): `track_id` → `staf` / `tamu` / `tidak_jelas`. Agen membuat lembar gambar kecil (montase) per track **di memori/scratchpad sementara**, user yang menentukan label, lalu montase dihapus (aturan A2: crop tidak disimpan permanen).
   2. **Sesi meja**: meja, jam duduk, jumlah orang maksimal, jam piring pertama datang (detik dalam klip).
   3. **Jumlah orang unik** yang terlihat di klip (untuk mengukur kunjungan pecah).
3. User memeriksa dan menyetujui gold set sebelum dipakai. Gold set **tidak pernah** diubah untuk menyesuaikan hasil model.

### 3.2 Angka yang diukur (definisi tetap)

| Kode | Angka | Rumus | Target buka fitur |
|---|---|---|---|
| M1 | Ketepatan staf | dari detik yang dicap staf, berapa % memang staf | ≥ 90% (salah cap tamu = R19 dan hitungan pelanggan rusak) |
| M2 | Tangkapan staf | dari detik staf terlihat, berapa % dicap staf | ≥ 80% |
| M3 | Tamu dicap staf | % detik tamu yang dicap staf, khusus tamu bergaun/gelap | ≤ 10% (sekarang ±74%, uji 27 Nov) |
| M4 | Piring tertangkap | piring di meja (gold) yang terdeteksi ≥ 3 dtk | ≥ 80% |
| M5 | Selisih waktu makanan | \|waktu RCIS − waktu gold\| per sesi | median ≤ 60 dtk |
| M6 | Kunjungan pecah | jumlah kunjungan RCIS ÷ orang unik gold | ≤ 1,3 |
| M7 | Ukuran rombongan | sesi dengan `party_size` = gold | ≥ 80% |
| M8 | Meja dikenali | meja asli yang jadi zona meja | ≥ 90% |

Laporkan semua angka dengan jumlah sampel (n) dan Wilson 95% (`rancangan_ide/LANDASAN_TEORI.md` punya rumusnya; skill `.agents/skills/rcis-uji-akurasi`).

### 3.3 Replay deteksi terekam

Sudah pernah dipakai 27 Nov untuk uji kunci pelayan (skrip sementara, tidak ada di repo; cara kerjanya: rekam keluaran model + tracker sekali, lalu putar ulang aturan di atas rekaman itu). Jadikan skrip tetap:

1. Buat `scripts/rekam_deteksi.py KLIP_FOLDER --out data/eval/rekaman_12jul.pkl`:
   1. Jalankan pipeline sekali dengan ambang rendah (orang 0,05, restoran 0,15).
   2. Simpan per frame: waktu, **kotak orang mentah sebelum tracker** (xyxy + skor), hasil tracker (xyxy + id), keluaran detektor restoran (food, waiters, tables), dan **vektor suara klasifikasi** (gender/usia, nanti staf) per id. Tanpa piksel gambar.
2. Buat `scripts/putar_ulang.py REKAMAN --set waiter_conf=0.5 --set WAITER_LOCK_SECONDS=5 ...` yang membuat `RestaurantAnalytics` baru dengan `memory_storage()`, memutar frame, lalu mencetak M1–M7 terhadap gold set.
3. Karena kotak orang mentah ikut tersimpan, **parameter tracker juga bisa diputar ulang** (BYTETracker dibuat ulang dari kotak mentah). Model/ukuran input berubah = rekaman dibuat ulang.
4. Test: satu test kecil di `tests/unit/` yang memutar rekaman sintetis 3 frame dan memastikan hasil sama dengan memanggil `update()` langsung.

Syarat selesai bagian 3: gold set disetujui user, dua skrip jalan, angka M1–M8 **model sekarang (v7)** tercatat di `DOKUMENTATION.md` sebagai garis awal.

---

## 4. Peta masalah (ringkas)

| Masalah | Bukti | Issue | Tugas |
|---|---|---|---|
| Tamu bergaun/gelap dikira pelayan | ±74% waktunya (27 Nov, 20 klip) | #3 | T2.1–T2.4 |
| Pelayan polo putih kerah biru sering terlewat | uji 26 Nov | #3 | T2.1 |
| Piring kecil/jauh tidak terdeteksi; piring dibawa pelayan hampir tak terdeteksi | piring v7 mAP50 0,784; 220 dari 898 piring skor 0,15–0,35 | #1 | T3.1–T3.3 |
| Gelas/minuman tidak dikenali | model hanya `table`, `plate_food`, `waiter` | – | T3.1 (butuh keputusan user) |
| Orang gelap/di tepi tidak terdeteksi (±30% frame) → kunjungan pecah, ID berganti | `uji_12` 19–21 Nov | – | T4.1–T4.2 |
| Kotak orang tergabung dengan pelayan di depannya | uji 27 Nov | #3 | T4.1 |
| Meja restoran lain tidak dikenali (meja outdoor skor < 0,03) | EZVIZ kantor 30 Nov | #4 | T5.1 |
| Gender/usia: hanya 36% tertebak, anak 0/7 | uji buta 28 Nov | #2 | T5.2 |
| Gender/usia dihitung per kunjungan (bisa dobel) | `StatsService` pakai `visits` | #10 | T5.3 |
| Test kecepatan kadang gagal saat Mac sibuk | – | #9 | T0.2 |
| `ambil_data.py` mengunduh video lama | `scripts/ambil_data.py:18-21` masih `uji_18` | #5 | T0.1 |
| Lisensi AGPL-3.0 belum dicantumkan | – | #6 | T0.3 |
| Fitur belum siap: R14, R15, D5; uji coba: D3, D4, P2, P3; R1 tanpa garis pintu | `dashboard/config/rcis.php` | #7 #8 | bagian 6 |

---

## 5. Urutan kerja

### Status per 6 Des 2026 (dikerjakan Claude, belum di-push)

| Tugas | Status | Bukti / yang tersisa |
|---|---|---|
| T0.1 ambil_data | SELESAI | `57cbf59`, `tests/unit/test_ambil_data.py` |
| T0.2 test kecepatan | SELESAI | `894eab2` (waktu CPU); issue #9 belum ditutup |
| T0.3 LICENSE | MENUNGGU USER | keputusan AGPL-3.0 (bagian 7) |
| T0.4 commit tertinggal | SELESAI | `b82cf96` |
| Bagian 3 alat ukur | ALAT SELESAI | `0c52abd`: `src/rcis/replay.py`, `scripts/rekam_deteksi.py`, `scripts/lembar_label.py`, `scripts/putar_ulang.py`, `tests/unit/test_replay.py`. Tersisa: rekam klip 12 Jul penuh (cek suhu), user mengisi gold set, garis awal v7 |
| T2.1 data detektor | MENUNGGU LABEL | labeling Roboflow untuk v8 |
| T2.2 klasifikasi staf | KODE + NOTEBOOK SELESAI | `4f92f8d`, `441e3dd`: `colab/train_staff_classifier(.ipynb\|_kaggle.ipynb)`. Sejak 6 Des malam: potongan per restoran (`bb_`/`sm_`), tamu ≤ 2× staf per restoran, validasi kedua Social Monkey (kaos hitam) = frame DVR 04:45–05:30 7 Nov dikeluarkan dari training (termasuk klip demo CCTV 2), angka dilaporkan per restoran. Tersisa: user training, ekspor CoreML 128 ke `models/staff_classifier.mlpackage` (tanpa file = aturan lama) |
| T2.3 perilaku | TETAP | aturan lama dipakai di `staff_decision`; pintu `dapur` belum (belum ada garisnya) |
| T2.4 aturan keputusan | KODE SELESAI | `staff_decision` + `tests/unit/test_staff_decision.py`. Tersisa: pilih ambang dengan replay setelah gold set + model staf ada |
| T3.1 minuman | TIDAK DIKERJAKAN | keputusan user |
| T3.2 data piring | MENUNGGU LABEL | v8 |
| T3.3 piring di potongan meja | KODE SELESAI, MATI | `345158d`, `models.table_crop_max` 0. Tersisa: ukur panas + M4, lalu nyalakan (2) |
| T3.4 v8 | MENUNGGU T2.1 + T3.2 | notebook restoran sudah ada (Colab + Kaggle), ganti `PIN` |
| T4.1 detektor orang | NOTEBOOK SELESAI | `c984b6e`: `colab/train_person_detector(.ipynb\|_kaggle.ipynb)`. Tersisa: user training, ekspor CoreML, ukur M6 |
| T4.2 setel tracker | MENUNGGU REKAMAN | `putar_ulang.py --set tracking.FIELD=...`; ReID butuh keputusan user |
| T5.1 restoran baru | SELESAI | `rancangan_ide/RESTORAN_BARU.md` |
| T5.2 gender/usia | MENUNGGU LABEL | 14 Des: user minta diselesaikan; label 28 Nov hilang → `rekam_deteksi.py --demografi` + `scripts/uji_gender.py` (sapu ambang vs label checklist `lembar_label.py`), rencana di `TARGET_DESEMBER.md` 5.3 |
| T5.3 per sesi meja | SELESAI | `a35a571`, kolom `table_sessions.composition`; DB asli perlu backup + `php artisan migrate`; issue #10 belum ditutup |
| (tambahan) bot per CCTV | SELESAI | `698f100`: `/status N`, `/rekap N` |

Kerjakan berurutan. Satu sesi agen = satu tugas bernomor (atau beberapa tugas kecil di fase 0). Selesai = syarat "Selesai jika" terpenuhi + commit + catatan di `DOKUMENTATION.md`.

### Fase 0: beres-beres cepat (tanpa model)

#### T0.1 Perbarui `scripts/ambil_data.py` (issue #5)
1. `VIDEOS` di `scripts/ambil_data.py` masih memetakan `cctv2_dapur.mp4` → `uji_18_dapur_guangzhou.mp4`. Demo sekarang memakai `data/videos/dapur_demo/`, `data/videos/parkir_demo/` (dibuat `scripts/buat_klip_demo.py` dari `uji_13`, `uji_19_dapur_vietnam.mp4`, `uji_16`), dan opsional `data/videos/socialmonkey_ch14/` (lihat `VIDEOS` di `scripts/demo.py:26`).
2. Pilihan paling kecil: `ambil_data.py` mengunduh **video sumber** (`uji_13`, `uji_19`, `uji_16`), lalu memanggil `buat_klip_demo.py` supaya klip demo dibuat di laptop rekan. Tanya user apakah file sumber itu sudah ada di Drive `deteksi` (agen tidak bisa melihat isi Drive tanpa konektor). Kalau belum, user mengunggahnya.
3. Update test `place()` yang ada.
4. Update `rancangan_ide/MULAI_DI_LAPTOP_BARU.md` langkah 7.
- **Selesai jika:** test lulus; di folder kosong sementara, `place()` menaruh semua file ke path yang dipakai `demo.py`.

#### T0.2 Test kecepatan tidak stabil (issue #9)
`test_refresh_of_a_busy_window_is_fast` gagal saat Mac sibuk. Ganti ukuran waktu dinding dengan hitungan kerja (jumlah panggilan / jumlah kotak yang diproses), atau longgarkan batas dan tandai alasannya di komentar. Jalankan 5× berturut-turut.
- **Selesai jika:** 5/5 lulus, issue #9 ditutup dengan bukti.

#### T0.3 File LICENSE (issue #6)
Tanya user dulu: project ini memakai Ultralytics + BYTETracker (AGPL-3.0), jadi kode yang dibagikan harus AGPL-3.0 juga. Kalau setuju: tambah `LICENSE` (teks AGPL-3.0 resmi) + bagian lisensi pendek di `README.md` (sebut dataset CC BY 4.0 Insper). Jangan pilih lisensi tanpa persetujuan.

#### T0.4 Commit file yang tertinggal
SELESAI 6 Des (`b82cf96`). Belum di-push.

### Fase 1: alat ukur
Kerjakan bagian 3 (gold set, rekam, putar ulang, garis awal v7).

### Fase 2: pelayan vs tamu (paling penting; R19, pelanggan duduk, R6 bergantung pada ini)

**Masalah inti.** Sekarang staf ditentukan dari kotak `waiter` detektor + aturan tempat (`analytics.py`, aturan a/b/c di `CLAUDE.md`). Dua kelemahan: (1) detektor memberi skor 0,9 ke tamu bergaun gelap, (2) kotak orang bisa menelan dua orang sehingga kotak `waiter` pelayan "menempel" ke tamu di belakangnya. Mengubah ambang saja sudah dicoba dan gagal (27 Nov: 74% dengan semua variasi kunci).

**Solusi yang dipilih: tiga lapis bukti, lalu satu aturan keputusan.**

#### T2.1 Lapis 1: perbaiki data detektor (masuk dataset v8, lihat T3.4)
1. **Contoh negatif**: ambil 150–300 frame (bukan 12 Juli) yang berisi tamu berbaju gelap/bergaun/berkemeja putih. Label lengkap (meja, piring, pelayan asli), tamu **tidak** dilabel. Pilih frame dengan bantuan rekaman: frame di mana model sekarang memberi `waiter` ≥ 0,5 ke orang yang di gold/oleh user dinyatakan tamu.
2. **Pelayan terlewat**: semua pelayan polo putih kerah biru dan barista polo biru dilabel. Kotak `waiter` = **seluruh badan yang terlihat**, sama dengan kotak orang (bukan badan atas saja). Ini membuat pencocokan kotak `waiter` ke track lebih tepat.
3. Aturan label pelayan (tulis juga di `UNGGAH_ROBOFLOW.md`): pelayan = memakai seragam restoran **atau** sedang membawa nampan/piring/menu sambil berdiri. Tamu yang berdiri tanpa seragam = tidak dilabel.

#### T2.2 Lapis 2: klasifikasi staf per track (model baru kecil)
1. Model: klasifikasi gambar YOLO11n-cls, 2 kelas `staf` / `tamu`, input 128 (sama pola dengan `age_classifier`).
2. Data: dibuat **di Colab** dari dataset Roboflow yang sudah dilabel lengkap (v7/v8): potongan kotak `waiter` = `staf`; potongan orang dari YOLO11s yang IoU < 0,3 dengan semua `waiter` = `tamu`. Potongan hanya ada di Colab (aturan A2). Buang potongan < 60 px tinggi. Seimbangkan kelas. Validasi = frame 15 Juli.
3. Notebook baru `colab/train_staff_classifier.ipynb` (pola dari `colab/train_age_classifier_kaggle.ipynb`). User yang menjalankan.
4. Mesin: pakai ulang `GenderVoter(cfg, device, prefix="staff")` di `src/rcis/gender.py` (kelas ini sudah generik per prefix; tambah `staff_path` dan `staff_input_size` di `ModelsConfig`, `src/rcis/config/settings.py`). Ekspor CoreML seperti gender. Voting per track, hanya potongan dengan tinggi ≥ `gender_min_height_ratio`.
5. Test: voter dengan model palsu → suara per track benar, track hilang → riwayat dibuang.

#### T2.3 Lapis 3: perilaku (sudah ada, dirapikan)
Bukti perilaku dari `analytics.py`: zona `staff`, berhenti di ≥ `staff_min_tables` meja, garis pintu bernama `dapur` dilewati (baru, kalau garisnya ada), duduk ≥ `GUEST_SAT_SECONDS` = tamu.

#### T2.4 Aturan keputusan (ganti aturan a/b/c dengan satu fungsi yang bisa dites)
Buat `staff_decision(evidence) -> 'staff' | 'guest' | 'unknown'` di `analytics.py` (fungsi murni, mudah dites). Urutan:

| Urutan | Kondisi | Hasil |
|---|---|---|
| 1 | Di zona `staff` (bar/dapur) ≥ 2 dtk, atau melewati pintu `dapur` | staf, permanen sampai kunjungan selesai |
| 2 | Duduk di meja ≥ `GUEST_SAT_SECONDS` (60) | tamu, permanen (pelayan tidak duduk 1 menit) |
| 3 | Berhenti di ≥ 3 meja | staf, permanen |
| 4 | Klasifikasi staf: ≥ 5 suara dan rata-rata `staf` ≥ 0,7 | staf |
| 5 | Klasifikasi staf: ≥ 5 suara dan rata-rata `staf` ≤ 0,3 | tamu |
| 6 | Kotak `waiter` (aturan b lama) **dan** klasifikasi tidak menolak (rata-rata > 0,4) | staf |
| 7 | Selain itu | belum tahu → diperlakukan tamu untuk hitungan, tidak dikunci |

Histeresis: status staf dari langkah 4/6 baru lepas kalau rata-rata turun < 0,4 (mencegah berkedip). Kotak orang yang menumpuk orang lain (IoU ≥ `CROWD_IOU`) tidak menyumbang suara (sudah ada untuk kunci c, perluas ke semua lapis).

Uji pakai replay (bagian 3.3) dengan beberapa ambang (0,6/0,7/0,8 dan 3/5/8 suara). Pilih yang M1 ≥ 90% dengan M2 tertinggi. Tulis tabel hasil di `DOKUMENTATION.md`.

**Cadangan per restoran baru** (nanti, kalau klasifikasi gagal di restoran lain): "kalibrasi seragam" di dashboard. Admin menandai 1–3 pelayan di gambar live, mesin menyimpan histogram warna badan (bukan gambar) ke `cameras`, dipakai sebagai suara tambahan. Jangan dikerjakan sebelum lapis 1–3 diukur.

- **Selesai jika (fase 2):** M1 ≥ 90%, M3 ≤ 10% di gold set 12 Juli; R19 diuji ulang; test lulus; issue #3 diberi komentar angka sebelum/sesudah.

### Fase 3: makanan dan minuman (R6 waktu tunggu makanan)

#### T3.1 Kelas minuman: TIDAK DIKERJAKAN (keputusan user 6 Des)
Cukup makanan (`plate_food`). Alasan: gelas kecil dan bening dari sudut CCTV, mahal dilabel, dan waktu tunggu makanan (R6) yang paling berguna untuk restoran. Gelas tetap tidak dilabel (dianggap latar). Buka lagi hanya kalau restoran meminta angka minuman; data minuman bisa diambil dari POS.

#### T3.2 Data piring (masuk dataset v8)
1. Ambil frame dari **semua hari rekaman kecuali 12 Juli** (sumber: SSD rekan / `data/frames/ssd*`), pilih frame yang ada piring di meja, prioritas meja jauh dari kamera.
2. Label piring kecil/samar yang dulu dilewati. Label piring yang **dibawa pelayan** juga sebagai `plate_food` (sekarang hampir tidak ada contohnya).
3. Audit B6.

#### T3.3 Deteksi piring di potongan meja (perubahan mesin, tanpa training)
Piring jauh terlalu kecil di gambar 960 px. Solusi: setelah deteksi biasa, untuk meja **yang sedang punya sesi terbuka dan belum dapat makanan**, potong area meja (zona meja diperbesar 50%), jalankan detektor restoran sekali lagi pada potongan itu, ubah koordinat balik ke gambar penuh, gabungkan dengan NMS.
1. Batas beban: maksimal 2 meja per putaran, bergiliran (round-robin), hanya tiap `restaurant_every_n`. Config baru `table_crop_max` (bawaan 2, 0 = mati).
2. Test: potongan + pengembalian koordinat benar (kotak di potongan → kotak di gambar penuh), giliran meja adil.
3. Ukur panas (A9) dan M4/M5 dengan replay. Pasang bawaan hidup hanya kalau M4 naik dan suhu tetap normal.

#### T3.4 Dataset v8 + satu kali training
1. v8 = v7 + contoh negatif tamu (T2.1) + pelayan terlewat (T2.1) + piring (T3.2). Tanpa kelas minuman (T3.1).
2. Unggah ke Roboflow privat sesuai `UNGGAH_ROBOFLOW.md` (tanpa dobel, tanpa 12 Juli). Tunjukkan jumlah per kelas ke user sebelum membuat versi.
3. Update `PIN` di `colab/train_restaurant_detector.ipynb`. Kalau ada kelas baru, cek semua tempat nama kelas dipakai (`src/rcis/restaurant.py`, `configs/detection.yaml`) dan buat mesin tetap jalan dengan model lama (kelas `drink` tidak ada = fitur minuman mati).
4. User training di Kaggle. Bandingkan v8 vs v7 di 164 frame 15 Juli **dan** gold 12 Juli (B4). Ekspor CoreML 960 FP16 (perintah di `CLAUDE.md`).
- **Selesai jika (fase 3):** M4 ≥ 80%, median M5 ≤ 60 dtk, atau angka sebelum/sesudah dilaporkan jujur kalau belum tercapai; issue #1 diberi komentar.

### Fase 4: orang dan tracking (kunjungan pecah, ukuran rombongan)

#### T4.1 Detektor orang khusus CCTV
YOLO bawaan COCO melewatkan orang gelap/di tepi (±30% frame) dan menggabungkan orang yang berdempetan.
1. Notebook: `colab/train_person_detector.ipynb` (Colab) / `colab/train_person_detector_kaggle.ipynb` (Kaggle) → `person_detector.pt` (label guru YOLO11x 1280 + TTA, audit). `MODEL = "orang"` lama di `train_kitchen_and_table_state*` tidak dipakai lagi.
2. Data: frame Baba Bistro (bukan 12 Juli) + Social Monkey. Label orang dibuat dengan pre-label YOLO11x 1280 px di Colab, lalu **audit B6** khusus orang gelap, terpotong tepi, dan orang berdempetan (dua kotak terpisah).
3. Pasang lewat `detection.model_path` (parkiran tetap YOLO bawaan lewat `camera.COCO_MODEL`).
- **Selesai jika:** M6 turun dari garis awal dan M1 tidak turun.

#### T4.2 Setel tracker dengan replay
1. Putar ulang kotak mentah (3.3) dengan variasi BYTETracker: `track_high_thresh`, `track_low_thresh`, `new_track_thresh`, `track_buffer`, `match_thresh`. Ukur M6 dan jumlah kunjungan < 30 dtk.
2. Opsi berikutnya kalau M6 masih > 1,3: BoT-SORT dengan ReID (penampilan) **hanya di memori, dalam satu kamera, dibuang saat kunjungan selesai**. Ini bukan identifikasi individu, tapi tanya user dulu karena menyentuh aturan privasi, dan ukur beban CPU/panas.
3. Jangan mengubah aturan relink lama (`RELINK_MAX_SECONDS`, `SAME_SPOT_IOU`) tanpa angka replay.

### Fase 5: lain-lain model

#### T5.1 Meja di restoran baru (issue #4)
Prosedur restoran baru (tulis di `rancangan_ide/MULAI_DI_LAPTOP_BARU.md` atau file baru `rancangan_ide/RESTORAN_BARU.md` gaya TELEGRAM):
1. Pasang CCTV, jalankan 10 menit, lihat denah. Meja ≥ 90% dikenali (M8) = selesai.
2. Kalau gagal: gambar meja manual sekali (`scripts/draw_zones.py --camera N`, jenis `table`) supaya bisa langsung dipakai.
3. Lalu ambil 50–100 frame restoran itu (`scripts/sample_frames.py`), label meja lengkap (boleh pre-label LocateAnything di Colab, lihat `rancangan_ide/LANDASAN_TEORI.md` bagian 3.2, tetap audit B6), masuk dataset versi berikut, training sekali (B3).
4. Setelah model kenal mejanya, hapus meja gambar dari `zones_cctvN.yaml` supaya meja otomatis aktif lagi.

#### T5.2 Akurasi gender/usia (issue #2, BUTUH KEPUTUSAN USER)
Sekarang 36% orang tertebak, anak 0/7. Pilihan: (a) beri tanda "perkiraan" di Laporan, (b) kunci lagi (`'ready' => false`), (c) training ulang dengan potongan tamu CCTV (butuh izin, data hanya Colab/Roboflow privat). Tanya user. Jangan mengubah tanpa keputusan.

#### T5.3 Gender/usia per sesi meja (issue #10)
1. Mesin: saat `party_size` sesi bertambah, simpan susunan tamu yang duduk saat itu (jumlah pria/wanita/anak/dewasa/lansia dari suara track, staf tidak dihitung) ke kolom baru di `table_sessions` (mis. `composition_json`). Skema 3 tempat (A6). Test dulu di `tests/unit/`.
2. `StatsService` + Laporan + PDF + Excel memakai angka per sesi meja. Test Laravel diperbarui.
- **Selesai jika:** jumlah gender/usia di Laporan ≤ "Pelanggan duduk", test lulus, issue #10 ditutup.

---

## 6. Fitur: status, ketergantungan, apa yang dikerjakan

| Kode | Fitur | Status sekarang | Bergantung pada | Tugas |
|---|---|---|---|---|
| R1 | Pengunjung lewat pintu | perkiraan dari `visits` | garis pintu digambar di CCTV asli | User/agen gambar garis pintu dengan `draw_zones.py` saat kamera tersambung (issue #8). Uji hitungan pintu vs hitung manual 30 menit. |
| R6 | Waktu tunggu makanan | siap | fase 2 + 3 | Uji ulang M5 setelah fase 3. |
| R14 | Meja dibersihkan | sedang dikembangkan | fase 3 (piring sisa) | Uji di gold set setelah v8. Buka jika ≥ 80%. |
| R15 | Bersih meja sesuai jadwal | sedang dikembangkan | video petugas membersihkan meja | Butuh rekaman; minta ke user. |
| R18 | Ruang makan penuh | siap | – | – |
| R19 | Tanpa pelayan 5 menit | siap per CCTV | fase 2 | Uji ulang setelah fase 2. |
| R28 | Gender/usia | siap (akurasi rendah) | T5.2, T5.3 | Lihat T5.2/T5.3. |
| D3/D4 | Piring di meja saji / keluar per jam | uji coba | video meja saji dapur asli (issue #7) | Ikuti `AGY.md` tugas 2 (data dapur → `MODEL="dapur"`). |
| D5 | Piring menunggu diambil pelayan | sedang dikembangkan | D3 + fase 2 | Setelah D3. |
| P2/P3 | Slot parkir / parkir penuh | uji coba | video parkiran dengan slot jelas | Prioritas rendah: user menilai parkiran sudah bagus (6 Des). Label "uji coba" baru dilepas setelah uji 1 jam di parkiran asli + hitung manual (B5). |
| – | Foto untuk "makanan terlambat" | belum ada | – | Mesin menyimpan foto meja **diburamkan** (`blur_faces`) saat sesi melewati `RCIS_FOOD_LATE_MINUTES`, bot mengirim foto itu. Test dulu. Tanya user apakah mau. |
| – | Filter CCTV di bot Telegram | belum | – | `/rekap` dan `/status` per CCTV (`StatsService` sudah punya parameter `$camera`). |
| – | POS tahap A | menunggu CSV dari restoran | – | `~/Documents/RANCANGAN_RCIS/RANCANGAN_DAPUR_POS.md` bagian 3 (arsip). Bandingkan `party_size` vs jumlah tamu POS = bukti akurasi terkuat untuk laporan magang. |
| – | Uji jalan 1 jam | belum | – | `AGY.md` tugas 5, pakai `rcis_demo`. |
| – | Mesin di mini PC Intel (ASUS NUC 14 Essential, N150) | ide | keputusan user | Ekspor OpenVINO (`export(format='openvino')`), tambah pemuatan model OpenVINO di samping `.mlpackage`/`.pt`, `input_size` 640, ukur FPS 1 CCTV. Belum diukur, jangan janji 4 CCTV. |

---

## 7. Keputusan yang harus ditanyakan ke user (jangan diputuskan agen)

1. ~~Kelas `drink`~~: diputuskan TIDAK (6 Des, T3.1).
2. Gender/usia: tanda "perkiraan", dikunci, atau training ulang (T5.2).
3. Lisensi AGPL-3.0 (T0.3).
4. ReID untuk tracking (T4.2).
5. Foto untuk peringatan makanan terlambat.
6. Mini PC NUC dipakai atau tidak.
7. Video sumber demo sudah di Drive `deteksi` atau belum (T0.1); cara berbagi folder Drive ke rekan (folder masih privat, `gdown` butuh "siapa saja yang punya link").

---

## 8. Cara melapor setelah tiap tugas

Tulis ke user (Bahasa Indonesia sederhana, maks. 10 baris):
1. Apa yang dikerjakan + file yang berubah.
2. Bukti: perintah test + jumlah lulus dari output (dihitung ulang), angka M1–M8 sebelum/sesudah bila relevan.
3. Yang belum/tidak dicek dan risikonya.
4. Keputusan yang dibutuhkan dari user (kalau ada).

Lalu: catat di `DOKUMENTATION.md`, perbarui tabel di file ini (status), perbarui `STATUS_PROJECT.md` bila status besar berubah, commit kecil (A7). Push hanya bila user minta.
