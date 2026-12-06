# Rencana kerja Senin, 7 Desember 2026

Ditulis 6 Des malam. Urutan kerja untuk Risky + Claude. Daftar kerja lengkap untuk agen ada di `PEKERJAAN.md` (status di bagian 5).

## 1. Malam ini (Risky)

1. Tunggu training `train_person_detector` selesai, lalu unduh `person_detector.pt` ke folder Downloads. Biarkan di sana, besok Claude yang memasang.
2. Simpan juga output sel terakhir notebook (angka "bawaan vs baru").
3. Kirim isi `staff_classifier_hasil.txt` dari notebook staf (atau screenshot sel 10).

## 2. Pagi: pasang model orang (Claude, ±30 menit)

1. Pindahkan `person_detector.pt` ke `models/`, baca isinya (kelas, epoch, angka validasi).
2. Ekspor ke CoreML 960 FP16. Venv `/tmp/cml` dibuat ulang kalau hilang setelah Mac restart (±1 GB, ±3 menit).
3. Bandingkan dengan YOLO11s bawaan di beberapa frame 12 Juli: jumlah orang per frame, orang gelap/di tepi. Hanya di memori, tanpa menyimpan gambar.
4. Kalau lebih baik: isi `detection.model_path` di `configs/detection.yaml`. Parkiran tetap memakai YOLO bawaan.
5. Cek panas Mac sebelum dan sesudah.

## 3. Bagikan model ke tim (Risky, ±10 menit)

1. Unggah ke folder Drive `deteksi`: `staff_classifier.pt`, `person_detector.pt`.
2. Cek `restaurant_detector.pt` di Drive = v7 (ukuran 19.210.330 byte). Kalau beda, ganti.
3. Kabari rekan: hapus model lama di `models/`, lalu jalankan `python scripts/ambil_data.py`.

## 4. Siang: gold set 12 Juli (paling penting, ±2 jam)

Tujuannya: angka akurasi yang jujur (M1–M7) untuk pelayan vs tamu, makanan, dan rombongan. Tanpa ini, model baru tidak bisa dibuktikan lebih baik.

1. Claude memilih 20 klip A5 12 Juli: ada pelayan berjalan, tamu duduk, piring datang, tamu berbaju gelap.
2. Claude merekam deteksi sekali (`scripts/rekam_deteksi.py`) dengan model yang dipakai mulai besok. Dijalankan pelan dan dicek panasnya.
3. Claude membuat lembar gambar per orang (`scripts/lembar_label.py`), disimpan di luar repo, dihapus setelah selesai.
4. Risky menandai tiap orang: staf / tamu / tidak jelas (±1 jam). Risky juga mencatat tiap meja: jam duduk, jumlah orang, jam piring datang.
5. Claude menghitung angka dengan `scripts/putar_ulang.py`:
   1. aturan lama (tanpa model staf);
   2. aturan baru + model staf;
   3. beberapa ambang (0,6 / 0,7 / 0,8).
6. Ambang terbaik dipilih: ketepatan staf (M1) ≥ 90% dengan tangkapan staf tertinggi. Hasilnya dicatat di `DOKUMENTATION.md`.

## 5. Sore: database dan keputusan (±30 menit)

1. **Database asli `rcis`:** backup dulu, lalu `php artisan migrate` (kolom `composition` untuk jenis kelamin/usia per meja + hapus tabel `kitchen_plates` dan kolom `greeted_at` dari fitur yang dihapus). Claude menjelaskan dulu, Risky menyetujui.
2. **Keputusan yang ditunggu dari Risky:**
   1. Lisensi AGPL-3.0 untuk repo (karena YOLO + BYTETracker AGPL).
   2. Jenis kelamin/usia (baru 36% orang tertebak): beri tanda "perkiraan", kunci lagi, atau latih ulang.
   3. ReID untuk tracker (penampilan orang disimpan di memori saja, dibuang saat kunjungan selesai): boleh dicoba atau tidak.
   4. Komentar ke GitHub issue #3, #5, #9, #10 dan menutup #9, #10: boleh dikirim atau tidak.

## 6. Kalau masih ada waktu: mulai dataset v8

1. Dari rekaman hari selain 12 Juli, Claude mencari frame tempat model mengira tamu sebagai pelayan (contoh negatif) dan pelayan yang terlewat.
2. Daftar frame diunggah ke Roboflow privat untuk dilabel (pelayan kaos hitam Social Monkey juga).
3. Training v8 baru dilakukan setelah label lengkap, sekali saja.

## 7. Selesai hari jika

1. Model orang terpasang (atau ditolak dengan bukti angka).
2. Angka M1–M7 aturan lama vs baru tercatat.
3. Model sudah ada di Drive tim.
4. Semua perubahan di-commit. Push hanya kalau Risky meminta.
