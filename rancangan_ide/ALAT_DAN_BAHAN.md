# Alat dan bahan

Alat yang perlu dibeli untuk memasang RCIS di satu restoran, beserta harga dan perkiraan biaya. Diperbarui 20 November 2026. Alasan teknis pemilihannya ada di `RANCANGAN.md` bagian 10 dan 14.

Harga di bawah adalah perkiraan dari marketplace, 20 November 2026. Cek ulang sebelum membeli.

## 1. Kamera

1. Syarat: kamera IP **berkabel PoE**, 4MP (2560×1440), H.265, mendukung RTSP dan ONVIF.
2. Lensa: 2,8 mm (sudut lebar) untuk ruang makan; 4 mm untuk meja saji dan parkiran.
3. Contoh TP-Link VIGI 4MP:
   1. VIGI C240I-4 (dome, dalam ruang): sekitar Rp600 ribu;
   2. VIGI C440I-4 (turret, dalam ruang): sekitar Rp540 ribu;
   3. VIGI C340-4 (luar ruang, warna penuh malam hari, cocok parkiran): sekitar Rp800 ribu.
4. Hikvision dan Dahua (seri 4MP) juga cocok. Harganya belum dicek.
5. Kamera lama milik restoran dicek dulu: kalau sudah PoE dan mendukung RTSP, cukup dipakai ulang.

## 2. Mini PC

1. **Mac mini M4 16 GB** (sekitar Rp10 juta, stok mulai langka): kode kita langsung jalan tanpa diubah, dingin dan senyap. Paling aman untuk restoran percontohan.
2. **Mini PC Intel N150 16 GB** (sekitar Rp3,3–3,8 juta, contoh Beelink EQ14, BMAX B4 Turbo): paling murah dan hemat listrik (6 W). Model perlu dikonversi ke OpenVINO dan memakai YOLO versi kecil. Kecepatannya belum diuji, jadi beli satu dulu untuk tes.
3. **NVIDIA Jetson Orin Nano Super** (harga resmi US$249; di Indonesia Rp3,8–7 juta): paling kencang untuk 3 kamera atau lebih (7–25 W). Pemasangannya lebih sulit (Linux ARM, TensorRT).
4. Usul: restoran percontohan pakai Mac mini atau laptop kita. Untuk dijual, pakai N150 kalau tesnya lancar untuk 2–3 kamera di 5 FPS per kamera; kalau tidak, Jetson.
5. Training tidak pernah di mini PC. Training tetap di Colab atau Kaggle; mini PC hanya menjalankan model.

## 3. Perkiraan biaya per restoran (2 kamera)

1. Kamera 2 × Rp600 ribu = Rp1,2 juta.
2. Switch PoE dan kabel: sekitar Rp0,5–1 juta (belum dicek).
3. Mini PC N150: sekitar Rp3,5 juta.
4. Total sekitar Rp5–6 juta, di luar biaya pasang.

---

## 4. Belum dicek harganya

1. Kamera Hikvision dan Dahua 4MP.
2. Switch PoE 4 atau 8 port.
3. Kabel LAN outdoor dan konektor.
4. UPS kecil untuk mini PC dan switch (pilihan, supaya tidak mati saat listrik padam).
5. Tablet dapur untuk fitur lama masak (D7, bukan versi 1).

## 5. Sumber harga

1. [TP-Link VIGI C240I-4](https://poinxtra.cimbniaga.co.id/TD/27576809/TP-Link-VIGI-4MP-4mm-IR-Dome-Network-Camera-VIGI-C240I-4), [C440I-4](https://poinxtra.cimbniaga.co.id/TD/27571903/TP-Link-VIGI-4MP-4mm-Lens-IR-Turret-Network-Camera-VIGI-C440I-4/1069), [C340-4](https://poinxtra.cimbniaga.co.id/TD/27573941/TP-Link-VIGI-4MP-4mm-Lens-Outdoor-Full-Color-Bullet-Network-Camera-VIGI-C340-4)
2. [Beelink EQ14 N150](https://tokopedia.com/juragantablet/minipc-beelink-eq14-2025-intel-twin-lake-n150-16-500gb-ssd-dual-lan-wifi6-windows-11-pro), [BMAX B4 Turbo N150](https://www.tokopedia.com/barcodiaindo/mini-pc-bmax-b4-turbo-intel-twinlake-n150-gen13-16-512gb-ssd-hdmi-windows-11-pro-1730812097966147175)
3. [Jetson Orin Nano Super (NVIDIA)](https://blogs.nvidia.com/blog/jetson-generative-ai-supercomputer), [harga Indonesia](https://www.industry.co.id/read/153407/nvidia-bikin-komputer-ai-seharga-rp4-jutaan-yang-bisa-jalankan-chatgpt-tanpa-internet)
4. [Mac mini M4 (detikINET)](https://inet.detik.com/consumer/d-7737445/mac-mini-m4-spesifikasi-dan-harga-di-indonesia)
