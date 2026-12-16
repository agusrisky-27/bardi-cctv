# FRAME.md — tugas agen pelabel frame RCIS

**Pembagian (740 frame, 185 per orang):** Risky, Ryan, Atha, Fajar. Daftar frame tiap orang ada di `data/label_agy/bagian_<nama>.txt`. Kerjakan **hanya bagianmu**.

**Langkah pertama (sekali):** user menyebut namanya di prompt. Simpan nama itu: `.venv/bin/python data/label_agy/alat/lanjut.py saya <nama>` (nama: `risky`, `ryan`, `atha`, `fajar`). Lalu cek baris pertama keluaran `lanjut.py`: harus `<nama>: selesai X/185`.

**Hasil kerja** tersimpan otomatis di folder `frame/` di akar repo `cctv` (sejajar `src/`, `data/`):
- `frame_<nama>.jsonl`: semua keputusan label (satu baris per frame);
- `progres_<nama>.txt`: angka selesai terakhir.

Folder `frame/` tidak pernah masuk git (sudah di `.gitignore`). Setelah bagianmu selesai, user mengunggah isi folder `frame/` secara manual ke link Drive yang diberikan Risky.

**Sebelum mulai:** baca bagian "Proteksi SSD" di `AGY.md` (cari dengan grep, baca bagian itu saja) dan patuhi. Cek `df -h /System/Volumes/Data | tail -1` bersama cek panas tiap 25 frame.

Baca file ini sampai habis sebelum mulai. Ini satu-satunya instruksi yang kamu perlukan; jangan baca file lain di repo kecuali yang disebut di sini.

## 0. Larangan (wajib)

| Larangan | Alasan |
|---|---|
| Jangan ubah/hapus `data/label_cek/keputusan.jsonl` | 209 frame hasil cek Claude, sudah disetujui user |
| Jangan training, jangan unggah ke Roboflow, jangan `git add/commit/push` | Repo GitHub publik; frame berisi tamu restoran |
| Jangan salin frame/potongan orang ke luar `data/label_agy/tmp/` | Privasi tamu |
| Jangan buka `.env` | Rahasia |
| Jangan ubah kode di `src/`, `scripts/`, `data/label_agy/alat/` | Di luar tugas |
| Jangan menebak. Ragu → jangan diberi kotak + `"ragu": true` | Label salah lebih merusak daripada label kosong |

Mac tanpa kipas: setiap 25 frame jalankan `pmset -g therm` (di Windows lewati). Bila ada "warning level" selain "No ... recorded" → berhenti 5 menit, catat di PROGRES.md.

**Batas percakapan:** setiap 35 frame dalam satu percakapan, tulis baris progres lalu BERHENTI dan minta user membuka percakapan baru (gambar menumpuk; di atas ~24 MB agen error "inline media budget exceeded"). Label yang sudah disimpan tidak hilang.

## 1. Alur kerja (ulang per frame)

1. `.venv/bin/python data/label_agy/alat/lanjut.py` → menampilkan nama frame + daftar kandidat, gambar di `data/label_agy/tmp/v.jpg`.
2. Lihat `data/label_agy/tmp/v.jpg`. Bila ada yang kecil/ragu, perbesar:
   `.venv/bin/python data/label_agy/alat/zoom.py CAM STEM x1,y1,x2,y2,f [x1,y1,x2,y2,f ...]` → `tmp/z1.jpg`, `z2.jpg`, ...
3. Simpan keputusan sekaligus buka frame berikut:
   `.venv/bin/python data/label_agy/alat/lanjut.py STEM '{"drop":[..],"W":[..],"P":[..],"add":[..],"ragu":false}'`
4. Ulangi sampai tercetak `SEMUA SELESAI`.

Progres tersimpan otomatis tiap simpan (`frame/frame_<nama>.jsonl` + `frame/progres_<nama>.txt`; nama dari `data/label_agy/SAYA.txt`). Bila sesi putus/limit, cukup jalankan langkah 1 lagi: alat otomatis lanjut dari frame yang belum diputuskan.

**Windows:** ganti `.venv/bin/python` dengan `.venv\Scripts\python` dan jalankan di PowerShell (tanda kutip tunggal `'...'` untuk JSON tetap sama).

## 2. Arti gambar `v.jpg` dan daftar kandidat

Koordinat semua dalam skala gambar 1600×900. Kode kandidat: `<id><sumber><kelas>`, mis. `12rwai`, `30ccup`.

| Sumber | Arti | Aturan bawaan |
|---|---|---|
| `r` (kotak tebal) | label lama di Roboflow | **dipakai** kecuali id-nya ditulis di `drop` |
| `o` | usulan model orang | **dibuang** kecuali id-nya ditulis di `W` |
| `c`, `w` | usulan model benda (cup/bottle/bowl/plate/wine) | **dibuang** kecuali id-nya ditulis di `P` |

