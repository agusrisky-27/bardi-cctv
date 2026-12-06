---
name: rcis-kamera-cctv
description: >-
  Use this skill when the user wants to connect, find, or troubleshoot a CCTV camera for RCIS: finding the camera IP
  on the network, testing an RTSP stream (BARDI, EZVIZ, Hikvision), filling RCIS_RTSP_URL in .env, video that freezes
  or disconnects, drawing door lines / parking gates / kitchen pass zones, or running the engine on a real camera.
---

# Kamera CCTV untuk RCIS

## 1. Cari IP kamera (tanpa login)

Laptop harus di Wi-Fi/LAN yang sama dengan kamera.

```bash
python scripts/cari_kamera.py                       # subnet laptop ini, port 554 dan 8554
python scripts/cari_kamera.py --subnet 192.168.88.0 # subnet lain
python scripts/cari_kamera.py --ip 192.168.88.94    # satu alamat
```
(Windows: `.venv\Scripts\python scripts\cari_kamera.py`.)

Arti hasil:
| Jawaban | Arti | Langkah |
|---|---|---|
| `401 Unauthorized` + realm 12 huruf/angka | Hikvision/EZVIZ | username `admin`, password = verification code 6 huruf di stiker kamera / aplikasi EZVIZ (Settings > Device Information) |
| port 8554 `200 OK` | kamera RTSP tanpa password (sering BARDI) | ONVIF/RTSP dinyalakan di aplikasi BARDI |
| tidak ada kamera | beda jaringan, kamera mati, atau kamera tersambung ke Wi-Fi NVR | cek Wi-Fi; kamera EZVIZ yang di-link ke NVR hanya terlihat dari jaringan NVR |

Cadangan tanpa Python: `arp -a` (daftar perangkat), lalu tes port: macOS `nc -z -G 1 IP 554`, Windows `Test-NetConnection IP -Port 554`.

## 2. Tes stream (user memasukkan password sendiri)

Jangan menulis password di chat, catatan, atau git. Minta user mengisi `.env` sendiri, lalu tes dengan alamat dari `.env` tanpa mencetaknya:

```bash
python scripts/inspect_camera.py --camera 1   # baca RCIS_RTSP_URL dari .env (CCTV N: --camera N), password disamarkan
```
Alamat umum (isi `<KODE>` di `.env`, bukan di sini):
- EZVIZ/Hikvision: `rtsp://admin:<KODE>@IP:554/Streaming/Channels/102` (ringan, 640x360/768x432) atau `/101` (penuh).
- BARDI: `rtsp://<user>:<pass>@IP:8554/...` (lihat `CLAUDE.md` bagian Status).
- CCTV ke-N: `RCIS_RTSP_URL_N` di `.env`, zona `configs/zones_cctvN.yaml`.

Kalau login ditolak terus: berhenti setelah 2–3 kali (perangkat Hikvision mengunci ±30 menit). Jangan mencoba-coba kode. "Video Encryption" ON di aplikasi EZVIZ bisa membuat RTSP gagal.

## 3. Setelah tersambung

1. Kamera PTZ: matikan auto tracking/patroli, arahkan diam (meja dan garis pintu dihitung dari posisi tetap).
2. Minta IP tetap (DHCP reservation) di router. IP kamera sering berubah: kalau putus, jalankan lagi `cari_kamera.py`, ganti hanya bagian host di `.env`.
3. Gambar zona (engine harus mati): `python scripts/draw_zones.py --source rtsp [--camera N]` (pintu bernama, slot parkir, meja saji `pass`, zona `staff`). Meja ruang makan TIDAK digambar (dikenali model), kecuali kamera yang mejanya tidak dikenali (contoh EZVIZ kantor `configs/zones_cctv2.yaml`).
4. Jalankan: `bash scripts/run_engine.sh` (semua CCTV aktif) atau `bash scripts/uji.sh` (CCTV 1 + dashboard + bot, database `rcis` asli).

## 4. Video macet / putus

- Penyebab paling sering = Wi-Fi kamera, bukan mesin. Pakai sub-stream `/102`. Ukur stream mentah dulu (`ffprobe -rtsp_transport tcp ...` oleh user) sebelum menyalahkan kode.
- Mesin menyambung ulang terus (`max_reconnect_attempts` 0); kamera RTSP dibatasi `max_fps` 12 (Mac Air tanpa kipas).
- Detail riwayat masalah kamera: `CLAUDE.md` bagian Status, `~/Documents/RANCANGAN_RCIS/ANALISIS_9_CASE.md` bagian 7 (arsip di luar repo).
