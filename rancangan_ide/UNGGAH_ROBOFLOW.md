# Unggah data CCTV baru ke Roboflow

Untuk rekan tim dan AI agent-nya (agy / Antigravity). Tugasnya: unggah rekaman CCTV baru dari SSD ke Roboflow, **tanpa mengunggah ulang data yang sudah ada di sana**. Label dan training dikerjakan nanti oleh Risky (label di Roboflow, training di Kaggle).

## 1. Yang SUDAH diunggah (jangan diunggah lagi)

Semua ini sudah ada di Roboflow `rcis/baba-bistro` (dan salinan di workspace pribadi Risky). Dicek dari frame lokal di Mac Risky, 2 Desember 2026.

| Folder di SSD | Kamera | Tanggal | Frame terunggah | Dipakai sebagai |
|---|---|---|---|---|
| `Floorutama_A5_04` | A5 Floor2-Stair (ruang bar) | 4 Juli 2026 | 203 | train |
| `Floor_utama_A5_05` | A5 | 5 Juli 2026 | 225 | train |
| `Floor_utama_A5_11` | A5 | 11 Juli 2026 | 207 | train |
| `Floor_utama_A5_1218` (hanya klip 18 Juli) | A5 | 18 Juli 2026 | 248 | train |
| `Floor_utama_A5_15` | A5 | 15 Juli 2026 | 166 | **valid** |
| `Floor_belakang_A16_11` | A16 Floor2-Back | 11 Juli 2026 | 231 | train |

Tambahan dari klip 11 Juli (A5 dan A16): 46 frame pelayan (versi 2) dan 104 frame piring/pelayan (versi 5).

**Social Monkey** (`rcis/social-monkey`, Private, diunggah agy 2 Des 2026, dicek lewat API Roboflow; semua ruang makan, tanpa dapur; izin pemilik: **sudah ada**):

| Folder di SSD | Channel | Kamera | Tanggal | Batch Roboflow | Gambar |
|---|---|---|---|---|---|
| `A1_A2_A14_07NOV` | ch01 | `Office` (bar + meja makan) | 7 Nov 2026 | `A1_07NOV` | 352 |
| `A1_A2_A14_07NOV` | ch02 | `Floor2` (ruang makan lantai 2) | 7 Nov 2026 | `A2_07NOV` | 213 |
| `A1_A2_A14_07NOV` | ch14 | `Entrance` (teras depan) | 7 Nov 2026 | `A14_07NOV` | 181 |
| `A3_07NOV` | ch03 | `Hubud Kantin` (teras luar) | 7 Nov 2026 | `A3_07NOV` | 353 |

Jam di nama file DVR Social Monkey tertulis 00–07, padahal gambar siang dan ramai: dugaan jam DVR UTC (asli ±08–15 WITA), belum dicek.

Aturannya:

- **Folder dan tanggal di tabel di atas: lewati seluruhnya.** Frame lain dari klip yang sama hampir kembar dengan yang sudah ada, jadi hanya menghabiskan kuota.
- **Rekaman 12 Juli (kamera mana pun): JANGAN diunggah.** Itu hari uji dan demo; kalau ikut training, hasil uji jadi tidak jujur. Folder `Floor_utama_A5_1218` berisi 12 dan 18 Juli: yang 12 Juli tetap dilewati, yang 18 Juli sudah terunggah.
- Klip DVR namanya `chNN_YYYYMMDDhhmmss.mp4`. Tanggal diambil dari nama file, misalnya `ch16_20260712...` = 12 Juli.

## 2. Yang BELUM diunggah (ini yang diunggah sekarang)

- Baba Bistro: tanggal atau kamera lain yang tidak ada di tabel di atas (misalnya A5 13, 14, 16, 17 Juli; A16 selain 11 Juli; kamera lain).
- CCTV dapur (semua): belum ada sama sekali.
- Social Monkey (Monkey Forest): batch 7 November 2026 (`A1`, `A2`, `A3`, `A14`) sudah diunggah ke `rcis/social-monkey` (izin pemilik: sudah ada). Kamera atau tanggal lain belum diunggah.

