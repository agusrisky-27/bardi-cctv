# Memasang RCIS di restoran baru

Ditulis 6 Des 2026 (PEKERJAAN.md T5.1, issue #4). Untuk tim dan agen AI. Isinya urutan kerja supaya meja, pelayan, dan piring di restoran baru dikenali dengan benar.

## 1. Pasang dan lihat dulu (hari pertama)

1. Sambungkan CCTV dan cari alamatnya: `python scripts/cari_kamera.py`, lalu `python scripts/inspect_camera.py --camera N`.
2. Di dashboard, atur lokasi CCTV (ruang makan / dapur / parkiran) dan centang fiturnya.
3. Jalankan mesin 10 menit saat ada tamu.
4. Buka denah meja di Beranda. Hitung meja asli di gambar CCTV, lalu bandingkan dengan meja di denah.
   1. Kalau minimal 9 dari 10 meja muncul: selesai, lanjut ke bagian 3.
   2. Kalau kurang: lanjut ke bagian 2.

## 2. Kalau meja tidak dikenali

1. **Supaya bisa langsung dipakai:** gambar meja sekali dengan `python scripts/draw_zones.py --source rtsp --camera N` (jenis `table`). Selama ada meja gambar di file zona CCTV itu, meja otomatis dari model dimatikan.
2. **Supaya benar untuk jangka panjang:**
   1. Ambil 50–100 frame dari CCTV restoran itu: `python scripts/sample_frames.py FOLDER_VIDEO`. Pilih jam ramai dan jam sepi.
   2. Unggah ke Roboflow privat (cara di `UNGGAH_ROBOFLOW.md`, tanpa dobel).
   3. Beri label lengkap: semua meja, semua piring berisi makanan, semua pelayan. Frame yang tidak bisa dilabel lengkap jangan dipakai.
   4. Boleh memakai label awal dari LocateAnything di Colab (`LANDASAN_TEORI.md` bagian 3.2), tetapi tetap dicek manusia di minimal 20 frame acak.
   5. Masukkan ke versi dataset berikutnya bersama perbaikan lain, lalu training **sekali** di Kaggle/Colab.
3. Setelah model baru dipasang dan mejanya muncul di denah, hapus meja gambar dari `configs/zones_cctvN.yaml` supaya meja otomatis aktif lagi.

## 3. Pelayan restoran itu

1. Lihat seragam pelayannya. Kalau mirip pakaian tamu (misalnya kaos hitam biasa), model akan lebih sering salah.
2. Gambar zona `staff` untuk tempat yang hanya dimasuki pegawai (bar, kasir, pintu dapur). Orang yang masuk zona ini langsung dianggap pegawai.
3. Kalau pelayan masih sering dikira tamu (atau sebaliknya):
   1. Tambahkan frame restoran itu ke dataset (label pelayan lengkap, tamu tidak dilabel).
   2. Latih ulang model klasifikasi staf: `colab/train_staff_classifier.ipynb` (Colab) atau `colab/train_staff_classifier_kaggle.ipynb` (Kaggle).

## 4. Ukur sebelum fitur dibuka

1. Rekam satu jam ramai dari CCTV restoran itu.
2. Buat gold set (jawaban benar dari manusia) dan ukur dengan `scripts/rekam_deteksi.py`, `scripts/lembar_label.py`, `scripts/putar_ulang.py` (cara lengkap di `PEKERJAAN.md` bagian 3).
3. Fitur hanya dibuka kalau minimal 80% benar. Di bawah itu, fitur tetap berlabel "uji coba" atau "Sedang dikembangkan".

## 5. Privasi

1. Video dan frame berisi wajah tamu hanya disimpan di laptop (folder yang diabaikan git) dan di Roboflow/Drive **privat**.
2. Minta izin pemilik restoran sebelum rekaman dipakai untuk training, dan catat izinnya di `UNGGAH_ROBOFLOW.md`.
