---
name: rcis-lanjutan
description: >-
  Use this skill at the start of any RCIS session, or when the user asks "lanjut", "apa berikutnya", what to do next,
  about the kitchen CCTV 2 (dapur), moving kitchen data from a teammate, the POS integration, the role of the web
  dashboard vs Telegram, the Friday 4 Dec demo, or the internship report / landasan teori.
---

# Melanjutkan project RCIS

## Langkah pertama
1. Baca `AGY.md` (tugas berikutnya, urut prioritas) dan `rancangan_ide/STATUS_PROJECT.md`.
2. Di Mac Risky: kalau ada `data/riwayat/ringkasan_agy.md` (ringkasan seluruh riwayat, lokal, gitignored), baca itu. **Jangan membaca file riwayat `.jsonl` atau seluruh `data/riwayat/`**: 2 Des 2026 satu sesi baca riwayat (100 langkah) menghabiskan kuota mingguan.
3. `git log --oneline -10` dan `git status`, untuk melihat perubahan terakhir.
4. Pilih tugas dari `AGY.md`. Kalau user meminta hal lain, kerjakan permintaan user.

## Peta dokumen
| Pertanyaan user | Baca |
|---|---|
| Dapur (CCTV 2), fitur D1–D10, data dapur | `rancangan_ide/RANCANGAN_DAPUR_POS.md` bagian 4, `rancangan_ide/FITUR.md` |
| POS, gabung dengan CCTV | `RANCANGAN_DAPUR_POS.md` bagian 2–3 |
| Fungsi web, tablet, Telegram | `RANCANGAN_DAPUR_POS.md` bagian 5, `rancangan_ide/PANDUAN_DASHBOARD.md` |
| Teori, metode penelitian, daftar pustaka, laporan | `rancangan_ide/LANDASAN_TEORI.md` |
| Unggah data ke Roboflow | `rancangan_ide/UNGGAH_ROBOFLOW.md`, skill `rcis-data-training` |
| Demo | skill `rcis-jalankan-dan-test` |

## Sikap kerja
- Rancangan yang bertanda "Keputusan user" belum diputuskan. Tawarkan pilihan dengan rekomendasi, jangan langsung membangun.
- Fitur dapur: fokus ke meja saji (pass). Status pesanan per pelanggan (D7/D8) adalah tugas POS/KDS, bukan kamera.
- RCIS tidak menggantikan POS atau manajer. RCIS mencatat kejadian fisik dan mengirim alert.
- Angka baru di laporan: sebut jumlah sampel dan interval Wilson 95% (skill `rcis-uji-akurasi`). Referensi baru: cek DOI-nya dulu, beri tanda ✓/○ seperti di `LANDASAN_TEORI.md`.
