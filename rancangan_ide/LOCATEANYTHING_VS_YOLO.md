# NVIDIA LocateAnything-3B dibandingkan dengan YOLO di RCIS

Saran mentor (3 Des 2026): https://huggingface.co/nvidia/LocateAnything-3B. Isi di bawah diambil dari model card Hugging Face (dibaca 3 Des 2026). Angka benchmark di model card berupa gambar, jadi belum tercatat di sini. Model ini **belum dijalankan** di data RCIS.

## 1. Apa itu LocateAnything-3B

1. Model bahasa + gambar (VLM), bukan detektor biasa. Masukan: gambar + kalimat, misalnya "Locate all the instances that matches the following description: table</c>plate of food</c>waiter". Keluaran: teks berisi kotak `<box> x1, y1, x2, y2 </box>` (skala 0–1000) atau titik.
2. Bisa mencari benda apa pun lewat kata (open-vocabulary), tanpa training ulang.
3. Isi: MoonViT (pengenal gambar) + Qwen2.5-3B-Instruct (model bahasa). Kotak ditebak sekaligus satu langkah ("Parallel Box Decoding").
4. Rilis 26 Mei 2026.

## 2. Perbandingan

1. **Cara kerja**
   1. YOLO (RCIS sekarang): kelas tetap hasil training (`table`, `plate_food`, `waiter`; orang dari YOLO11s). Kelas baru = labeling + training ulang.
   2. LocateAnything: cukup tulis nama bendanya. Tanpa training.
2. **Ukuran model**
   1. YOLO: `restaurant_detector.pt` 19 MB, `yolo11s.pt` 19 MB.
   2. LocateAnything: ±7,7 GB (BF16, 3–4 miliar parameter). Sekitar 400× lebih besar.
3. **Perangkat**
   1. YOLO: jalan di MacBook Air M4 lewat CoreML (Neural Engine), ±27 FPS untuk orang (diukur 2026-11-21).
   2. LocateAnything: model card hanya menyebut GPU NVIDIA (A100, H100, L40, RTX 4090, Blackwell) dan Linux. Mac/Apple Silicon tidak disebut. Contoh di model card: satu gambar 4K, 4 gambar sekaligus di A100 = ±8 detik.
4. **Cocok untuk CCTV real-time?**
   1. YOLO: ya, puluhan gambar per detik.
   2. LocateAnything: tidak. Detik per gambar walau di GPU server, dan Mac tanpa kipas akan panas.
5. **Lisensi**
   1. YOLO Ultralytics: AGPL-3.0 (dijual = perlu lisensi Enterprise).
   2. LocateAnything: NVIDIA License, **hanya untuk riset/akademik non-komersial**. Komersial tidak diizinkan. Untuk laporan magang boleh, untuk produk yang dijual ke restoran tidak.
6. **Akurasi di data kita**
   1. YOLO v7: mAP50 0,903 di 164 gambar Baba Bistro A5 15 Juli (diukur di Mac 3 Des).
   2. LocateAnything: belum diukur.

## 3. Kegunaan yang masuk akal untuk RCIS

1. **Bukan pengganti YOLO di mesin CCTV**: terlalu berat, butuh GPU NVIDIA, dan lisensinya non-komersial.
2. **Pembantu labeling untuk restoran baru** (paling berguna): restoran baru dengan meja yang tidak dikenali model (contoh: meja kayu outdoor kamera EZVIZ kantor, 30 Nov). LocateAnything diberi frame CCTV + kata "table" di Colab/Kaggle → kotak meja awal → dicek manusia di Roboflow → YOLO dilatih ulang. Labeling manual jadi lebih cepat, mesin tetap YOLO yang ringan.
3. **Pembanding di laporan magang**: model besar tanpa training vs model kecil hasil training pada data yang sama.

## 4. Cara membandingkan dengan angka (belum dikerjakan, menunggu keputusan user)

1. Notebook Colab dengan GPU yang didukung (L4 atau A100; T4 gratis tidak ada di daftar model card, BF16 butuh GPU Ampere atau lebih baru: perlu dicoba).
2. Data uji yang sama dengan YOLO: 164 gambar A5 15 Juli + labelnya. Gambar berisi wajah tamu, jadi hanya lewat Drive private.
3. Hitung mAP50, precision, recall per kelas (meja, piring, pelayan) + waktu per gambar, lalu bandingkan dengan YOLO v7.
4. Catatan: "pelayan" dan "piring berisi makanan" sulit diterangkan dengan kata; model umum kemungkinan menandai semua orang/semua piring. Ini dugaan, dibuktikan di langkah 3.
