<?php

return [
    // Python engine started with --web (live video, blurred alert photos). Empty = hide those parts.
    // 127.0.0.1 is swapped for the Mac's address automatically when the dashboard is opened from a phone.
    'engine_url' => rtrim((string) env('RCIS_ENGINE_URL', ''), '/'),
    // Same value as RCIS_WEB_PASSWORD in the Python .env: lets logged-in users open the video without a password prompt
    'engine_secret' => (string) env('RCIS_ENGINE_SECRET', ''),
    'engine_link_seconds' => 3600,
    // Sample kitchen clip shown in the CCTV 2 tab until a kitchen camera is installed (not analysed yet)
    // Ongoing features shown anyway, e.g. RCIS_PREVIEW=R14,R15 (user 29 Nov: see features while untested). Off by default.
    'preview' => array_values(array_filter(explode(',', (string) env('RCIS_PREVIEW', '')))),
    'kitchen_video' => env('RCIS_KITCHEN_VIDEO', base_path('../data/videos/dapur_contoh.mp4')),
    // Red number on the kitchen tab: keep equal to kitchen_empty_minutes in configs/detection.yaml
    'kitchen_empty_minutes' => (float) env('RCIS_KITCHEN_EMPTY_MINUTES', 5),
    // scripts/uji.sh demo|video: database rcis_demo, shown in the sidebar so nobody mistakes it for real data
    'demo' => (bool) env('RCIS_DEMO', false),
    // uji.sh demo: the CCTV being watched; uji.sh runs that engine and pauses the others (less heat on the fanless Mac)
    'demo_switch_file' => base_path('../data/run/demo_active'),
    // request files for the engines, e.g. kenali_meja_cctvN (button "Kenali ulang meja")
    'run_dir' => base_path('../data/run'),
    // normalized zone/door YAML files read by the engines (zones.yaml for CCTV 1, zones_cctvN.yaml for N > 1)
    'zones_dir' => base_path('../configs'),
    // Blurred alert photos written by the engine (detection.yaml security.alerts_dir); the Peringatan page serves only files in here
    'alerts_dir' => env('RCIS_ALERTS_DIR', base_path('../data/alerts')),
    // Peringatan page: alert type -> label. Engine types (with photo) and Telegram bot types (TelegramBot::kept, no photo).
    'alert_types' => [
        'food_late' => 'Makanan terlambat', 'restaurant_full' => 'Restoran penuh',
        'no_staff' => 'Tanpa pelayan', 'engine_offline' => 'Mesin offline', 'engine_online' => 'Mesin online lagi',
        'restricted_zone' => 'Area terlarang', 'after_hours' => 'Di luar jam buka', 'loitering' => 'Berlama-lama di area',
        'kitchen_empty' => 'Dapur kosong', 'parking_full' => 'Parkiran penuh',
        'parking_after_hours' => 'Kendaraan di luar jam buka', 'table_merged' => 'Meja digabung tamu',
        'cleaning_done' => 'Bersih meja selesai', 'cleaning_missed' => 'Bersih meja terlewat',
    ],
    // live_status older than this = engine is off
    'live_stale_seconds' => 30,

    // Tabs CCTV 1..N at least; more are added in the web (cameras table). CCTV N's engine serves video on port 8000 + N - 1.
    'cameras' => max(1, (int) env('RCIS_CAMERAS', 2)),
    'locations' => ['ruang_makan' => 'Ruang makan', 'dapur' => 'Dapur', 'parkiran' => 'Parkiran'],
    // Version-1 features per location (codes from rancangan_ide/FITUR.md). show: where the owner sees it:
    // beranda = own section on this tab, laporan = on the Laporan page, telegram = sent to Telegram, segera = not built yet.
    'features' => [
        'ruang_makan' => [
            'R2' => ['label' => 'Orang di dalam sekarang', 'show' => 'beranda'],
            'R4' => ['label' => 'Status meja: kosong atau terisi', 'show' => 'beranda'],
            'R6' => ['label' => 'Waktu tunggu makanan dan papan tugas', 'show' => 'beranda'],
            'R18' => ['label' => 'Peringatan ruang makan penuh (per CCTV)', 'show' => 'telegram'],
            'R19' => ['label' => 'Peringatan ruang makan tanpa pelayan (per CCTV)', 'show' => 'telegram'],
            'R7' => ['label' => 'Lama duduk', 'show' => 'laporan'],
            'R1' => ['label' => 'Pengunjung hari ini: lewat garis pintu, termasuk yang tidak duduk (tanpa garis pintu = tamu yang duduk)', 'show' => 'beranda'],
            'R11' => ['label' => 'Jumlah orang per meja', 'show' => 'laporan'],
            'R14' => ['label' => 'Lama meja dibersihkan setelah tamu pergi', 'show' => 'laporan', 'ready' => false],
            // R28 trial (issue #2): blind test 28 Nov gender read for 36% of people, children 0/7; below the 80% rule
            'R28' => ['label' => 'Gender (laki-laki / perempuan) dan kelompok usia (anak-anak / dewasa)', 'show' => 'laporan', 'trial' => true],
            // ready=false = "Sedang dikembangkan": listed but cannot be ticked, hidden from Beranda/Laporan/Telegram.
            // trial=true = "uji coba" (user 2026-12-03): shown everywhere with an 'uji coba' tag; numbers not proven yet.
            // Features ready in Laporan/Beranda: people, tables free/taken, time seated, party size.
            'R15' => ['label' => 'Laporan bersih meja sesuai jadwal, dengan foto bukti', 'show' => 'telegram', 'ready' => false],
        ],
        'dapur' => [
            'D1' => ['label' => 'Pegawai di dapur sekarang', 'show' => 'beranda'],
            'D2' => ['label' => 'Dapur kosong di jam buka', 'show' => 'beranda'],
            'D11' => ['label' => 'Jam dapur paling sibuk (rata-rata pegawai per jam)', 'show' => 'laporan'],
            // D3/D4/D5 (plates on the pass) dropped 6 Dec 2026 (user): ~/Documents/RANCANGAN_RCIS/FITUR_DIHAPUS.md
            'D12' => ['label' => 'Orang di dapur di luar jam buka (peringatan + foto buram ke Telegram)', 'show' => 'telegram'],
            'D13' => ['label' => 'Beban dapur per jam: pelanggan duduk per pegawai dapur', 'show' => 'laporan'],
        ],
        'parkiran' => [
            'P8' => ['label' => 'Kendaraan di parkiran sekarang: motor, mobil, bus/truk', 'show' => 'beranda'],
            // P2/P3 hidden (user 2026-11-26): slot boxes confused people; parking = counting vehicles in/out (P1, P8)
            'P2' => ['label' => 'Slot parkir terisi atau kosong', 'show' => 'beranda', 'trial' => true],
            'P3' => ['label' => 'Peringatan parkir penuh', 'show' => 'beranda', 'trial' => true],
            'P1' => ['label' => 'Mobil dan motor masuk/keluar per jam', 'show' => 'laporan'],
            'P9' => ['label' => 'Jam parkir paling ramai (kendaraan masuk)', 'show' => 'laporan'],
            'P10' => ['label' => 'Corong depan restoran: yang lewat, menoleh, melambat, lalu masuk parkir', 'show' => 'laporan', 'trial' => true],
            'P7' => ['label' => 'Kendaraan di parkiran di luar jam buka (peringatan + foto ke Telegram)', 'show' => 'beranda'],
        ],
    ],
];
