# Rancangan RCIS

Rancangan sistem RCIS (*Restaurant CCTV Intelligence System*): cara kerja, lokasi kamera, dan aturan teknis. Diperbarui 20 November 2026.

Dokumen terkait (semua di folder `rancangan_ide/`, kecuali CLAUDE.md):

1. `FITUR.md`: daftar semua fitur per lokasi dan statusnya.
2. `NOTULEN.md`: video dan data yang perlu dicari tim data.
3. `ALAT_DAN_BAHAN.md`: alat yang perlu dibeli, harga, dan perkiraan biaya.
4. `PEMBAGIAN_TUGAS.md`: pembagian kerja 3 orang (2 build, 1 data).
5. `PILIH_FITUR_CCTV.md`: pilih lokasi dan fitur per CCTV di tab Beranda.
6. `DATA_TRAINING.md`: dataset yang siap di-training (usia, parkiran) dan video YouTube untuk uji.
7. `CLAUDE.md` (folder utama): aturan wajib untuk AI agent.

---

## 1. Tujuan

1. RCIS membantu tugas pengawasan manajer restoran.
2. Kamera melihat ruangan, mesin mengukur waktu, lalu hasilnya dilaporkan lewat web dan Telegram.
3. Manajer tidak perlu terus mengawasi ruangan. Manajer cukup bertindak saat ada peringatan.

---

## 2. Lokasi kamera

1. Ruang makan
    - Kamera di pojok langit-langit, melihat pintu dan meja.
    - Yang dianalisis: tamu, meja, makanan di meja, pelayan.
2. Dapur
    - Kamera tepat di atas meja saji (pass), menghadap lurus ke bawah.
    - Area masak sering tertutup badan pegawai, jadi tidak dianalisis.
    - Yang dianalisis: piring siap diantar, jumlah pegawai di dapur.
3. Parkiran
    - Kamera melihat jalan masuk dan slot parkir.
    - Yang dianalisis: mobil, motor, bus, truk. Plat nomor tidak dibaca.

---

## 3. Cara restoran memilih fitur

Diperbarui 20 Nov: lokasi dan fitur dipilih **per CCTV** di tab Beranda. Detail dan status pengerjaan: `PILIH_FITUR_CCTV.md`.

1. Tim memasang kamera dan mini PC, lalu menambahkan kamera di web: CCTV 1, CCTV 2, CCTV 3.
2. Untuk tiap CCTV, pemilik memilih lokasinya: ruang makan, dapur, atau parkiran.
3. Web menampilkan daftar fitur untuk lokasi itu, ditambah fitur umum (hitung orang). Pemilik mencentang yang dia mau.
4. Tab CCTV di dashboard hanya menampilkan kartu fitur yang dicentang.
5. Mesin tidak menghitung fitur yang tidak dicentang, jadi komputer lebih ringan.
6. Paket harga membatasi jumlah kamera dan fitur. Contoh dari diskusi: paket Rp1 juta = 2 fitur, paket Rp3 juta = lebih banyak. Angka pastinya dibahas nanti.
7. Satu lokasi boleh punya lebih dari satu kamera (misalnya ruang makan besar dengan 2 kamera).

---

## 4. Alur sistem

1. Kamera CCTV mengirim video lewat RTSP di jaringan lokal.
2. Satu proses mesin Python per kamera menganalisis videonya.
3. Hasilnya berupa angka dan waktu, tanpa foto orang, disimpan di MySQL.
4. Dashboard Laravel membaca MySQL dan menampilkannya di web.
5. Bot Telegram mengirim peringatan dan rekap harian.
6. Sekarang semua berjalan di MacBook. Untuk restoran klien, rencananya mini PC di restoran, ditambah server.

---

## 5. Persiapan per fitur

1. Tanpa persiapan: langsung jalan setelah kamera tersambung.
2. Zona: area digambar sekali saat pemasangan. Tidak perlu training.
3. Training: melatih model baru dengan foto dari lokasi itu. Hanya di Colab atau Kaggle, tidak pernah di Mac.
4. Alat: perlu alat selain kamera, misalnya tablet dapur, tombol, atau kasir (POS).

---

## 6. Rancangan teknis (kontrak bersama)

Diperbarui 20 Nov (`PILIH_FITUR_CCTV.md`): tabel `features` diganti tabel `cameras` per CCTV (`id`, `location`, `features` JSON), `live_status.id` = nomor CCTV, port video 8000 + nomor − 1, alamat kamera `RCIS_RTSP_URL` / `RCIS_RTSP_URL_2` / `RCIS_RTSP_URL_3`, mesin memakai `--camera N`. Poin 2–7 di bawah yang bertentangan mengikuti dokumen itu.

