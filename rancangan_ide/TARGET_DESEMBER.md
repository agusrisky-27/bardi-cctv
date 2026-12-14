# Target Desember 2026: RCIS siap pasang

Ditulis 6 Des 2026. Tujuan akhir 31 Des: di restoran cukup colok CCTV dan mini PC, mesin menyala sendiri, dashboard dan Telegram jalan. Fitur yang dibuka hanya yang terbukti ≥ 80% benar; sisanya tetap berlabel "uji coba".

## 0. Besok: Senin 7 Desember (urutan kerja)

Menggantikan `RENCANA_7DES.md` (digabung ke sini 6 Des supaya file rencana tidak bertambah).

### 0.1 Malam ini (Risky)

1. Tunggu training `train_person_detector` selesai, unduh `person_detector.pt` ke folder Downloads, simpan output sel terakhir (angka "bawaan vs baru").
2. Kirim isi `staff_classifier_hasil.txt` dari notebook staf (atau screenshot sel 10).
3. Opsional, boleh mulai sekarang: tonton klip 12 Juli dan catat per meja: jam duduk, jumlah orang, jam piring datang. Tulis posisi mejanya saja (mis. "meja kiri dekat bar"); nomor meja sistem dicocokkan Claude nanti. Bagian ini tidak tergantung model.

### 0.2 Pagi: pasang model orang (Claude, ±30 menit)

1. `person_detector.pt` → `models/`, baca isinya (kelas, epoch, angka validasi), ekspor CoreML 960 FP16 (venv `/tmp/cml`, dibuat ulang kalau hilang).
2. Bandingkan dengan YOLO11s bawaan di beberapa frame 12 Juli (di memori, tanpa menyimpan gambar). Lebih baik → isi `detection.model_path`. Parkiran tetap YOLO bawaan.
3. Training gagal atau tidak lebih baik → tetap YOLO bawaan, gold set jalan terus.
4. Cek panas Mac sebelum dan sesudah.

### 0.3 Siang: gold set 12 Juli (paling penting)

Gold set = kunci jawaban dari manusia untuk mengukur sistem (M1–M7). Rekaman deteksi harus memakai model yang dipakai mulai besok, karena label pelayan/tamu ditulis per nomor ID orang.

1. **Rekam deteksi (Claude, ±20–30 menit, sekali saja):** `scripts/rekam_deteksi.py` pada 20 klip A5 12 Juli → `data/eval/rekaman_12jul.pkl`. Hanya angka, tanpa gambar.
2. **Lembar foto (Claude):** `scripts/lembar_label.py` → folder di luar project (berisi wajah tamu), dihapus setelah selesai. Template kunci jawaban ditulis di `data/eval/`.
3. **Kunci jawaban (Risky, ±1 jam):** isi `data/eval/gold_12jul.yaml`: `staf`, `tamu`, `tidak_jelas`, `tamu_sulit` (tamu berbaju gelap/bergaun) per ID, `orang_unik`, dan `sesi` per meja. Isi tanpa melihat tebakan sistem.
4. **Hitung nilai (Claude, beberapa detik):** `scripts/putar_ulang.py`: aturan lama vs aturan baru + model staf, ambang 0,6 / 0,7 / 0,8. Pilih ambang dengan M1 ≥ 90% dan tangkapan staf tertinggi. Catat di `DOKUMENTATION.md`.
5. **R1 CCTV 1 (Claude, dari rekaman yang sama):** cari tempat pertama muncul tamu yang akhirnya duduk → gambar garis masuk di sana. Kalau tidak jelas: perkiraan dari tepi gambar (kode baru + test).

### 0.4 Sore: database dan keputusan (±30 menit)

1. Database asli `rcis`: backup dulu, lalu `php artisan migrate` (Claude menjelaskan, Risky menyetujui). Isinya: kolom `composition` (usia/jenis kelamin per meja) + hapus tabel `kitchen_plates` dan kolom `greeted_at` dari fitur yang dihapus.
2. Di form CCTV dapur, centang D12 dan D13.
3. Keputusan Risky: mini PC apa, lisensi AGPL-3.0, gender/usia (tanda "perkiraan" / latih ulang), ReID tracker, komentar + tutup issue GitHub #3 #5 #9 #10, restoran untuk uji lapangan.
4. Risky unggah `staff_classifier.pt` + `person_detector.pt` ke Drive `deteksi`; cek `restaurant_detector.pt` di Drive = v7 (19.210.330 byte).

### 0.5 Selesai hari jika

1. Model orang terpasang (atau ditolak dengan bukti angka).
2. Angka M1–M7 aturan lama vs baru tercatat.
3. Semua perubahan di-commit. Push hanya kalau Risky meminta.

## 1. Kekurangan project saat ini

