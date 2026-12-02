# Aturan project RCIS untuk agen (Antigravity / agy)

Sumber kebenaran project: `CLAUDE.md` (aturan, struktur, logika, perintah), `rancangan_ide/STATUS_PROJECT.md` (posisi terbaru), dan `FABLE.md` (tugas berikutnya). Rancangan dapur/POS/web/Telegram: `rancangan_ide/RANCANGAN_DAPUR_POS.md`. Teori + daftar pustaka laporan: `rancangan_ide/LANDASAN_TEORI.md`. Baca keduanya sebelum mengerjakan tugas besar. Kalau dokumen dan kode berbeda, percayai kode lalu laporkan perbedaannya.

Wajib (ringkas dari `CLAUDE.md`):
1. Jangan pernah training model di laptop (Mac maupun Windows tanpa GPU). Training hanya lewat notebook `colab/` di Kaggle/Colab.
2. Jangan menampilkan, menyalin, atau meng-commit isi `.env` / `dashboard/.env` (password kamera, verification code EZVIZ, token Telegram, API key Roboflow, password MySQL). Cek nilai dengan "(terisi)" / "(KOSONG)". Alamat RTSP: cetak host:port saja.
3. Video/foto CCTV restoran memperlihatkan wajah: hanya lokal, Roboflow privat, atau Drive privat. Repo GitHub ini PUBLIC: tidak pernah ada video, frame, model, atau link Drive di git.
4. Rekaman Baba Bistro 12 Juli = data uji/demo, tidak pernah untuk training.
5. Test tidak boleh menulis ke MySQL `rcis` asli. Jangan menjalankan `scripts/uji.sh` / `scripts/bersihkan.sh` saat user mungkin sedang demo.
6. Push ke GitHub hanya jika user minta. Commit tanpa melewati hook, tanpa force push.
7. Kamera: hanya kamera milik restoran/kantor yang diizinkan. Jangan menebak atau mencoba-coba password (kamera Hikvision/EZVIZ mengunci login ±30 menit); password diisi user sendiri ke `.env`.

Mulai sesi dengan skill `rcis-lanjutan`. Pilih skill project sesuai tugas: `rcis-kamera-cctv`, `rcis-data-training`, `rcis-riset`, `rcis-uji-akurasi`, `rcis-jalankan-dan-test`, dan selalu `rcis-jawaban-jelas` untuk cara menulis jawaban.
