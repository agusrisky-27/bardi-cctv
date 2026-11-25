<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],


    // Telegram bot (php artisan rcis:bot). Same token/chat as the engine's security alerts (root .env).
    'telegram' => [
        'token' => env('TELEGRAM_TOKEN'),
        'chat_ids' => array_values(array_filter(array_map('trim', explode(',', (string) env('TELEGRAM_CHAT_ID'))))),
        'food_late_minutes' => (int) env('RCIS_FOOD_LATE_MINUTES', 20),
        'offline_minutes' => (int) env('RCIS_OFFLINE_MINUTES', 5),
        'open_hour' => (int) env('RCIS_OPEN_HOUR', 8),   // keep equal to open_hour / close_hour in configs/detection.yaml
        'close_hour' => (int) env('RCIS_CLOSE_HOUR', 17),
        'report_at' => env('RCIS_REPORT_AT', '17:30'),   // daily report time (HH:MM)
        'greet_minutes' => (int) env('RCIS_GREET_MINUTES', 5),       // R13: seated this long without a waiter stop
        'no_staff_minutes' => (int) env('RCIS_NO_STAFF_MINUTES', 5), // R19: guests seated, no staff in view
    ],

];