### 1.1 Akurasi belum terbukti

1. Belum ada angka akurasi dari gold set (jawaban manusia). Semua angka sekarang dari validasi training, bukan dari rekaman uji. Alatnya sudah ada (`scripts/rekam_deteksi.py`, `lembar_label.py`, `putar_ulang.py`), labelnya belum.
2. Tamu berbaju gelap/bergaun masih sering dikira pelayan (issue #3). Model staf baru terpasang 6 Des, tetapi belum diukur di rekaman 12 Juli.
3. Tamu di area gelap/jauh sering tidak terdeteksi YOLO bawaan. Model orang khusus CCTV sedang dilatih.
4. Piring dari kamera jauh masih lemah (issue #1); piring yang dibawa pelayan hampir tidak terdeteksi.
5. Jenis kelamin/usia baru tertebak di ±36% orang, anak tidak dikenali (issue #2).
6. Dapur D3/D4 dan parkiran P2/P3 hanya "uji coba": belum ada video meja saji dan parkiran asli restoran (issue #7).
7. Bersih meja R14/R15 belum punya data uji.

### 1.2 Belum siap dipasang di restoran

1. Mini PC belum dipilih. Kode sekarang memakai CoreML (khusus Mac). Mini PC Intel butuh OpenVINO, yang belum ada di kode dan belum diuji kecepatannya.
2. Auto-start belum dipasang (`scripts/autostart.sh` hanya untuk Mac/launchd). Untuk Windows/Linux belum ada.
3. Belum ada satu skrip pasang (database, `.env`, akun admin, cek kamera).
4. Garis pintu belum pernah digambar di kamera asli, jadi "pengunjung datang" (R1) masih perkiraan (issue #8).
5. Dashboard belum dicoba dari HP (firewall).
6. Belum pernah jalan terus-menerus berhari-hari di restoran sungguhan; uji terlama baru demo dan video.
7. Database asli `rcis` belum dimigrasi ke kolom `composition` (6 Des).
8. `demo.py` dan `ambil_data.py` belum diuji di Windows (issue #5).

### 1.3 Privasi dan hukum

1. Video live: blur kepala sudah ada (`security.live_blur`), tapi dimatikan selama uji dan demo (keputusan Risky 14 Des). Nyalakan saat dipasang di restoran. Foto peringatan tetap diburamkan.
2. SELESAI 12 Des: file LICENSE AGPL-3.0. Kalau dijual sebagai kode tertutup, perlu lisensi Enterprise atau ganti YOLO dan tracker.
3. Izin pemilik restoran untuk uji lapangan belum dicatat.

### 1.4 Data dan tim

1. Label dataset v7 belum sempurna (piring kecil/tertutup, staf di balik kasir Social Monkey).
2. Restoran baru yang mejanya tidak dikenali butuh label + training ulang (±1 minggu, cara di `RESTORAN_BARU.md`).
3. Tim 4 orang sejak 14 Des: Atha memegang parkiran, Ryan dapur saja (`PEMBAGIAN_TUGAS.md`). PR #11 Ryan sudah di-merge 2 Des.
4. Model terbaru (`staff_classifier.pt`, `person_detector.pt`) belum ada di Drive tim.

## 2. Target mingguan

### Minggu 1 (7–13 Des): angka akurasi dan keputusan

1. Model orang dipasang (atau ditolak dengan bukti angka). Rencana rinci di bagian 0.
2. Gold set 20 klip 12 Juli selesai dilabel. Angka M1–M7 aturan lama vs aturan baru + model staf tercatat di `DOKUMENTATION.md`.
3. Ambang model staf dipilih (M1 ketepatan staf ≥ 90%).
4. Database asli dibackup lalu dimigrasi.
5. Daftar fitur yang dibuka ditetapkan dari angka gold set. Yang < 80% tetap "uji coba".
6. **Keputusan Risky:** mini PC apa (Mac mini, N150, atau NUC yang ada), lisensi AGPL, gender/usia, restoran tempat uji lapangan.
7. Model baru diunggah ke Drive `deteksi`.
8. Dapur (disetujui Risky 6 Des, SELESAI 6 Des malam): fitur tetap D1, D2, D11 + dua baru:
   1. D12: orang di dapur di luar jam buka (peringatan Telegram, foto buram; mesin sudah mendeteksi, tinggal jadi fitur yang bisa dicentang + menu Peringatan).
   2. D13: beban dapur per jam di Laporan (pelanggan duduk per jam ÷ rata-rata pegawai dapur per jam).
9. R1 pengunjung hari ini (disetujui Risky 6 Des):
   1. CCTV 2 Social Monkey: garis pintu sudah ada (`configs/demo_ruang_makan_sm.yaml`); Risky menghitung manual orang masuk di klip 15 menit, dibandingkan dengan angka sistem.
   2. CCTV 1 Baba Bistro A5: tangga tidak terlihat di gambar (kamera "Floor2-Stair" kemungkinan dipasang di atas tangga). Dari rekaman deteksi gold set, dicari tempat pertama muncul tamu yang akhirnya duduk; di sana digambar garis masuk. Kalau tidak ada tempat yang jelas: perkiraan dari orang yang pertama muncul di tepi gambar (kode baru + test), berlabel "perkiraan".
   3. Kode garis pintu sudah ada dan dipakai untuk kamera yang pintunya terlihat (`doors` di file zona, `scripts/draw_zones.py`).
10. SELESAI 6 Des malam: D3, D4, D5 dihapus dari kode/dashboard. Semua ide yang belum dibuat tidak dikerjakan. Ruang makan dan parkiran tidak ada yang dihapus; P2/P3 tetap uji coba dan diperbaiki, sepeda tidak dihitung. Arsip: `~/Documents/RANCANGAN_RCIS/FITUR_DIHAPUS.md`.

Selesai jika: angka M1–M7 ada, mini PC sudah dipilih, restoran uji sudah setuju.

### Minggu 2 (14–20 Des): siap pasang

1. Kalau mini PC Intel: ekspor model ke OpenVINO, tambah jalurnya di kode (dengan test), ukur kecepatan 2–4 CCTV. Target ≥ 5 FPS per CCTV.
2. Satu skrip pasang: buat database, isi `.env` lewat tanya-jawab, buat akun admin, cek kamera.
3. Auto-start saat mini PC hidup + nyala ulang sendiri setelah listrik padam (launchd di Mac, systemd/Task Scheduler di mini PC lain).
4. Dashboard bisa dibuka dari HP di Wi-Fi restoran.
5. Video live diburamkan: kode siap (`security.live_blur: true`), dimatikan selama uji/demo (14 Des).
6. Uji 24 jam tanpa henti, 4 CCTV, di mesin target: catat suhu, RAM, FPS, data masuk.

Selesai jika: mini PC baru dinyalakan → dalam 5 menit dashboard dan Telegram jalan tanpa disentuh.

### Minggu 3 (21–27 Des): uji di restoran asli

1. Pasang di restoran uji (Baba Bistro atau Social Monkey) 3–5 hari.
2. Gambar garis pintu dan zona staf di kamera asli.
3. Cek meja dikenali (≥ 9 dari 10 meja di denah). Kalau tidak: meja gambar sementara (`RESTORAN_BARU.md` bagian 2).
4. Bandingkan jumlah tamu duduk dengan catatan kasir/pesanan minimal 2 hari.
5. Perbaiki bug yang muncul. Tidak ada fitur baru.
6. Catatan: 25 Des libur Natal, sisakan waktu cadangan.

Selesai jika: sistem jalan ≥ 3 hari berturut-turut tanpa dinyalakan ulang manual, dan selisih tamu duduk vs kasir tercatat.

### Minggu 4 (28–31 Des): kunci dan serah

1. Panduan pasang untuk teknisi (urutan colok, skrip pasang, gambar pintu).
2. Panduan singkat untuk pemilik restoran (Beranda, Laporan, perintah Telegram).
3. File LICENSE sesuai keputusan minggu 1.
4. `STATUS_PROJECT.md` dan `FITUR.md` diperbarui dengan angka akurasi akhir.
5. Semua perubahan di-commit; push bila Risky meminta.

Selesai jika: orang lain bisa memasang dari panduan tanpa bertanya.

## 3. Yang tidak dikejar Desember

Fokus Desember = ruang makan. Dapur dan parkiran TIDAK dihapus: fitur hitung orang/kendaraan tetap jalan apa adanya (dapur D1, D2, D11; parkiran P8, P1, P9, P7) dan cukup dicek sekali di kamera restoran uji bila ada.

1. Parkiran P2/P3, bersih meja R14/R15: tetap "uji coba" sampai ada video asli. Dapur D3/D4 dihapus 6 Des.
2. Jenis kelamin/usia tetap bertanda "perkiraan" kecuali training ulang lulus.
3. Dataset v8 dan training ulang: hanya kalau gold set menunjukkan model sekarang < 80%.
4. POS, HTTPS, akses dari luar restoran.

## 4. Risiko yang bisa menggagalkan target

1. Mini PC Intel terlalu lambat. Cadangan: Mac mini atau laptop untuk restoran pertama.
2. Meja restoran uji tidak dikenali. Cadangan: meja gambar sementara.
3. Izin restoran uji terlambat. Minggu 3 mundur, minggu 4 jadi uji.
4. Model orang/staf tidak lebih baik di gold set. Tetap pakai yang lama, fitur pelayan tetap "uji coba".