Semua orang dan AI agent wajib mengikuti bagian ini. Perubahan hanya kalau semua setuju, lalu dokumen ini diperbarui.

1. Nama lokasi: `ruang_makan`, `dapur`, `parkiran`.
2. Satu proses mesin per kamera:
    - `python -m rcis.cli (--rtsp | --video PATH) --location <lokasi> --zones configs/zones_<lokasi>.yaml`
    - Tanpa `--location` berarti `ruang_makan`, jadi perilaku sekarang tidak berubah.
3. Alamat kamera di `.env`:
    - `RCIS_RTSP_URL` untuk ruang makan.
    - `RCIS_RTSP_URL_DAPUR` untuk dapur.
    - `RCIS_RTSP_URL_PARKIRAN` untuk parkiran.
4. Port video mesin: 8000 ruang makan, 8001 dapur, 8002 parkiran.
5. Database:
    - `live_status` mendapat kolom `location` (unik), satu baris per lokasi.
    - Tabel baru `features`: `code` (kunci utama), `enabled`.
    - Tabel baru `kitchen_plates`: `id`, `appeared_at`, `picked_at`, `wait_seconds`.
    - Tabel baru `vehicle_events`: `id`, `ts`, `kind` (mobil/motor/bus/truk), `direction` (masuk/keluar), `slot` (boleh kosong), `parked_seconds` (boleh kosong).
    - Ubah skema selalu di 3 tempat: migrasi Laravel, `dashboard/database/rcis.sql`, `tests/memdb.py`.
6. Fitur aktif: mesin membaca tabel `features` saat mulai. Web hanya menampilkan kode yang aktif.
7. Tab web: tab lokasi tampil kalau lokasi itu punya minimal satu fitur aktif.
8. Kendaraan dikenali dengan YOLO11s yang sudah dipakai: `target_classes` `[2, 3, 5, 7]` (kelas COCO).
9. Beban komputer: mesin dapur dan parkiran dibatasi `max_fps` 5. MacBook Air tanpa kipas cepat panas kalau menjalankan 3 mesin.

---

## 7. Keputusan yang sudah diambil

1. Meja dikenali model hasil training, tidak digambar tangan. Meja sering dipindah.
2. Dapur dianalisis dari meja saji, bukan dari area masak.
3. Parkiran tanpa baca plat nomor.
4. Lama masak per menu memakai tablet atau POS, bukan kamera.
5. Absensi per karyawan dihapus. Sudah ditangani alat sidik jari atau QR.
6. Satu kamera satu proses mesin.
7. Semua data diproses lokal, tanpa biaya cloud.

---

## 8. Yang perlu diputuskan

1. Siapa yang memilih fitur: pemilik restoran lewat web, atau tim saat pemasangan?
2. Apakah restoran klien punya kamera yang melihat parkiran dan meja saji, atau perlu dipasang baru?
3. Batas waktu peringatan:
    - tamu belum disapa: 5 menit?
    - makanan belum datang: 20 menit (sekarang)?
    - meja belum dibersihkan: 10 menit?
    - piring menunggu di meja saji: berapa menit?
4. Penerima Telegram: pemilik, manajer, atau grup pelayan?

---

## 9. Batasan privasi

1. Tidak ada pengenalan wajah dan tidak ada identifikasi orang per orang.
2. Potongan gambar orang tidak disimpan.
3. Database hanya berisi angka dan waktu.
4. Foto alert diburamkan di bagian kepala.
5. Kelompok usia dan jenis kelamin ditebak dan disimpan per kunjungan (keputusan 20 November 2026, untuk keputusan menu). Hubungan antar tamu (keluarga, pasangan, teman) tidak ditebak.
6. Pelayan tidak dinilai per orang. Semua angka staf berupa angka gabungan.
7. Plat nomor kendaraan tidak dibaca dan tidak disimpan.
8. Restoran wajib memasang pemberitahuan "area diawasi CCTV" (UU PDP No. 27/2022).

---

## 10. Pemasangan di restoran

1. Restoran sudah punya Wi-Fi atau internet. Kita membawa kamera (kalau perlu diganti), mini PC, dan switch PoE.
2. Kamera disambung dengan kabel LAN ke switch PoE (kabel yang sama untuk listrik dan data). Jangan pakai kamera Wi-Fi: kamera BARDI kita sering macet karena Wi-Fi.
3. Mini PC dipasang di restoran, satu jaringan dengan kamera. Mini PC menganalisis video di tempat.
4. Yang dikirim keluar hanya angka hasil analisis, bukan video. Data internet yang dipakai kecil.
5. Kalibrasi (bagian 11), pilih fitur (bagian 3), lalu uji 1 hari.

