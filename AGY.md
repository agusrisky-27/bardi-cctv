# AGY.md: tugas berikutnya untuk agen (agy / Antigravity, Claude)

Diperbarui 14 Des 2026 (tim 4 orang: `rancangan_ide/PEMBAGIAN_TUGAS.md`). Sejak Desember, user lebih banyak memakai **agy (Antigravity)** karena kuota Claude habis. Isi file ini berlaku untuk agen apa pun yang dijalankan dari folder `~/Documents/cctv`.

**Sejak 6 Des: daftar kerja lengkap (masalah, solusi, urutan, syarat selesai) ada di `rancangan_ide/PEKERJAAN.md`. Pakai itu untuk tugas baru; daftar di bawah tetap berlaku untuk data dapur dan uji 1 jam.**

## Baca dulu (urut)
1. `CLAUDE.md`: aturan wajib, struktur, logika, perintah. Aturan di sana berlaku penuh.
2. `rancangan_ide/STATUS_PROJECT.md`: posisi project terbaru.
3. `rancangan_ide/TARGET_DESEMBER.md`: rencana harian dan target mingguan sampai 31 Des.
4. `rancangan_ide/LANDASAN_TEORI.md`: teori + sumber terverifikasi + bukti angka (untuk laporan magang).
5. Skill project di `.agents/skills/` (agy membacanya otomatis): `rcis-lanjutan` untuk memulai, lalu skill sesuai tugas.

Balas dalam Bahasa Indonesia sederhana (skill `rcis-jawaban-jelas`).

## Proteksi Panas MacBook Air M4 (WAJIB setiap sesi)
Perangkat utama MacBook Air M4 **tanpa kipas (*fanless*)**:
1. Jangan menjalankan uji video, test berulang, atau proses berat jika user tidak meminta eksekusi.
2. Cek suhu sebelum & selama kerja berat: `pmset -g therm; uptime; ps -eo %cpu,rss,comm -r | head -n 6`.
3. Mulai menghangat / beban tinggi terus-menerus → turunkan beban **2×** (naikkan `--stride`, tambah `--sleep`, jangan paralel). Masih hangat → **3×** lebih pelan.
4. Muncul peringatan termal di `pmset -g therm` → **hentikan segera**, beri jeda pendinginan **3–5 menit**, cek `pmset -g therm` lagi sebelum lanjut.
5. Dilarang training model di Mac (hanya di Colab/Kaggle).

## Proteksi SSD (WAJIB setiap sesi, ditambahkan 15 Des)
SSD MacBook tidak bisa diganti. Ada laporan Antigravity menulis log terus-menerus sampai SSD aus. Diukur 15 Des: `agy` menulis 0,47 GB selama 1,5 jam labeling (wajar). Jaga tetap begitu:
1. **Tanpa proses yang jalan terus.** Jangan menjalankan dev server, watcher, atau perintah yang tidak berhenti sendiri (`npm run dev`, `vite`, `php artisan serve`, `--watch`, `tail -f`, `run_engine.sh`, `uji.sh`) kecuali user meminta. Selesai dipakai → matikan.
2. **Tanpa log yang terus membesar.** Jangan menulis output ke file di dalam loop lebih cepat dari 1 kali per menit. Output panjang → `| tail -20`, jangan disimpan. File log buatanmu maksimal 50 MB.
3. **File sementara ditimpa, bukan ditambah.** Gambar bantu hanya di folder tmp tugas (mis. `data/label_agy/tmp/`) dengan nama tetap. Jangan menyalin frame, video, atau model.
4. **Tanpa unduhan/instal** (`pip install`, `npm install`, model, dataset) kecuali user meminta.
5. **Satu sesi agen per tugas.** Jangan membuka dua sesi agy untuk tugas yang sama. Percakapan panjang (> 50 frame labeling atau terasa lambat) → minta user membuka percakapan baru; riwayat percakapan tersimpan di disk dan membesar.
6. **Cek di awal sesi dan tiap 25 langkah:** `df -h /System/Volumes/Data | tail -1; du -sh ~/.gemini/antigravity-cli ~/.gemini/logs`. Sisa SSD < 20 GB, folder `antigravity-cli` > 3 GB, atau `logs` > 200 MB → **berhenti dan laporkan ke user**.
7. **Jangan menghapus apa pun untuk mengosongkan ruang**, termasuk riwayat percakapan. Laporkan saja; user/Claude yang memutuskan.

## Tugas berikutnya (urut prioritas)

### 1. Demo Jumat 4 Des 2026
- Jalankan dengan `RCIS_DEMO_KEEP=1 bash scripts/uji.sh demo` (database `rcis_demo` tidak dikosongkan).
- Jangan menjalankan `uji.sh` / `bersihkan.sh` / `demo.py` saat user sedang demo.
- Bahan penjelasan: `LANDASAN_TEORI.md` bagian 7.

