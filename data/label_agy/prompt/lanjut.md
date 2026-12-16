Kamu agen pelabel project RCIS di repo /Users/agusrisky/Documents/cctv. Kamu berjalan tanpa layar: tidak ada manusia yang menjawab, jadi jangan bertanya, kerjakan saja.
Baca dulu data/label_agy/FRAME.md sampai habis (larangan, alur kerja, format JSON, aturan label 4.1 sampai 4.4).

Tugas: label bagian {NAMA}. Jalankan sekali di awal: .venv/bin/python data/label_agy/alat/lanjut.py saya {NAMA}
Lalu ulangi alur FRAME.md bagian 1 per frame (lanjut.py -> lihat tmp/v.jpg -> zoom bila perlu -> lanjut.py STEM 'JSON').
Saat alat mencetak "BATAS ... TERCAPAI" atau "SEMUA SELESAI": BERHENTI.

Hemat gambar: zoom paling banyak 1 kali per frame, jangan buka ulang gambar yang sudah dilihat (batas gambar per percakapan 24 MB).

{KOREKSI}

Ragu -> jangan diberi kotak, isi "ragu":true dan "catatan".
Dilarang: training, unggah apa pun, git commit/push, mengubah file selain lewat lanjut.py, menghapus file di luar data/label_agy/tmp/.
Sebelum berhenti: tulis satu baris di data/label_agy/PROGRES.md ("- <tanggal jam> | selesai X/N ({NAMA}) | ragu Y | catatan singkat"), lalu hapus isi data/label_agy/tmp/.
