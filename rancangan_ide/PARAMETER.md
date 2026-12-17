# Parameter RCIS

Daftar nilai yang menentukan cara RCIS bekerja. Dicek dari kode pada 12 Desember 2026. Sumber angka: `configs/detection.yaml`, `src/rcis/analytics.py`, dan notebook di `training/`. Kalau angka di sana berubah, perbarui file ini.

## 1. Apa itu parameter

1. Secara umum, parameter adalah nilai yang menentukan cara sesuatu bekerja atau hasil yang keluar. Contoh: suhu oven dan lama memanggang di resep kue.
2. Di project ini ada dua jenis:
   1. **Parameter model**: angka di dalam model yang dipelajari sendiri saat training. Tidak diisi manual. Biasanya disebut jumlahnya, misalnya "9 juta parameter".
   2. **Parameter pengaturan** (ambang dan hyperparameter): angka yang kita pilih sendiri, misalnya batas keyakinan 0,35 atau "duduk 20 detik".

## 2. Jumlah parameter model

Dihitung dari file `.pt` di `models/` pada 12 Desember 2026.

1. Detektor orang `person_detector` (YOLO11s dilatih ulang dengan CCTV restoran): 9,43 juta.
2. Detektor restoran `restaurant_detector` (meja, piring berisi makanan, pelayan): 9,43 juta.
3. Pengenal pelayan atau tamu `staff_classifier` dan `staff_socialmonkey`: 1,53 juta.

## 3. Deteksi orang (YOLO)

1. Model: `models/person_detector.mlpackage` (CoreML, Neural Engine). Cadangan otomatis `person_detector.pt`.
2. Ukuran gambar masuk: 960 piksel.
3. Batas keyakinan: 0,10 untuk orang yang sudah dilacak, 0,35 untuk orang baru.
4. Batas tumpang tindih kotak (NMS IoU): 0,50.

## 4. Pelacakan orang (ByteTrack)

1. Orang yang hilang ditunggu 150 frame (sekitar 15 detik) sebelum ID-nya dilepas.
2. Batas pencocokan kotak antar frame: 0,80.
3. Kotak baru harus muncul 3 frame berturut-turut sebelum dianggap orang.
4. ID baru yang muncul dekat ID yang baru hilang dianggap orang yang sama:
   1. Jarak paling jauh 0,4 tinggi gambar.
   2. Hilangnya paling lama 3 detik, atau sampai 20 detik kalau kotaknya hampir di tempat yang sama (IoU ≥ 0,5).

## 5. Kunjungan dan duduk

1. Kunjungan yang lebih pendek dari 10 detik dibuang (orang di tepi gambar atau setengah terlihat).
2. Orang dianggap pergi kalau tidak terlihat 20 detik.
3. Dianggap duduk kalau kotak orang menutupi minimal 20% kotak meja selama 20 detik.
4. Dianggap tamu pasti kalau duduk minimal 60 detik.
5. Sesi meja ditutup kalau meja kosong 60 detik.
6. Garis pintu: orang dihitung masuk atau keluar setelah 1 detik berada di sisi baru garis.

## 6. Meja

1. Batas keyakinan meja: 0,35.
2. Daftar meja disusun ulang setiap 5 menit.
3. Kotak dianggap meja kalau terlihat di minimal 50% putaran deteksi.
4. Kotak meja diperlebar 25% di setiap sisi, karena kaki tamu ada di samping meja.

## 7. Makanan