### 2. Data dapur untuk CCTV 2 (dikerjakan agy)
Tujuan: fitur D3 (piring menunggu di meja saji) bisa diuji dan dibuka.
1. Tanya user dulu: di mana rekamannya (SSD rekan / Drive privat `deteksi`), restoran mana, dan apakah izin pemilik ada.
2. Salin video ke `data/videos/dapur/<nama_restoran>/` (gitignored). Jangan pernah memasukkannya ke git. Mac: salin kecil-kecil dan cek panas (`pmset -g therm`).
3. Cek isi: apakah meja saji (pass) terlihat? Kalau tidak terlihat, D3 tidak bisa. Laporkan ke user sebelum lanjut.
4. Ambil frame: `python scripts/sample_frames.py data/videos/dapur/<folder>` (frame mirip dilewati), hasilnya di `data/frames/<folder>/`.
5. Unggah ke Roboflow privat `riskynotrisk/dapur-cctv` (kunci `ROBOFLOW_API_KEY`). Tunjukkan jumlah dan contoh ke user dulu, tunggu setuju. Tanpa dobel (cek `rancangan_ide/UNGGAH_ROBOFLOW.md`).
6. Label `plate_food` (piring berisi) + `alat_masak` (wajan/panci/baskom). **Audit wajib**: 20+ frame acak, objek yang tidak dilabel = dataset belum layak.
7. Buat versi dataset, lalu user men-training di Kaggle (`colab/train_kitchen_and_table_state_kaggle.ipynb`, `MODEL="dapur"`). Dilarang training di laptop.
8. Pasang `models/kitchen_detector.pt`. Ekspor CoreML hanya di Mac (perintah di `CLAUDE.md`).
9. Gambar zona `pass`: `python scripts/draw_zones.py --camera 2`. Uji D3 dengan skill `rcis-uji-akurasi`. Buka `ready` hanya bila ≥ 80%.

### 3. Model restoran v7: SELESAI (3 Des)
Terpasang (`.pt` + CoreML). v4 di `models/backup/restaurant_detector_kaggle_v4_2026-11-26.*`. Hasil di `DOKUMENTATION.md` 3 Des. Sisa: uji ulang R6 (makanan) dan R19 (tanpa pelayan) di klip 12 Juli.

### 4. POS tahap A
Minta contoh CSV pesanan POS dari kantor (nomor meja, jam pesan, jumlah tamu). Uji `party_size` RCIS vs jumlah tamu POS. Rancangan: `~/Documents/RANCANGAN_RCIS/RANCANGAN_DAPUR_POS.md` (arsip di luar repo, hanya di Mac Risky) bagian 3.

### 5. Uji jalan 1 jam + rapikan tampilan web (permintaan user 2 Des)
- Uji 1 jam: mesin + web + bot jalan bersama seperti di restoran. Catat suhu/CPU/RAM (`pmset -g therm`, `ps`), baris yang masuk ke database, dan alert Telegram yang terkirim. Bandingkan beberapa angka dengan hitungan manual. Pakai database `rcis_demo`, bukan `rcis` asli.
- Tampilan web: user menilai web belum layak dipasarkan (berantakan, sulit untuk staf yang tidak paham teknologi). Brainstorm dulu dengan user sebelum mengubah: satu layar = satu tugas, kata-kata sehari-hari, mode tablet tanpa video. Gambar alur RCIS tanpa/dengan POS: artifact "Alur RCIS dan POS" (link di chat user, privat). Pilihan tampilan (2 Des): artifact "Pilihan Tampilan RCIS" berisi 6 pola (A kokpit, B denah meja tablet, C daftar tugas, D laporan bercerita, E peristiwa + foto, F ringkas 3 lokasi di HP). Usulan: F untuk HP, A untuk Beranda, B untuk tablet, D untuk Laporan, E untuk Peringatan. **Keputusan user 2 Des: tampilan web sekarang DIPERTAHANKAN**, tidak dirombak ke pola mana pun. Perbaikan hanya kecil dan atas permintaan user.

### 6. Menunggu keputusan user
- PR dari Ryan (`fitur/dapur`) dan Atha (`fitur/parkiran`): periksa sesuai `rancangan_ide/PEMBAGIAN_TUGAS.md` bagian 1. PR #11 sudah di-merge 2 Des.
- Tablet layar staf: perlu atau tidak (`~/Documents/RANCANGAN_RCIS/RANCANGAN_DAPUR_POS.md` (arsip di luar repo, hanya di Mac Risky) bagian 5).

## Selesai kerja
Commit kecil per perubahan, tanpa melewati hook. Push hanya bila user minta. Catat di `DOKUMENTATION.md`. Bila status besar berubah, perbarui `rancangan_ide/STATUS_PROJECT.md` dan file ini.
