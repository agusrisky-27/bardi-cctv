---
name: rcis-lanjutan
description: >-
  Use this skill at the start of any RCIS session, or when the user asks "lanjut", "apa berikutnya", what to do next,
  about the kitchen CCTV 2 (dapur), moving kitchen data from a teammate, the POS integration, the role of the web
  dashboard vs Telegram, the Friday 4 Dec demo, or the internship report / landasan teori.
---

# Melanjutkan project RCIS

## Langkah pertama (hemat kuota)
1. Baca `AGY.md` saja (tugas berikutnya, urut prioritas). Itu cukup untuk mulai.
2. File lain dibaca **hanya bagian yang dibutuhkan tugas**: cari dulu dengan grep di `CLAUDE.md`, `rancangan_ide/STATUS_PROJECT.md`, atau `data/riwayat/ringkasan_agy.md` (ringkasan seluruh riwayat, hanya ada di Mac Risky), lalu baca baris yang relevan. Jangan baca file-file itu utuh, dan **jangan pernah membaca file riwayat `.jsonl` atau seluruh `data/riwayat/`** (2 Des 2026: satu sesi baca riwayat, 100 langkah, menghabiskan kuota mingguan).
3. Pilih tugas dari `AGY.md`. Kalau user meminta hal lain, kerjakan permintaan user.
4. Satu tugas = satu sesi. Setelah tugas selesai, sarankan user membuka sesi baru (bukan `agy -c`), karena isi sesi panjang ikut dikirim ulang setiap langkah.

## Peta dokumen
| Pertanyaan user | Baca |
|---|---|
| Dapur, fitur D1, D2, D11, D12, D13 | `rancangan_ide/FITUR.md`, `src/rcis/kitchen.py` |
| POS, gabung dengan CCTV | `~/Documents/RANCANGAN_RCIS/RANCANGAN_DAPUR_POS.md` bagian 2–3 (arsip di luar repo) |
| Fungsi web, Telegram | `rancangan_ide/PANDUAN_DASHBOARD.md` (Telegram bagian 5) |
| Teori, metode penelitian, daftar pustaka, laporan | `rancangan_ide/LANDASAN_TEORI.md` |
| Unggah data ke Roboflow | `rancangan_ide/UNGGAH_ROBOFLOW.md`, skill `rcis-data-training` |
| Demo | skill `rcis-jalankan-dan-test` |

## Sikap kerja
- Rancangan yang bertanda "Keputusan user" belum diputuskan. Tawarkan pilihan dengan rekomendasi, jangan langsung membangun.
- Fitur dapur: fokus ke meja saji (pass). Status pesanan per pelanggan (D7/D8) adalah tugas POS/KDS, bukan kamera.
- RCIS tidak menggantikan POS atau manajer. RCIS mencatat kejadian fisik dan mengirim alert.
- Angka baru di laporan: sebut jumlah sampel dan interval Wilson 95% (skill `rcis-uji-akurasi`). Referensi baru: cek DOI-nya dulu, beri tanda ✓/○ seperti di `LANDASAN_TEORI.md`.