1. Batas keyakinan piring untuk deteksi dan bersih meja: 0,20.
2. "Makanan datang" hanya dihitung bila kotak piring lebih lebar daripada tingginya (lebar ≥ 1,2 × tinggi), keyakinannya ≥ 0,35, dan diam 60 detik di meja yang ada tamunya (17 Des). Alasannya: kelas `plate_food` juga berisi gelas dan botol (tinggi-sempit), dan tangan atau serbet di meja terdeteksi dengan keyakinan 0,20–0,30. Jam datang = saat piring pertama terlihat, bukan setelah 60 detik.
3. Uji 17 Des di klip A5 20 Jul 19:47–20:20 dengan model baru: makanan rombongan 2 tercatat 20:13:03 dan 20:15:21 (catatan Fajar 20:12:50 dan 20:15:29), rombongan 3 yang tidak makan di A5 tidak dicap makan, meja botol di gold 12 Jul tidak lagi dicap makan.
4. Bersih meja (R14): piring sisa hilang 3 detik.
5. Piring yang hilang paling lama 2 detik (tertutup tangan) dianggap masih ada.
6. Paling banyak 2 meja di-zoom per putaran supaya piring yang jauh tetap terlihat.

## 8. Pelayan atau tamu

1. Batas keyakinan kotak `waiter` dari detektor restoran: 0,50.
2. Kunci dari kotak `waiter`: muncul di minimal 80% putaran selama 5 detik.
3. Perilaku: berhenti di minimal 3 meja berbeda = pelayan.
4. Model staf (butuh minimal 3 suara):
   1. Ditetapkan pelayan kalau peluang staf minimal 0,75.
   2. Status pelayan dipertahankan selama peluang minimal 0,50.
   3. Dianggap tamu kalau peluang paling tinggi 0,30.
   4. Dikunci sebagai pelayan kalau 5 suara rata-rata minimal 0,85.
   5. CCTV 2 Social Monkey: batas ditetapkan pelayan diturunkan ke 0,55.
5. Kotak orang yang bertumpuk dengan orang lain (IoU minimal 0,55) atau sedang membungkuk tidak ikut voting.

## 9. Kecepatan (supaya Mac tidak panas)

1. Video diproses 1 dari setiap 2 frame.
2. Kamera dibatasi paling cepat 12 frame per detik. CCTV dapur dan parkiran paling cepat 5.
3. Detektor restoran (meja, piring, pelayan) jalan setiap 3 frame.

## 10. Jenis kelamin dan usia

1. Ukuran gambar masuk: 96 piksel untuk jenis kelamin, 128 piksel untuk usia.
2. Butuh minimal 5 suara dengan keyakinan rata-rata minimal 0,65. Kurang dari itu = "tidak diketahui".
3. Orang yang tingginya kurang dari 12% tinggi gambar dilewati.

## 11. Peringatan dan data

1. Jam buka 07:00 sampai 22:00.
2. Peringatan "orang di luar jam buka" paling sering sekali per 10 menit.
3. Peringatan zona terlarang paling sering sekali per menit.
4. Bagian atas kotak orang (25%) diburamkan di foto peringatan.
5. `security.live_blur`: `false` = video live, jendela tampilan, dan `--save` tidak diburamkan (selama uji dan demo, 14 Des). Baru diubah ke `true` saat RCIS dipasarkan (keputusan Risky 14 Des).
6. Data kejadian, sesi meja, dan peringatan disimpan 30 hari. Kunjungan disimpan 365 hari.
7. Backup database setiap 1 jam.

## 12. Training (di Kaggle atau Colab, tidak di Mac)

1. Detektor restoran: dasar YOLO11s, gambar 960 piksel, 60 epoch, batch 8, berhenti otomatis kalau 15 epoch berturut-turut tidak membaik.
2. Detektor orang: dasar YOLO11s, gambar 960 piksel, 60 epoch, batch 16, berhenti otomatis setelah 15 epoch tanpa perbaikan. Label dibuat otomatis oleh model besar YOLO11x (1280 piksel, keyakinan 0,30), ditambah kotak pelayan yang dilabeli manual.
3. Pengenal staf: 40 epoch, batch 128, berhenti otomatis setelah 10 epoch tanpa perbaikan. Gambar 224 piksel untuk Social Monkey, 128 piksel untuk Baba Bistro. Augmentasi: dibalik kiri-kanan, warna diubah sedikit, sebagian kecil gambar dihapus acak.