Kotak meja (`table`, sumber `r`) tidak ditampilkan di daftar dan tidak perlu diubah.

## 3. Format JSON keputusan

| Kunci | Isi |
|---|---|
| `drop` | id kandidat `r` yang salah (dibuang) |
| `W` | id kandidat yang **pelayan/staf** |
| `P` | id kandidat yang **makanan/minuman** (plate_food) |
| `T` | id kandidat meja (jarang dipakai) |
| `add` | kotak baru yang tidak ada kandidatnya: `["W"|"P"|"T", x1, y1, x2, y2]` skala 1600×900 |
| `ragu` | `true` bila ada orang/benda yang tidak yakin (frame akan dicek manusia) |
| `catatan` | opsional, teks singkat alasan ragu |
| `buang` | diisi Claude saja: `true` = frame tidak dipakai training (mis. lensa tertutup). Daftar di `data/label_agy/buang.txt`. Skrip ekspor training wajib melewatinya |

Contoh nyata (A5, 6 Juli 19:25):
`'{"drop":[],"W":[9,10,11,12],"P":[24,30],"add":[["P",807,272,864,303]],"ragu":false}'`
artinya kandidat 9–12 pelayan, 24 dan 30 makanan/minuman, ditambah satu kotak nampan minuman yang dibawa pelayan.

Kotak `r` yang **benar** cukup dibiarkan (tidak ditulis di mana pun). Kotak `r` yang **kelasnya salah** (mis. label lama "waiter" padahal tamu): tulis di `drop`.

## 4. Aturan label (PALING PENTING)

### 4.1 Pelayan / staf → `W`
- **Semua** staf wajib diberi kotak, termasuk barista/bartender di balik bar, kasir di POS, staf di pintu dapur, staf yang setengah tertutup (≤ ~50% tertutup boleh kotak sebagian).
- Kotak = seluruh badan yang terlihat (kepala sampai kaki).
- Ciri staf Baba Bistro (kamera A5/A16):
  - polo putih kerah biru + celemek gelap / jeans / celana navy lebar; sebagian bertopi;
  - barista polo biru;
  - pria di bar: kemeja putih, celemek gelap, suspender;
  - kaos putih bertulisan "EVERY DAY IS A CELEBRATION of life" dengan list biru;
  - siapa pun **di balik meja bar/POS** atau keluar-masuk pintu dapur dengan celemek = staf.
- Social Monkey (kamera SM_*): staf sering berbaju gelap/hitam dengan celemek; tetap pakai petunjuk posisi (di balik bar, membawa nampan/piring, membersihkan meja, berdiri di POS). Jam di gambar SM 7 jam di belakang jam asli (abaikan saja).
- Petunjuk kuat staf: membawa nampan/piring/gelas kosong, membersihkan meja, mencatat pesanan sambil berdiri di samping meja tamu.

### 4.2 Tamu → TIDAK diberi kotak
- Model tidak punya kelas tamu. Orang yang duduk makan, berjalan masuk/keluar dengan tas, menunggu di kasir untuk bayar = tamu → biarkan tanpa kotak, dan bila ada kotak `r` "waiter" di tamu → `drop`.
- Orang buram/jauh/membelakangi yang tidak jelas staf atau tamu → jangan diberi kotak, `"ragu": true`, isi `catatan`.

### 4.3 Makanan & minuman → `P` (plate_food)
**Masuk P:** piring/mangkuk berisi makanan atau sisa makanan, papan pizza, gelas/cangkir/kaleng/botol minuman di meja tamu, minuman yang dipegang tamu (kopi, gelas), piring/gelas/nampan berisi minuman yang **dibawa pelayan**, piring kotor bersisa makanan.

**BUKAN P (sering salah!):**
| Benda | Ciri |
|---|---|
| vas putih / vas botol putih | di tengah tiap meja, berisi tanaman/tangkai |
| vas kaca bening berisi tangkai | mirip botol air — lihat ada batang tanaman keluar |
| lilin / gelas lilin putih kecil | pendek, putih |
| pot tanaman | di pinggir bar |
| kotak/nampan tagihan kayu, map menu, buku menu terbuka | datar, persegi |
| tisu / serbet / tumpukan tisu kusut | putih tak beraturan |
| HP, struk/kertas, tangan/lengan | |
| tumpukan piring/gelas bersih di meja bar, botol di rak bar | bukan di meja tamu |
| kelapa utuh (stok/hiasan) di meja bar Social Monkey | bulat hijau/krem, bertumpuk dekat vas bulu merak; kotak `r` di situ → `drop` |

