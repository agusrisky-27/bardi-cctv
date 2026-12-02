---
name: rcis-jalankan-dan-test
description: >-
  Use this skill when running, testing, or changing RCIS code: Python engine tests, Laravel dashboard tests, the
  3-CCTV demo, the dashboard, the Telegram bot, database migrations, or checking laptop heat before heavy work.
---

# Menjalankan dan menguji RCIS

## Test (wajib setelah mengubah kode)
```bash
PYTHONPATH=src .venv/bin/python -m pytest -p no:cacheprovider -o addopts="" -q     # Python (Windows: .venv\Scripts\python)
cd dashboard && php artisan test                                                  # Laravel (SQLite memori)
```
- Logika baru yang tidak sepele: tulis test dulu, lihat gagal, baru kode (TDD). Laporkan jumlah lulus dari output, bukan perkiraan.
- Test tidak boleh menulis ke MySQL `rcis` asli, `data/backups/`, `data/alerts/`, `data/exports/` (pakai `tests/memdb.py`).

## Demo
- Mac: `RCIS_DEMO_KEEP=1 bash scripts/uji.sh demo` (database `rcis_demo`; tanpa `RCIS_DEMO_KEEP` data demo dikosongkan).
- Windows/Linux: `python scripts/demo.py` (lihat `rancangan_ide/MULAI_DI_LAPTOP_BARU.md`).
- Kamera asli: `bash scripts/uji.sh` (database `rcis` ASLI).
- JANGAN menjalankan `uji.sh`, `demo.py`, atau `bersihkan.sh` saat user mungkin sedang demo: semuanya mematikan/mengosongkan demo yang berjalan. Tanya dulu.

## Database
Ubah skema = 3 tempat sekaligus: migrasi baru `dashboard/database/migrations/`, `dashboard/database/rcis.sql`, `tests/memdb.py`. Backup dulu (`mysqldump`, password lewat env `MYSQL_PWD`). Uji nyata memakai MariaDB sementara port 3307 (perintah di `CLAUDE.md`).

## Panas laptop (MacBook Air M4 tanpa kipas)
- Sebelum kerja berat (demo, inferensi banyak frame): `pmset -g therm; uptime`. Jalankan dengan `taskpolicy -b` (inti hemat daya).
- Mulai hangat: kurangi beban 2x (paralelisme, `--stride`); masih hangat: 3x; muncul peringatan termal: hentikan, istirahat 5 menit.
- Jangan menjalankan demo/test berulang kalau user hanya bertanya.

## Setelah selesai
Commit kecil per perubahan (pesan jelas, tanpa melewati hook); push hanya kalau user minta. Catat di `DOKUMENTATION.md`; kalau status besar berubah, perbarui `rancangan_ide/STATUS_PROJECT.md`.