---

## 11. Kalibrasi

Tujuannya: tidak perlu menyuruh orang menggeser meja sambil melihat laptop.

1. Pemilik atau tim membuka menu **Kalibrasi** di web.
2. Klik **"Cari meja otomatis"**. Mesin melihat kamera 1–2 menit, lalu menandai semua meja dengan kotak dan nomor.
3. Periksa hasilnya di gambar: hapus kotak yang salah, atau tarik kotak baru untuk meja yang terlewat. Klik Simpan.
4. Meja dipindah? Klik **"Kalibrasi ulang"**, lalu ulangi langkah 2–3. Tidak perlu memindahkan meja.
5. Zona yang tidak berpindah (pintu, area staf, meja saji, slot parkir) digambar sekali dengan klik di gambar kamera.

Soal training per restoran:

1. Kalau video 1 jam dari restoran A diberi label lalu dipakai training, model akan mengenali meja restoran A dengan baik. Uji di bagian video yang tidak dipakai training.
2. Restoran B dengan meja yang mirip biasanya langsung bisa. Kalau mejanya sangat berbeda, tambahkan 100–200 foto dari restoran B lalu latih ulang (sekitar 1 jam di Colab).
3. Sekarang mesin sudah mencari meja otomatis setiap 5 menit, tapi di video CCTV asli baru separuh meja terbaca. Karena itu data dari restoran nyata dibutuhkan.

---

## 12. Usia, jenis kelamin, dan rombongan

1. **Jenis kelamin:** model sudah ada (akurasi 81%), belum diuji di kamera.
2. **Usia:** dari CCTV di langit-langit, yang realistis hanya 3 kelompok: anak, dewasa, lansia. Membedakan "muda" dan "sudah berkeluarga" tidak bisa, karena itu bukan soal usia.
3. Supaya usia lebih akurat, bisa ditambah satu kamera di pintu masuk setinggi wajah. Yang disimpan tetap hanya label (usia, jenis kelamin), bukan foto.
4. **Rombongan** dihitung per meja: jumlah orang, jenis kelamin, dan ada anak atau tidak.
5. Label yang dipakai berdasarkan **susunan**, bukan hubungan:
    - sendiri, berdua, 3–4 orang, 5+ orang;
    - "rombongan dengan anak" (paling mungkin keluarga);
    - campuran laki-laki dan perempuan, atau sejenis.
6. Label "keluarga", "pasangan", atau "teman" tidak dipakai. Dua orang laki-laki dan perempuan bisa pasangan, saudara, atau rekan kerja. Kamera tidak bisa membedakannya, dan label yang salah membuat keputusan menu ikut salah.
7. Untuk keputusan menu (misalnya banyak lansia, kurangi manis), datanya perlu dicocokkan dengan menu yang dipesan dari kasir/POS (R31). Tanpa itu, restoran mendapat komposisi tamu per jam dan per hari.

---

## 13. Perangkat dan biaya

Daftar kamera, mini PC, harga, dan perkiraan biaya ada di `ALAT_DAN_BAHAN.md`.

---

## 14. Jaringan dan akses dari luar

1. **Mini PC sebaiknya di restoran, bukan di kantor.**
    - Kalau di kantor, video kamera harus dikirim terus lewat internet. Satu kamera 4MP butuh sekitar 2–4 Mbps upload terus-menerus, padahal upload internet restoran biasanya kecil.
    - Kalau internet putus, analisis ikut berhenti dan data hilang.
    - Video yang macet lewat jaringan sudah kita alami sendiri dengan kamera BARDI.
2. **Kamera bisa diakses dari jaringan lain** lewat VPN (misalnya Tailscale atau WireGuard). Cukup untuk sesekali melihat video, tidak untuk analisis terus-menerus.
3. **Dashboard dibuka dari mana saja:**
    - lewat Tailscale (terenkripsi, tanpa membuka port router); atau
    - lewat Cloudflare Tunnel dengan alamat HTTPS.
4. Jangan membuka port kamera di router ke internet. Kamera yang terbuka mudah dibobol.
5. Kalau nanti satu kantor memantau banyak restoran: tiap mini PC mengirim angka ke server pusat, lalu satu dashboard menampilkan semua restoran.

