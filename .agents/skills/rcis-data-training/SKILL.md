---
name: rcis-data-training
description: >-
  Use this skill for any RCIS model-data work: collecting frames from CCTV video, uploading to Roboflow, labeling
  tables/plates/waiters, auditing labels, creating dataset versions, preparing or running Kaggle/Colab training
  notebooks, and installing/comparing a new model (best.pt, CoreML export). Also for kitchen, parking, age/gender models.
---

# Data dan training model RCIS

Alur: video CCTV -> frame -> Roboflow (privat) -> label -> AUDIT -> versi dataset -> notebook Kaggle (user) -> best.pt -> bandingkan dengan model lama -> pasang hanya kalau lebih baik.

## Aturan keras
- Training TIDAK PERNAH di laptop. Hanya notebook `training/*/*.ipynb` di Kaggle/Colab, dijalankan user.
- Rekaman Baba Bistro 12 Juli tidak pernah masuk training (data uji). Validasi restoran tetap Baba Bistro A5 15 Juli supaya model baru bisa dibandingkan.
- Frame/video berwajah hanya Roboflow privat / Drive privat / lokal (`data/`, gitignored). Kunci API hanya dari `.env` (`ROBOFLOW_API_KEY` workspace `riskynotrisk` untuk training, `ROBOFLOW_API_KEY_TIM` workspace tim `rcis`), tidak pernah dicetak.
- Sebelum mengunggah: cek `rancangan_ide/DATA.md` bagian 3 (yang sudah terunggah) supaya tidak dobel; tampilkan jumlah gambar dulu, tunggu persetujuan.

## 1. Ambil frame
- Klip DVR (`chNN_YYYYMMDDhhmmss.mp4`): `python scripts/sample_frames.py FOLDER --per-clip 2 [--prelabel]` -> `data/frames/<folder>/` (frame mirip dibuang, label awal dari model restoran).
- Klip pendek mode Event: 2 frame per klip; klip panjang: 1 frame per 60 dtk; maks ±500 per kamera.

## 2. Label
- Class model restoran: `table`, `plate_food`, `waiter` (nama class, bukan nomor: urutan model `waiter, table, plate_food` berbeda dengan dataset).
- Kamera diam: gambar SEMUA meja sekali di 1 frame acuan per kamera, salin ke semua frame kamera itu (lebih lengkap dari tebakan model).
- Piring dan pelayan: kandidat dari model (skor >= 0,15), potong kecil bernomor, cek manual satu per satu. Tamu yang mirip pelayan dibiarkan TANPA label (contoh negatif).

## 3. AUDIT sebelum membuat versi (wajib)
Label dari tebakan model melewatkan objek yang tidak pernah ditebak model -> dataset mengajari model mengabaikannya. 2 Des: v6 dibatalkan karena pelayan ±60% dan piring ±35% berlabel.
1. Gambar semua label di ±24 frame acak (semua kamera), hitung objek terlihat vs berlabel per class.
2. < ±80% -> cari yang terlewat dari sumber LAIN: orang dari YOLO COCO yang belum berlabel (baju seragam), piring skor 0,05–0,15 + `models/food_detector.pt`; cek manual; unggah dengan `overwrite=true`; audit ulang.

## 4. Roboflow
- API: unggah `POST https://api.roboflow.com/dataset/<project>/upload` (param `name`, `split`, `batch`), label `POST .../annotate/<image_id>` berisi VOC XML (`overwrite=true` untuk menimpa), cari id `POST https://api.roboflow.com/<ws>/<project>/search` (`in_dataset` true DAN false), versi `POST https://api.roboflow.com/<ws>/<project>/generate` dengan pengaturan sama: auto-orient, flip horizontal, brightness ±20%, 3 salinan. Statistik project telat ±1 menit.
- Setelah versi baru: kunci notebook `PIN = {"object-direction-4hzkg": N}` di `training/colab/train_restaurant_detector.ipynb` dan `_kaggle.ipynb`.

## 5. Training (user di Kaggle)
- Notebook: restoran `training/kaggle/train_restaurant_detector_kaggle.ipynb`; dapur/meja/parkir/orang `training/kaggle/train_kitchen_and_table_state_kaggle.ipynb` (`MODEL = "dapur" | "meja" | "parkir" | "orang"`); usia `train_age_classifier_kaggle.ipynb`; makanan `train_food_detector_kaggle.ipynb`.
- Kaggle: GPU on, Add-ons > Secrets: label `ROBOFLOW_API_KEY` (kunci workspace `riskynotrisk`), dicentang untuk notebook. Save Version (Run All). Cek log "versi N".
- Training sekali dan tegas (960 px, epoch sesuai notebook); jangan berputar v1->v2->v3 tanpa data baru.

## 6. Pasang model baru
1. `best.pt` -> simpan model lama ke `models/backup/<nama>_<tanggal>.*`.
2. Bandingkan dengan model lama di data uji yang sama (klip 12 Juli / frame A5 15 Jul): meja dikenali, piring per objek berlabel, pelayan vs tamu. Pakai skill `rcis-uji-akurasi`.
3. Pasang hanya kalau lebih baik. Mac: ekspor CoreML (perintah di `CLAUDE.md` bagian "Ekspor ulang CoreML", venv `/tmp/cml`). Windows: cukup `.pt`.
4. Catat hasil + angka di `DOKUMENTATION.md` dan `rancangan_ide/STATUS.md`.
