# FRAME.md — tugas agen pelabel frame RCIS (tahap 1, 4 kelas, 17 Des 2026)

Untuk agen apa pun (agy/Antigravity, OpenCode, Claude Code, dll.). Syarat agen: **bisa menjalankan perintah terminal dan bisa MELIHAT gambar** (model vision). Model teks saja dilarang: labelnya buta.

**Pembagian (2.500 frame, ±625 per orang):** Risky, Ryan, Atha, Fajar. Daftar frame tiap orang: `data/label_agy/tahap1/bagian_<nama>.txt`, urut dari yang terpenting. Kerjakan **hanya bagianmu**. Isinya:
- ±440 frame **baru**: model sudah memberi kotak, kamu membetulkan dan melengkapi;
- ±185 frame **label tim lama** (tertulis "label tim lama" setelah nama frame): kotak sudah dicek manusia, cukup betulkan makanan/minuman dan tambah yang terlewat.

**Langkah pertama (sekali):** `.venv/bin/python data/label_agy/alat/lanjut.py saya <nama>` (nama: `risky`, `ryan`, `atha`, `fajar`). Baris pertama keluaran harus `<nama>: selesai X/625` (kurang lebih).

**Hasil kerja** tersimpan otomatis di folder `frame/` di akar repo `cctv`:
- `tahap1_<nama>.jsonl`: semua keputusan (satu baris per frame);
- `progres_tahap1_<nama>.txt`: angka selesai terakhir.

Folder `frame/` tidak pernah masuk git. Setelah selesai, user mengunggah `frame/tahap1_<nama>.jsonl` secara manual ke link Drive dari Risky.

Baca file ini sampai habis sebelum mulai. Ini satu-satunya instruksi yang kamu perlukan.

## 0. Larangan (wajib)

| Larangan | Alasan |
|---|---|
| Jangan ubah/hapus file label lama (`frame/frame_*.jsonl`, `data/label_cek/`) | Label tahap sebelumnya |
| Jangan training, jangan unggah ke mana pun, jangan `git add/commit/push` | Repo GitHub publik; frame berisi tamu restoran |
| Jangan salin frame/potongan orang ke luar `data/label_agy/tmp/` | Privasi tamu |
| Jangan buka `.env` | Rahasia |
| Jangan ubah kode di `src/`, `scripts/`, `data/label_agy/alat/` | Di luar tugas |
| Jangan menebak. Ragu → jangan diberi kotak + `"ragu": true` | Label salah lebih merusak daripada label kosong |

Mac tanpa kipas: setiap 25 frame jalankan `pmset -g therm` (Windows/Linux: lewati). Ada "warning level" selain "No ... recorded" → berhenti 5 menit.

**Batas gambar per percakapan:** setiap ±35 frame, tulis baris progres lalu BERHENTI dan mulai percakapan baru (gambar menumpuk; agen bisa error "media budget exceeded"). Label yang sudah disimpan tidak hilang; `lanjut.py` otomatis lanjut dari frame berikutnya.

## 1. Alur kerja (ulang per frame)

1. `.venv/bin/python data/label_agy/alat/lanjut.py` → nama frame + daftar kandidat, gambar di `data/label_agy/tmp/v.jpg`.
2. Lihat `data/label_agy/tmp/v.jpg`. Bila ada yang kecil/ragu, perbesar (paling banyak 1–2 kali per frame):
   `.venv/bin/python data/label_agy/alat/zoom.py CAM STEM x1,y1,x2,y2,f [x1,y1,x2,y2,f ...]` → `tmp/z1.jpg`, `z2.jpg`, ...
3. Simpan keputusan sekaligus buka frame berikut:
   `.venv/bin/python data/label_agy/alat/lanjut.py STEM '{"drop":[..],"W":[..],"M":[..],"N":[..],"add":[..],"ragu":false}'`
4. Ulangi sampai tercetak `SEMUA SELESAI` atau `BATAS ... TERCAPAI`.

**Windows:** ganti `.venv/bin/python` dengan `.venv\Scripts\python` (PowerShell, tanda kutip tunggal `'...'` untuk JSON tetap sama).

## 2. Arti gambar `v.jpg` dan daftar kandidat

Koordinat dalam skala gambar 1600×900. Kode kandidat: `<id><sumber><kelas 3 huruf>`, mis. `15rmak`, `29umin`, `40oper`.

| Sumber | Gambar | Arti | Aturan bawaan |
|---|---|---|---|
| `r` | kotak **tebal** | model yakin / label tim lama | **dipakai** kecuali id-nya ditulis di `drop` |
| `u` | kotak tipis | usulan model yang ragu | **dibuang** kecuali id-nya ditulis di `W`, `M`, atau `N` |
| `o` | kotak tipis hijau | orang (model orang) | **dibuang** kecuali id-nya ditulis di `W` (staf) |

Warna kelas: kuning = pelayan (`wai`), biru = makanan (`mak`), ungu = minuman (`min`), hijau = orang (`per`), merah tipis = meja (tidak tercetak di daftar).

**Kelas piring ditebak dari bentuk kotak** (lebar = makanan, tinggi = minuman), jadi sering salah. Periksa SETIAP kotak `mak`/`min`: bila kelasnya salah, tulis id-nya di kelas yang benar (`M` atau `N`). Itu sekaligus mengganti kelas kotak `r` dan memakai kotak `u`.

## 3. Format JSON keputusan