Ragu apakah gelas berisi minuman atau vas → perbesar dengan `zoom.py`. Tetap ragu → jangan diberi kotak.

Kotak P mengikuti benda (gelas sendiri, piring sendiri), bukan satu kotak besar untuk seluruh meja.

**Jangan sampai terlewat:** periksa SETIAP meja yang ada tamunya, termasuk meja jauh/kecil di belakang. Gelas atau minuman yang tidak punya kandidat tetap wajib ditambah lewat `add`. Kesalahan paling sering sejauh ini: gelas koktail/es dan gelas di meja jauh tidak diberi kotak.

### 4.4 Meja → `T` (tambahan 16 Des)
Label lama Roboflow tidak memberi kotak ke meja jauh. Akibatnya model belajar meja itu "bukan meja". Aturan:
- Setiap meja yang permukaannya terlihat (ada tamu atau kosong) diberi kotak `T` lewat `add`, termasuk meja jauh. Kotak = permukaan meja saja, seperti kotak biru yang sudah ada.
- Meja tertutup orang lebih dari separuh atau terlalu gelap untuk ditentukan tepinya → jangan diberi kotak.
- **A5 (kamera ch05, "Floor2-Stair")**: wajib cek dua daerah: (1) ruang belakang yang terlihat lewat lengkungan pintu (kira-kira x 900–1230, y 80–340), (2) lorong kanan berlampu gantung di balik pilar (kira-kira x 1290–1600, y 80–650). Meja panjang di lorong biasanya dipakai tamu. Posisi tetap (skala 1600×900, sesuaikan ke tepi yang terlihat): ruang belakang 985,188,1058,218 dan 964,205,1045,244; lorong dekat 1378,296,1468,410; lorong jauh 1344,224,1405,296.
- **A16 (kamera ch16, "Floor2-Back")**: meja panjang di pinggir balkon kanan (tempat tamu duduk menghadap taman) = T, posisi tetap 1068,285,1599,575.
- **Social Monkey ch01 ("Office")**: meja di tepi kanan bawah 1375,835,1530,900 = T. **ch12 ("Nikkei In")**: dua meja kecil di kiri 155,484,320,584 dan 40,634,195,794 = T.
- Setelah label selesai, Claude menjalankan `data/label_agy/alat/meja_tetap.py NAMA` untuk menambah meja posisi tetap yang masih terlewat.
- Makanan/minuman di meja-meja itu ikut diberi `P` bila terlihat jelas (perbesar dengan `zoom.py`).

### 4.5 Tugas tambahan: lengkapi meja A5 (`tambah.py`, 62 frame Risky + Fajar)
Frame ini SUDAH dilabel. Jangan ubah label lama; hanya tambah yang kurang.
1. `.venv/bin/python data/label_agy/alat/tambah.py` → buka `data/label_agy/tmp/v.jpg`. Kotak berwarna = label sekarang (biru meja, hijau pelayan, ungu makanan). Kotak kuning tipis = daerah wajib cek.
2. Di dalam kotak kuning: cari meja tanpa kotak biru dan makanan/minuman tanpa kotak ungu (aturan 4.3 dan 4.4). Perbesar: `zoom.py A5_.. STEM x1,y1,x2,y2,2`.
3. Simpan: `.venv/bin/python data/label_agy/alat/tambah.py STEM '{"add":[["T",x1,y1,x2,y2],["P",...]],"ragu":false}'`. Tidak ada yang kurang → `'{"add":[]}'` (tetap wajib, supaya frame tercatat selesai).
4. Ulangi sampai `SEMUA SELESAI`. Kesalahan lain yang kelihatan di luar kotak kuning (meja/gelas terlewat) boleh ikut ditambah; kotak lama yang salah cukup ditulis di `catatan`.

## 5. Catatan laporan (wajib)

Tulis ke `data/label_agy/PROGRES.md` (tambah di bawah, jangan hapus isi lama):
- setiap 25 frame: satu baris `- <tanggal jam> | selesai X/N (angka dari lanjut.py) | ragu Y | catatan singkat`;
- sebelum berhenti (limit, panas, selesai): baris `BERHENTI di <CAM/STEM> karena <alasan>`;
- hal penting yang ditemukan, mis. "SM_11NOV_ch03: staf berbaju hitam sulit dibedakan", "kamera X banyak vas tertandai makanan".

## 6. Selesai

Saat `lanjut.py` mencetak `SEMUA SELESAI`: tulis ringkasan di PROGRES.md (jumlah frame, jumlah ragu, masalah terbanyak), hapus isi `data/label_agy/tmp/`, lalu berhenti dan ingatkan user: "Unggah isi folder `frame/` (akar repo) ke link Drive dari Risky." Jangan unggah sendiri, jangan kirim gambar frame. Claude akan memeriksa hasilnya.
