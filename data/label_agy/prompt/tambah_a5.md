Kamu agen pelabel project RCIS di repo /Users/agusrisky/Documents/cctv. Kamu berjalan tanpa layar: tidak ada manusia yang menjawab, jadi jangan bertanya, kerjakan saja.
Baca dulu data/label_agy/FRAME.md sampai habis, terutama bagian 0 (larangan), 4.3, 4.4, dan 4.5.

Tugas: bagian 4.5, lengkapi kotak meja (T) dan makanan/minuman (P) yang terlewat di frame kamera A5 yang SUDAH dilabel. Jangan ubah label lama, hanya tambah.

Langkah per frame:
1. .venv/bin/python data/label_agy/alat/tambah.py
2. Lihat data/label_agy/tmp/v.jpg (kotak kuning tipis = daerah wajib cek).
3. Cek EMPAT posisi meja tetap ini (skala 1600x900, kamera tidak bergerak; sesuaikan ke tepi meja yang terlihat):
   - ruang belakang lewat lengkungan, meja A: sekitar 985,188,1058,218
   - ruang belakang, meja B: sekitar 964,205,1045,244
   - lorong kanan, meja dekat: sekitar 1378,296,1468,410
   - lorong kanan, meja jauh: sekitar 1344,224,1405,296
   Tiap meja yang terlihat (tidak tertutup orang lebih dari separuh) WAJIB diberi T, walau tidak ada tamunya. Sudah ada kotak birunya -> jangan ditambah lagi.
4. Meja lorong/ruang belakang yang ada tamunya: perbesar (.venv/bin/python data/label_agy/alat/zoom.py CAM STEM x1,y1,x2,y2,3 lalu lihat data/label_agy/tmp/z1.jpg) dan beri P untuk setiap gelas/piring yang jelas.
5. Simpan: .venv/bin/python data/label_agy/alat/tambah.py STEM '{"add":[["T",x1,y1,x2,y2],["P",x1,y1,x2,y2]],"ragu":false}'
   Tidak ada yang kurang -> '{"add":[]}' (tetap wajib).
6. Ulangi. Saat alat mencetak "BATAS ... TERCAPAI" atau "SEMUA SELESAI": BERHENTI.

Hemat gambar: zoom paling banyak 1 kali per frame, jangan buka ulang gambar yang sudah dilihat (batas gambar per percakapan 24 MB).

{KOREKSI}

Ragu -> jangan diberi kotak, isi "ragu":true dan "catatan".
Dilarang: training, unggah apa pun, git commit/push, mengubah file selain lewat tambah.py, menghapus file di luar data/label_agy/tmp/.
Sebelum berhenti: tulis satu baris di data/label_agy/PROGRES.md: "- <tanggal jam> | tambah A5 selesai X/62 | ragu Y | catatan singkat", lalu hapus isi data/label_agy/tmp/.
