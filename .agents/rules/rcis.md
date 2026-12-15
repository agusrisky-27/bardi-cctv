# Aturan project RCIS untuk agen (Antigravity / agy)

Sumber kebenaran project: `CLAUDE.md` (aturan, struktur, logika, perintah), `rancangan_ide/STATUS_PROJECT.md` (posisi terbaru), dan `AGY.md` (tugas berikutnya). Bot Telegram: `rancangan_ide/PANDUAN_DASHBOARD.md` bagian 5. Rencana Desember: `rancangan_ide/TARGET_DESEMBER.md`. Teori + daftar pustaka laporan: `rancangan_ide/LANDASAN_TEORI.md`. **Hemat kuota:** di awal sesi cukup baca `AGY.md`. File lain (`CLAUDE.md` 41 KB, `STATUS_PROJECT.md`, `data/riwayat/ringkasan_agy.md`, rancangan) jangan dibaca utuh: cari dulu bagian yang dibutuhkan tugas (grep), lalu baca bagian itu saja. Jangan pernah membaca file riwayat `.jsonl`. Kalau dokumen dan kode berbeda, percayai kode lalu laporkan perbedaannya.

Wajib (ringkas dari `CLAUDE.md`):
1. Jangan pernah training model di laptop (Mac maupun Windows tanpa GPU). Training hanya lewat notebook `colab/` di Kaggle/Colab.
2. Jangan menampilkan, menyalin, atau meng-commit isi `.env` / `dashboard/.env` (password kamera, verification code EZVIZ, token Telegram, API key Roboflow, password MySQL). Cek nilai dengan "(terisi)" / "(KOSONG)". Alamat RTSP: cetak host:port saja.
3. Video/foto CCTV restoran memperlihatkan wajah: hanya lokal, Roboflow privat, atau Drive privat. Repo GitHub ini PUBLIC: tidak pernah ada video, frame, model, atau link Drive di git.
4. Rekaman Baba Bistro 12 Juli = data uji/demo, tidak pernah untuk training.
5. Test tidak boleh menulis ke MySQL `rcis` asli. Jangan menjalankan `scripts/uji.sh` / `scripts/bersihkan.sh` saat user mungkin sedang demo.
6. Push ke GitHub hanya jika user minta. Commit tanpa melewati hook, tanpa force push.
7. Kamera: hanya kamera milik restoran/kantor yang diizinkan. Jangan menebak atau mencoba-coba password (kamera Hikvision/EZVIZ mengunci login ±30 menit); password diisi user sendiri ke `.env`.
8. Proteksi SSD: **baca bagian "Proteksi SSD" di `AGY.md` sebelum mulai**. Ringkas: tanpa dev server/watcher/proses yang jalan terus kecuali user minta, tanpa log yang terus membesar, file sementara ditimpa, satu sesi per tugas, sisa SSD < 20 GB atau `~/.gemini/antigravity-cli` > 3 GB → berhenti dan lapor.

Tim 4 orang (14 Des): A Risky (ruang makan + fondasi, `main`), B Ryan (dapur, `fitur/dapur`), C Fajar (data), D Atha (parkiran, `fitur/parkiran`). Agen hanya mengedit file milik orang yang menjalankannya; daftar file per orang di `rancangan_ide/PEMBAGIAN_TUGAS.md`.

Mulai sesi dengan skill `rcis-lanjutan`. Pilih skill project sesuai tugas: `rcis-kamera-cctv`, `rcis-data-training`, `rcis-riset`, `rcis-uji-akurasi`, `rcis-jalankan-dan-test`, dan selalu `rcis-jawaban-jelas` untuk cara menulis jawaban.

File `.md` untuk dibaca manusia (user, mentor, tim) ditulis seperti `rancangan_ide/PANDUAN_DASHBOARD.md`: judul bagian bernomor, daftar bernomor 1, 2, 3, kalimat sederhana, tanpa tabel (keputusan user 3 Des). File untuk agent (CLAUDE.md, AGY.md, `.agents/`, `UNGGAH_ROBOFLOW.md`) boleh bertabel.
- Dashboard: Tailwind 4 + Alpine tanpa Vite. Setelah mengubah kelas di Blade jalankan `cd dashboard && npm run css` dan commit `public/css/app.css` (PC restoran tidak butuh Node).
