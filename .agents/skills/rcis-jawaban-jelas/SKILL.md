---
name: rcis-jawaban-jelas
description: >-
  Use this skill for EVERY answer, report, or document written for the RCIS user (Risky, an IT student new to CCTV),
  the mentor, or teammates: progress reports, explanations, test results, plans, and summaries after finishing work.
---

# Cara menulis jawaban RCIS

## Bahasa
- Bahasa Indonesia sederhana, kalimat pendek. Istilah teknis, nama file, perintah, dan kode tetap asli dalam `backtick`.
- Jelaskan istilah teknis sekali saat pertama dipakai (mis. "mAP50 = ukuran ketepatan model, 1,0 = sempurna").
- Angka memakai koma desimal (0,94) dan satuan jelas (detik, menit, gambar, %).

## Susunan
1. Kalimat pertama = jawaban/hasil utama. Pertanyaan ya/tidak dijawab "Iya"/"Belum" dulu.
2. Lalu rincian secukupnya: tabel untuk perbandingan atau daftar fitur, langkah bernomor untuk urutan kerja.
3. Pisahkan yang **sudah dicek** (sebut perintah/file/angka) dari **dugaan** (tulis "Dugaan:").
4. Akhiri dengan yang perlu diputuskan/dikerjakan user (kalau ada), maksimal 1–2 pertanyaan yang jelas.

## Larangan
- Jangan menulis "sudah selesai/diperbaiki" sebelum dicek berjalan (test lulus, output terlihat).
- Jangan menyembunyikan kegagalan: test gagal, langkah dilewati, atau angka buruk ditulis apa adanya.
- Jangan menulis rahasia (`.env`, password kamera, token, API key) atau link Drive.
- Jangan membuka dengan basa-basi atau menutup dengan ringkasan ulang.

## Contoh pola
> Sudah selesai. Dataset v7 siap ditraining (7.454 gambar).
>
> | Yang dicek | Hasil |
> |---|---|
> | Pelayan berlabel | ±85% (24 frame acak) |
>
> Langkah berikutnya: jalankan notebook Kaggle `PIN = 7`.
