---
name: rcis-riset
description: >-
  Use this skill when the user asks RCIS research questions: finding public datasets (Roboflow Universe, Kaggle),
  CCTV sample videos, papers or methods (detection, tracking, accuracy testing), camera or mini-PC hardware and prices,
  or comparing options before building a feature.
---

# Riset untuk RCIS

## Prinsip
- Data dari kamera sendiri hampir selalu lebih baik daripada data internet (1 Des: model makanan dari 3 dataset internet tidak lebih baik dari data Baba Bistro saja). Data internet hanya tambahan, dan harus diuji di kamera kita.
- Setiap klaim diberi sumber (URL, nama dataset + versi, atau file repo). Yang belum dicek ditulis "Dugaan:" atau "belum dicek".
- Jangan mengarang judul paper, penulis, angka, atau lisensi.

## Dataset publik
1. Cari di Roboflow Universe dan Kaggle dengan kata kunci sudut kamera (mis. "restaurant cctv", "top view plate", "waiter uniform").
2. Cek tiap kandidat sebelum dipakai: lisensi (CC BY 4.0 = cantumkan sumber; hindari tanpa lisensi/watermark stok), jumlah gambar per class, sudut kamera (CCTV atas vs foto dekat), dan apakah class yang kita butuhkan dilabel LENGKAP (contoh ditolak: Ramada, meja ada tapi tidak dilabel -> merusak class `table`).
3. Lihat contoh gambar. Skrip lama: `scripts/check_datasets.py` (butuh `ROBOFLOW_API_KEY` di `.env`).
4. Catat hasil di `rancangan_ide/DATA_TRAINING.md` atau `rancangan_ide/NOTULEN.md` (bagian dataset), dengan tanggal.

## Video uji
- Ruang makan: hanya rekaman asli restoran (Baba Bistro, Social Monkey). Video internet ruang makan tidak dipakai.
- Dapur/parkiran: rekaman siaran live CCTV asli dari YouTube boleh untuk demo (kamera diam, bukan POV/editan), catat ID video di `DOKUMENTATION.md`.
- Unduhan besar: kecil-kecil, cek panas Mac (`pmset -g therm`).

## Metode dan hardware
- Uji akurasi: skill `rcis-uji-akurasi`.
- Kamera/mini PC/harga: `rancangan_ide/ALAT_DAN_BAHAN.md` (perbarui dengan tanggal dan sumber harga).

## Hasil riset
Tulis sebagai perbandingan: tabel pilihan (apa, kelebihan, kekurangan, biaya/lisensi, sumber), lalu satu rekomendasi dengan alasan. Ikuti skill `rcis-jawaban-jelas`.
