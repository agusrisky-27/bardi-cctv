# Pilih lokasi dan fitur per CCTV

Disepakati dengan user 20 November 2026. Menggantikan "fitur per lokasi" di `RANCANGAN.md` bagian 3 dan 6.

## Tujuan

Pemilik restoran mengatur sendiri tiap CCTV: CCTV ini di mana, dan angka apa yang ingin dilihat. Cukup sekali, bisa diubah kapan saja. Dashboard hanya menampilkan yang dicentang, jadi tidak membingungkan, dan nanti mesin juga hanya menghitung yang dicentang (lebih ringan).

## Alur (keputusan user)

1. Tim memasang kamera dan memasukkan alamatnya saat pemasangan. Pemilik tidak mengetik alamat kamera (berisi password).
2. Pemilik login. Beranda tetap seperti sekarang, dengan tab CCTV 1, CCTV 2, dan seterusnya di atas.
3. Tab CCTV yang belum diatur menampilkan form: pilih lokasi (Ruang makan / Dapur / Parkiran), lalu centang fitur. Klik Simpan.
4. Setelah disimpan, tab itu menampilkan data sesuai centangan. Nama tab menjadi "CCTV 1 · Ruang makan".
5. Pindah tab = isi halaman berganti sesuai centangan CCTV itu.
6. Tombol "Ubah pengaturan" di tiap tab untuk mengubah lokasi atau fitur.
7. Fitur dikelompokkan per lokasi: setelah lokasi dipilih, hanya fitur lokasi itu yang muncul. Tidak dicampur.

## Keputusan teknis (usulan Claude, disetujui bersama alur di atas)

1. Hanya admin yang boleh mengubah pengaturan. Petugas melihat tulisan "CCTV ini belum diatur, minta admin" untuk tab yang belum diatur.
2. Jumlah CCTV dari `RCIS_CAMERAS` di `dashboard/.env` (bawaan 2), diisi tim saat pemasangan.
3. Tabel baru `cameras`: `id` (nomor CCTV), `location`, `features` (JSON daftar kode), `updated_at`. Baris dibuat saat pertama disimpan.
4. `live_status.id` = nomor CCTV. Mesin yang sekarang menulis id 1 = CCTV 1. `/live?cam=2` membaca baris 2.
5. Video tiap CCTV dari port mesin `8000 + nomor − 1` (CCTV 1 = 8000, CCTV 2 = 8001).
6. Daftar fitur memakai kode `FITUR.md` versi 1. Tiap fitur punya status tampilan:
    - **Beranda**: sudah punya bagian di Beranda (R2 orang di dalam, R4 denah meja, R6 waktu tunggu dan papan tugas).
    - **Laporan**: datanya ada di halaman Laporan (R1, R7, R11). Tab menampilkan tautan ke Laporan.
    - **Segera**: belum dibuat. Sejak 21 Nov tidak ada lagi fitur Segera (R14, R28, D2–D4, P1–P3 sudah dibuat). Tetap bisa dicentang; tab menampilkan kartu "Segera".
7. Video kamera selalu tampil di tiap tab (bukan pilihan).

## Tahap

1. Tahap 1 (web): tabel `cameras`, form di tab, tab mengikuti centangan, `/live?cam=N`.
2. Tahap 2 (mesin): `python -m rcis.cli --camera N` membaca lokasi dan fitur dari tabel `cameras`, menulis `live_status` id N, port video 8000 + N − 1, alamat kamera `RCIS_RTSP_URL` (CCTV 1), `RCIS_RTSP_URL_2`, `RCIS_RTSP_URL_3`.

## Status (20 Nov)

1. Tahap 1 selesai: form di tab, tab mengikuti centangan, `/live?cam=N`. D1 (pegawai di dapur) tampil di Beranda dari jumlah orang CCTV itu.
2. Tahap 2 selesai: `--camera N`. Mesin membaca tabel `cameras` saat mulai:
    - detektor meja/piring/pelayan hanya dimuat kalau R4, R6, R7, atau R11 dicentang;
    - model jenis kelamin hanya kalau R28 dicentang;
    - CCTV dapur/parkiran hanya menulis angka live, tidak menulis kunjungan atau sesi meja (pegawai tidak terhitung tamu);
    - CCTV yang belum diatur: semua aktif, seperti sebelumnya.
    - Diuji 20 Nov (MariaDB sementara): CCTV 2 dapur + D1 → kedua model mati, 0 kunjungan, `live_status` baris 2 terisi, RAM ±876 MB.
3. Menjalankan CCTV kedua untuk uji: jalankan `bash scripts/uji.sh ...` dulu (CCTV 1), lalu di terminal lain:
    `PYTHONPATH=src .venv/bin/python -m rcis.cli --camera 2 --video data/videos/dapur_contoh.mp4 --loop --realtime --web`
    (urutan penting: `uji.sh` mematikan semua mesin sisa saat mulai).
4. Parkiran (20 Nov): CCTV "Parkiran" mendeteksi kendaraan (YOLO bawaan kelas 2, 3, 5, 7, CoreML; atau `parking_model_path`) dan menulis jumlah per jenis ke `live_status.counts_json`. Fitur P8 "Kendaraan di parkiran sekarang" tampil di Beranda.
5. Demo 3 CCTV satu perintah: `bash scripts/uji.sh demo` (CCTV 1 ruang makan, 2 dapur, 3 parkiran dari klip Baba Bistro 12 Juli, `uji_13`, `uji_15`). Pengaturan CCTV yang belum diisi di web diisi bawaan demo; yang sudah diisi tidak diubah. Diuji 20 Nov per mesin di MariaDB sementara: CCTV 1 8 meja, CCTV 2 2 pegawai, CCTV 3 `{"motor": 4}`, kunjungan hanya dari CCTV 1.
6. Belum: fitur dapur selain D1, fitur parkiran selain P8, data Laporan per CCTV (tabel kunjungan belum punya kolom CCTV).

## Di luar cakupan

Paket harga (batas jumlah fitur) belum dibuat; angkanya dibahas di rapat.