| Kunci | Isi |
|---|---|
| `drop` | id kandidat `r` yang salah (dibuang) |
| `W` | id kandidat yang **pelayan/staf** |
| `M` | id kandidat yang **makanan** |
| `N` | id kandidat yang **minuman** |
| `T` | id kandidat meja (jarang dipakai) |
| `add` | kotak baru tanpa kandidat: `["W"\|"T"\|"M"\|"N", x1, y1, x2, y2]` skala 1600×900 |
| `ragu` | `true` bila ada orang/benda yang tidak yakin |
| `catatan` | opsional, teks singkat alasan ragu |

Contoh: `'{"drop":[3],"W":[40],"M":[21],"N":[15],"add":[["N",807,272,834,303]],"ragu":false}'`
artinya kotak 3 salah (pelayan dobel), orang 40 = pelayan, kotak 21 sebenarnya makanan, kotak 15 sebenarnya minuman, plus satu gelas yang tidak punya kandidat.

Kotak `r` yang **benar** cukup dibiarkan (tidak ditulis di mana pun). Frame yang sudah benar semua: `'{}'` tetap wajib disimpan.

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
- Model tidak punya kelas tamu. Orang yang duduk makan, berjalan masuk/keluar dengan tas, menunggu di kasir untuk bayar = tamu → biarkan tanpa kotak, dan bila ada kotak `r` pelayan (`wai`) di tamu → `drop`.
- Orang buram/jauh/membelakangi yang tidak jelas staf atau tamu → jangan diberi kotak, `"ragu": true`, isi `catatan`.

### 4.3 Makanan → `M`, minuman → `N`
Gunanya: menandai **meja sudah dapat pesanan** (makanan ATAU minuman). Jadi yang penting setiap piring/gelas di meja tamu punya kotak, dan kelasnya benar.

**Makanan `M`:** piring/mangkuk berisi makanan atau sisa makanan, papan pizza/kayu saji, keranjang roti/kentang, piring kotor bersisa makanan, piring makanan yang **dibawa pelayan**.

**Minuman `N`:** gelas, cangkir, mug, kaleng, botol minuman, gelas koktail/es, teko, gelas yang dipegang tamu, nampan berisi minuman yang dibawa pelayan.

Satu kotak per benda (gelas sendiri, piring sendiri), bukan satu kotak besar untuk seluruh meja. Cangkir di atas tatakan = satu kotak `N`.

**BUKAN M/N (sering salah!):**
| Benda | Ciri |
|---|---|
| vas putih / vas botol putih | di tengah tiap meja, berisi tanaman/tangkai |
| vas kaca bening berisi tangkai | mirip botol air: lihat ada batang tanaman keluar |
| lilin / gelas lilin putih kecil | pendek, putih |
| pot tanaman | di pinggir bar |
| kotak/nampan tagihan kayu, map menu, buku menu terbuka | datar, persegi |
| tisu / serbet / tumpukan tisu kusut | putih tak beraturan |
| HP, struk/kertas, tangan/lengan, tas | |
| tumpukan piring/gelas bersih di meja bar, botol di rak bar | bukan di meja tamu |
| kelapa utuh (stok/hiasan) di meja bar Social Monkey | bulat hijau/krem, bertumpuk dekat vas bulu merak |

Kotak `r` di benda-benda itu → `drop`. Ragu gelas berisi minuman atau vas → perbesar dengan `zoom.py`. Tetap ragu → jangan diberi kotak.

**Jangan sampai terlewat:** periksa SETIAP meja yang ada tamunya, termasuk meja jauh/kecil di belakang. Gelas/piring tanpa kandidat wajib ditambah lewat `add`. Kesalahan paling sering: gelas koktail/es dan piring di meja jauh tidak diberi kotak.

### 4.4 Meja → `T`
Meja sudah diisi model + posisi tetap (kotak merah tipis). Jangan diubah. Hanya bila ada meja yang permukaannya jelas terlihat tetapi TIDAK punya kotak merah sama sekali: tambah `["T", x1, y1, x2, y2]` (permukaan meja saja). Meja tertutup orang lebih dari separuh atau terlalu gelap → biarkan.

### 4.5 Frame "label tim lama"
Kotak pelayan dan meja sudah dicek manusia: jangan diubah kecuali jelas salah. Tugasmu: (1) betulkan kelas setiap kotak `mak`/`min` lewat `M`/`N`; (2) kotak `u` (usulan piring baru model) yang benar → masukkan ke `M`/`N`; (3) tambah piring/gelas yang masih terlewat.

## 5. Catatan laporan (wajib)

Tulis ke `data/label_agy/PROGRES.md` (tambah di bawah, jangan hapus isi lama):
- setiap 25 frame: satu baris `- <tanggal jam> | selesai X/N (angka dari lanjut.py) | ragu Y | catatan singkat`;
- sebelum berhenti (limit, panas, selesai): baris `BERHENTI di <CAM/STEM> karena <alasan>`;
- hal penting yang ditemukan, mis. "SM_11NOV_ch03: staf berbaju hitam sulit dibedakan", "kamera X banyak vas tertandai makanan".

## 6. Selesai

Saat `lanjut.py` mencetak `SEMUA SELESAI`: tulis ringkasan di PROGRES.md (jumlah frame, jumlah ragu, masalah terbanyak), hapus isi `data/label_agy/tmp/`, lalu berhenti dan ingatkan user: "Unggah `frame/tahap1_<nama>.jsonl` ke link Drive dari Risky." Jangan unggah sendiri, jangan kirim gambar frame. Claude akan memeriksa hasilnya.
