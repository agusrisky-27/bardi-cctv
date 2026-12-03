# Data training dan video uji

Dicek 20 November 2026. Dataset dicek lewat API Roboflow/Kaggle (jumlah gambar, kelas, lisensi) dan dengan melihat 3 contoh gambar per dataset. Video YouTube dicek dari 3 frame (25%, 50%, 75% durasi) supaya ketahuan ada kotak tracking/overlay atau tidak.

Daftar dataset lama (meja, piring, api) ada di `NOTULEN.md` bagian 8. File ini menambah data untuk usia dan parkiran, plus video mentah untuk menguji kode kita.

---

## 1. Model yang siap di-training

### 1.1 Kelompok usia (R28): `colab/train_age_classifier.ipynb` (+ `_kaggle`)

Hasil: `age_classifier.pt`, kelas `anak`, `dewasa`, `lansia`. Model melihat potongan badan orang, bukan wajah.

1. PA-100K lengkap, Kaggle [yuulind/pa-100k](https://www.kaggle.com/datasets/yuulind/pa-100k)
   1. 100 ribu potongan orang dari 598 CCTV luar ruangan, 457 MB.
   2. Label usia: `AgeLess18`, `Age18-60`, `AgeOver60`.
   3. Lisensi: CC BY 4.0 menurut pengunggah Kaggle. Halaman lomba UPAR menyebut "hanya untuk riset". **Cek ulang sebelum produk dijual.**
   4. Dewasa ±97% data, jadi notebook membatasi dewasa 8000 gambar train.
2. children-detector, Roboflow [cctv-hy5xv/children-detector](https://universe.roboflow.com/cctv-hy5xv/children-detector)
   1. 973 gambar CCTV halaman TK, CC BY 4.0.
   2. `child` 9747, `adult` 2076, `elderly` 19.
   3. Menambah contoh anak dari sudut CCTV. Kotak orang dipotong otomatis di notebook.

Batas: data publik tidak membedakan "muda" dan "dewasa" (keduanya 18–60 tahun). Kelas "muda" perlu label sendiri dari video restoran.

Hasil training pertama (20 Nov, test 1629 gambar): accuracy 0,743, F1 macro 0,567. Anak F1 0,748, dewasa 0,821, lansia F1 0,132 (recall 7%). Lansia hampir tidak pernah tertebak: data lansia hanya 1127 gambar train. Model dipasang di `models/age_classifier.pt`, belum dipakai mesin.

Catatan lama: struktur `annotation.mat` diambil dari format resmi HydraPlus-Net; kalau beda, cell 6 akan menampilkan daftar atribut dan berhenti.

### 1.2 Kendaraan parkiran (P1–P3): `colab/train_kitchen_and_table_state.ipynb`, `MODEL = "parkir"`

Hasil: `vehicle_detector.pt`, kelas `motor`, `mobil`, `truk`.

Kenapa perlu training: YOLO bawaan diuji di 6 gambar CCTV (20 Nov). Motor yang parkir rapat hanya 0–1 dari 3–5 yang terdeteksi. Motor yang lewat juga terlewat, dan mobil dilihat dari atas dibaca "truck".

1. motorcycle_parking_lot, Roboflow [universitas-gadjah-mada-uiyyk/motorcycle_parking_lot](https://universe.roboflow.com/universitas-gadjah-mada-uiyyk/motorcycle_parking_lot)
   1. 742 gambar CCTV parkiran motor di Indonesia, CC BY 4.0.
   2. `motorcycle` 9155.
2. cctv-kendaraan, Roboflow [elfdoc/cctv-kendaraan](https://universe.roboflow.com/elfdoc/cctv-kendaraan)
   1. 760 gambar CCTV jalan Dishub (Indonesia), CC BY 4.0.
   2. `motor` 2293, `mobil` 1028, `truk` 324, `pemadam` 267, `ambulance` 164. Ambulans dihitung mobil, pemadam dihitung truk.
3. roadside-parking, Roboflow [sibiproject/roadside-parking-o82b1](https://universe.roboflow.com/sibiproject/roadside-parking-o82b1)
   1. 1657 gambar CCTV slot parkir dari atas, CC BY 4.0.
   2. `car` 2343, `motorcycle` 604.

Catatan: tiap dataset berisi frame dari sedikit kamera, jadi angka validasi akan terlihat lebih bagus dari aslinya. Ukur ulang di video parkiran sungguhan.

Hasil training pertama (20 Nov, Kaggle): validasi P 0,926, R 0,930, mAP50 0,969. Dipasang di `models/vehicle_detector.pt`, belum dipakai mesin.

Uji di gambar yang tidak ikut training (motor yang terdeteksi dari jumlah motor sebenarnya):

1. CCTV jalan dari atas (`cctv-bandung`, 32 gambar, 77 motor): YOLO bawaan 26, model kita 38 (conf 0,35). Dengan conf 0,2 dan ukuran 960: bawaan 42, model kita 57. **Model kita lebih baik.**
2. Kamera gerbang parkir dari dekat (`license-plate-parking-area`, 33 gambar, 24 motor): YOLO bawaan 11, model kita 1. Dengan conf 0,2 dan 960: bawaan 16, model kita 9. **Model kita lebih buruk:** data training tidak punya sudut dekat seperti ini.
3. Kesimpulan: pakai model ini untuk kamera parkiran yang dipasang tinggi melihat ke bawah (sesuai `RANCANGAN.md` bagian 10). Untuk sudut gerbang perlu tambahan foto dari sudut itu. Pakai conf ±0,2 dan ukuran 960 untuk motor.

### 1.3 Detektor orang khusus CCTV (hitung pengunjung): `MODEL = "orang"`

Hasil: `person_detector.pt`, satu kelas `person` (tamu, pelayan, staf digabung).

Kenapa perlu: di `uji_12` (21 Nov) tamu yang duduk di area gelap diberi skor 0,05–0,15 oleh YOLO bawaan (COCO), jadi tidak terhitung. Data:

1. AI Smart Restaurant Surveillance (`visionspace-adnsg/ai-smart-restaurant-surveillance-veh3i`): 3000 gambar CCTV restoran dari atas, CC BY 4.0. `customer` 42631, `person` 5788, `waiter` 4643, `staff` 2492.
2. restaurant-surveillance (`restsurv/restaurant-surveillance`): 101 gambar CCTV restoran, CC BY 4.0, `human` 1613.

Catatan: dataset 1 dari satu kamera, jadi skor validasi terlalu bagus. Ukur ulang di `uji_12` dan `uji_05`. Setelah training: ekspor ke CoreML (perintah di `CLAUDE.md`), lalu isi `detection.model_path: models/person_detector.mlpackage` di `configs/detection.yaml`. CCTV parkiran tetap memakai YOLO bawaan.

### 1.4 Yang sudah ada sebelumnya

1. Meja kotor/bersih/terisi: `MODEL = "meja"` (sudah di-training, lemah di kamera kita).
2. Piring meja saji dapur: `MODEL = "dapur"`. Tidak ada dataset baru yang cocok (lihat bagian 2).
3. Gender: `colab/train_gender_classifier.ipynb` (sudah di-training, 81%).

### 1.5 Kandidat baru (21 Nov, dari pencarian web; isi dan label belum dicek)

1. Lansia untuk model usia (F1 lansia 0,132): [PETA](https://mmlab.ie.cuhk.edu.hk/projects/PETA.html), 19.000 gambar orang dari kamera jauh, 61 atribut. Seingat saya ada atribut usia di atas 60 tahun (`personalLarger60`), tapi belum dicek di file anotasinya. Lisensi: hanya untuk riset, tidak boleh dipakai komersial. Boleh untuk magang; jangan dipakai kalau sistem dijual.
2. Piring untuk D3/D4 (meja saji dapur): [restuarant_item_detection](https://universe.roboflow.com/dineflowmonitor/restuarant_item_detection-nzq7x) (DineFlowMonitor, CC BY 4.0, 2025). Sebelum dipakai, cek sudut gambarnya mirip CCTV atau tidak, dan apa saja nama kelasnya.
3. Sampai model dapur ada, mesin memakai kelas `plate_food` dari detektor restoran (`models/restaurant_detector.*`). Begitu `models/kitchen_detector.pt` ditaruh, mesin otomatis memakainya untuk CCTV dapur (`models.kitchen_path`).

---

## 2. Dataset yang dicek dan ditolak (20 Nov)

1. Piring/makanan: [yolofoodv2_plate](https://universe.roboflow.com/food-recognition/yolofoodv2_plate), [food-tray-detection](https://universe.roboflow.com/georges-workspace/food-tray-detection), [plate_food](https://universe.roboflow.com/subhash-pathirana-cdryb/plate_food), [kitchen-detection](https://universe.roboflow.com/leastolives-workspace/kitchen-detection-scbll): semuanya foto dekat atau foto produk, bukan sudut CCTV. Piring di meja saji tetap harus direkam sendiri.
2. Usia: [child-adult-detection](https://universe.roboflow.com/worktest-qs9lv/child-adult-detection) (foto keluarga dan selfie), [human-gender-and-age-detection](https://universe.roboflow.com/university-of-california-los-angeles-rhgl4/human-gender-and-age-detection) (600 foto jalan, lansia dan anak sangat sedikit).
3. Kendaraan: [cctv-curation-dataset-1](https://universe.roboflow.com/master-final-dataset-curation-v1b/cctv-curation-dataset-1) (bercampur foto lama hitam-putih), [motorcycles_parking](https://universe.roboflow.com/tony-cs-workspace/motorcycles_parking) (label slot parkir, bukan motor), [cctv-bandung](https://universe.roboflow.com/university-of-indonesia-rozsb/cctv-bandung-8i3gy) (32 gambar), [license-plate-parking-area](https://universe.roboflow.com/airlangga-team/license-plate-parking-area) (33 gambar).
4. Ruang makan: [restaurant-service-optimiser](https://universe.roboflow.com/ziyadmabrouk/restaurant-service-optimiser) (foto stok kursi). [restaurant-surveillance](https://universe.roboflow.com/restsurv/restaurant-surveillance) adalah CCTV restoran asli (101 gambar), tapi hanya berlabel `human`. Bisa di-fork lalu diberi label meja sendiri untuk memperbaiki model meja.

### 2.1 Kandidat bagus, belum masuk notebook

1. AI Smart Restaurant Surveillance, Roboflow [visionspace-adnsg/ai-smart-restaurant-surveillance-veh3i](https://universe.roboflow.com/visionspace-adnsg/ai-smart-restaurant-surveillance-veh3i)
   1. 3000 gambar CCTV restoran asli dari atas, CC BY 4.0, 6 versi.
   2. `customer` 42631, `food` 14065, `person` 5788, `waiter` 4643, `menu_card` 4091, `staff` 2492, `takeaway_bag` 1086, `finished_food` 889, `cleaning_item` 209.
   3. Kelemahan: semua frame dari satu kamera ("Camera 01"), dan meja tidak dilabeli. Kalau langsung digabung ke model restoran, kelas `table` rusak (alasan yang sama dataset Ramada ditolak).
   4. Cara pakai: fork ke workspace kita, tambah label meja (meja tidak berpindah, jadi cukup sebagian frame), baru gabungkan. `finished_food` berguna untuk R14 (meja belum dibersihkan).
   5. Versi yang bisa diunduh: 1, 2, 7, 8, 9, 10. Versi terbaru (10) berisi 5244 gambar (sudah termasuk augmentasi). Unduh di notebook dengan `("visionspace-adnsg", "ai-smart-restaurant-surveillance-veh3i", None)` di `DATASETS`.
   6. Tidak ada model terlatih (`best.pt`) di versi mana pun (dicek lewat API 20 Nov). Harus di-training sendiri.
   7. Bisa juga dipakai untuk: pelayan vs pegawai (`waiter`, `staff`), tamu (`customer`), bungkus dibawa pulang (`takeaway_bag`).

### 2.2 Data berbayar

1. Nexdata (merek internasional Datatang): harga mulai US$5.000 per pembelian, bisa pesan rekaman khusus. Katalognya tidak punya CCTV dapur atau ruang makan restoran (dicek 20 Nov). Terlalu mahal untuk tahap ini.
2. Claru: video restoran dari kamera di kepala pegawai, bukan CCTV. Tidak cocok.
3. Kesimpulan: belum ada penjual data CCTV restoran yang pas. Jalan termurah tetap merekam di restoran klien lalu memberi label sendiri di Roboflow (paket gratis cukup untuk ratusan gambar).

---

## 3. Video YouTube untuk menguji kode kita

Semua di bawah ini rekaman CCTV mentah: tidak ada kotak deteksi atau tracking. Yang menggambar kotak nanti mesin kita. Hanya untuk simulasi internal (aturan `NOTULEN.md` bagian 3).

### 3.1 Ruang makan

1. [Jane at the Marketplace, FULL RAW](https://www.youtube.com/watch?v=FsKal7K2zJY), 9 menit 54 detik
   1. CCTV dari atas, restoran ramai, banyak meja. Paling cocok untuk menguji hitung pengunjung, meja, lama duduk.
   2. Ada logo stasiun TV kecil di pojok kiri bawah dan tulisan "ENTRANCE".
2. [IP Dome CCTV (Restaurant View)](https://www.youtube.com/watch?v=DBl7MmHlQK0), 49 detik
   1. Dari atas: counter, etalase, dan sebagian meja.
3. [CCTV footage of Bar Entrance](https://www.youtube.com/watch?v=IEhYtbHmX8Y), 1 menit 4 detik
   1. Pintu masuk bar. Untuk menguji hitung masuk/keluar pintu.

### 3.2 Dapur

1. [IP Bullet CCTV (Kitchen View)](https://www.youtube.com/watch?v=nQht56i2Xkg), 1 menit 53 detik
   1. Dapur restoran asli, 2–3 pegawai, kompor dan panci. Untuk D1 (pegawai di dapur) dan D2 (dapur kosong).
2. [Hikvision 2MP di kafe](https://www.youtube.com/watch?v=la4knfQAVQQ), 35 detik
   1. Counter/bar kafe, 2 pegawai. Ada logo toko di pojok kanan atas.

### 3.3 Parkiran

1. [4MP IP Camera Sample](https://www.youtube.com/watch?v=juF37YxR7kg), 1 menit 16 detik
   1. Halaman parkir kantor, truk dan mobil bergerak. **Tidak ada motor.** Cadangan saja.

Video parkir motor mentah belum ketemu: semua hasil pencarian adalah berita (ada penyiar, teks, lingkaran merah). Saran: rekam sendiri 30 menit pakai HP di tripod dari tempat tinggi, di parkiran motor minimarket atau kampus. Gratis dan paling mirip kondisi asli.

### 3.4 Ditolak

1. [2 jam 43 menit restoran Cina](https://www.youtube.com/watch?v=uw4ZEJuj54U): rekaman VHS hitam-putih, banyak noise dan layar biru.
2. [Pepper Grill](https://www.youtube.com/watch?v=oi1ohiysZdw), [perkelahian warung makan](https://www.youtube.com/watch?v=7C8FeJbaBBQ), video parkir motor dari [BeritaSatu](https://www.youtube.com/watch?v=IZiO_IiPrXA), [Suara](https://www.youtube.com/watch?v=o_7WqjV4KY8), [Banten TV](https://www.youtube.com/watch?v=1ULPka2sUi4), [Kompas TV](https://www.youtube.com/watch?v=ZxVev__voAc): potongan berita dengan teks dan penyiar.
3. [Panci dapur industri](https://www.youtube.com/watch?v=D3Z3BcCR9HE): video tegak 10 detik, sisi kiri-kanan diburamkan.
4. [Dapur rumah](https://www.youtube.com/watch?v=w7QPcndTUWU): bukan dapur restoran.
5. [Parkiran PTZ](https://www.youtube.com/watch?v=U7HRKjlXK-Y) (kamera berpindah dan zoom), [parkiran fisheye](https://www.youtube.com/watch?v=_0c8czMqCSk) (gambar melengkung, hampir tidak ada kendaraan lewat).

### 3.5 Sudah diunduh (20 Nov) dan dipakai `bash scripts/uji.sh demo`

> **Ruang makan: hanya rekaman asli Baba Bistro** (keputusan user 2026-11-24; video ruang makan internet `uji_05`, `uji_06`, `uji_12` dihapus). Video ruang makan di bawah hanya catatan sejarah; jangan diunduh lagi.

1. `data/videos/uji_12_jane_restoran.mp4`: ruang makan (FsKal7K2zJY), 9,9 menit, 720p. Diuji: 8 meja dikenali.
2. `data/videos/uji_13_dapur_restoran.mp4`: dapur (nQht56i2Xkg), 1,9 menit, 720p.
3. `data/videos/uji_15_parkir_motor.mp4`: CCTV parkiran motor (QLbkyDCyPEE, Hendri channel), 28 menit, 360p. Rekaman mentah, motor datang dan pergi.
4. `uji_14_parkir_kantor.mp4` dihapus 2026-11-21 (tanpa motor).

Video hanya untuk uji internal, tidak masuk git (`data/videos` diabaikan git).

### 3.6 Cara mengunduh dan menguji

```bash
brew install yt-dlp ffmpeg
yt-dlp -f "bv*[height<=720][ext=mp4]+ba[ext=m4a]/b[height<=720]" -o "data/videos/uji_12_jane_restoran.mp4" "https://www.youtube.com/watch?v=FsKal7K2zJY"
bash scripts/uji.sh video data/videos/uji_12_jane_restoran.mp4
```

Ganti link dan nama file untuk video lain. Pakai nomor `uji_12` dan seterusnya (nomor sampai `uji_11` sudah terpakai).