Nama file data baru bisa berbeda dari format DVR di atas. Ambil semua video (`.mp4`, `.avi`, `.mkv`, `.mov`) dan foto (`.jpg`, `.png`) di folder dan subfoldernya.

## 3. Tujuan di Roboflow

Workspace **`rcis`**. Semua project **Private** (wajah tamu terlihat). Jangan pernah Public atau ke Roboflow Universe.

| Data | Project | Kalau belum ada |
|---|---|---|
| Ruang makan Baba Bistro | `baba-bistro` | sudah ada |
| CCTV dapur | `dapur-cctv` | buat: Object Detection, Private |
| Social Monkey | `social-monkey` | sudah ada (`Private`) |

Nama project di URL bisa mendapat akhiran dari Roboflow (misalnya `dapur-cctv-abcde`). Pakai nama persis dari URL.

## 4. Cara unggah (untuk agy)

1. Kunci API: `ROBOFLOW_API_KEY_TIM` di `.env` (kunci workspace grup `rcis`: Roboflow, workspace rcis, Settings, API Keys, Private API Key; bukan kunci pribadi Risky). **Jangan menampilkan, menyalin ke file lain, atau meng-commit kunci ini.**
2. Workspace `rcis` = Core Plan (dicek 15 Des): 20 project, tanpa batas jumlah gambar, 10 kredit/bulan. Per 1 kredit: unggah 10.000 gambar, simpan 5.000 gambar per bulan, buat versi 20.000 gambar. Label Assist/Auto Label Roboflow juga memakai kredit, jadi tidak dipakai: pre-label dibuat model kita sendiri. Flex (tagihan otomatis saat kredit habis) menyala bawaan untuk paket berbayar; cek di pengaturan workspace.
3. Ambil frame dari **semua** klip 10 folder training (keputusan Risky 15 Des: semua data diunggah, tanpa terkecuali):
   `python scripts/sample_frames.py "<folder per kamera>" --every 30 --prelabel --out data/frames/<folder>_<chNN>`
   1 frame tiap 30 detik dari setiap klip, tiap titik dipilih yang paling tajam dari 3 frame, frame kembar dibuang. Folder berisi beberapa kamera (`ch05_`, `ch14_`, `ch16_`) dipisah per kamera dulu.
4. Foto: unggah apa adanya.
5. Satu batch per channel: `<folder>_<channel>`, misalnya `A5_06JUL_ch05`. Project yang sudah ada: `baba-bistro`, `social-monkey` (kelas `waiter`, `table`, `plate_food`).
6. Unggah dengan `PYTHONPATH=src python scripts/unggah_roboflow.py data/frames/<folder>_<chNN> --project baba-bistro --batch <folder>_<chNN> [--split valid]`. Kotak pre-label ikut sebagai usulan; gambar baru masuk dataset setelah dicek di Roboflow. Pisah train/valid **menurut hari** (satu hari penuh = valid), jangan acak.
7. Skrip mencatat file yang sudah terkirim di `data/unggahan_roboflow/<project>.txt` (gitignored). Kalau putus, jalankan lagi; hanya sisanya yang dikirim.
8. **Sebelum mengunggah: tampilkan jumlah gambar per channel + 3 contoh gambar per channel, lalu tunggu persetujuan.** Folder `A5 A14 A16_20JUL` = set uji, **tidak pernah** diunggah (skrip menolaknya).
9. **Restoran, project, dan kamera dapur ditanyakan ke user, jangan ditebak.** Izin pemilik Baba Bistro dan Social Monkey untuk Roboflow private sudah ada (dikonfirmasi Risky 15 Des).

## 5. Dilarang

- Video, frame, atau kunci ke git / GitHub / Google Drive publik.
- Project atau dataset Public.
- Mulai training. Training hanya lewat notebook `colab/` yang dijalankan Risky.

## 6. Laporan setelah selesai

Tulis di grup dan tambahkan ke tabel bagian 1 file ini (lalu commit + push file ini saja):

- project, nama batch, jumlah gambar, tanggal rekaman, nama kamera;
- untuk Social Monkey: izin pemilik sudah ada atau belum.
