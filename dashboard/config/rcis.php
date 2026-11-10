<?php

return [
    // Python engine started with --web (live video, heatmap, blurred alert photos). Empty = hide those parts.
    // 127.0.0.1 is swapped for the Mac's address automatically when the dashboard is opened from a phone.
    'engine_url' => rtrim((string) env('RCIS_ENGINE_URL', ''), '/'),
    // Same value as RCIS_WEB_PASSWORD in the Python .env: lets logged-in users open the video without a password prompt
    'engine_secret' => (string) env('RCIS_ENGINE_SECRET', ''),
    'engine_link_seconds' => 3600,
    // live_status older than this = engine is off
    'live_stale_seconds' => 30,
];
