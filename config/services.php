<?php

return [
    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('TELEGRAM_CHAT_ID'),
        'api_url' => env('TELEGRAM_API_URL', 'https://api.telegram.org'),
    ],

    'keycloak' => [
        'issuer_url' => env('KEYCLOAK_ISSUER_URL'),
        'backchannel_url' => env('KEYCLOAK_BACKCHANNEL_URL', env('KEYCLOAK_ISSUER_URL')),
        'client_id' => env('KEYCLOAK_CLIENT_ID', 'kebun-tebu'),
    ],

    'leaflens' => [
        'url' => env('LEAFLENS_API_URL'),
    ],

    'webpush' => [
        'subject' => env('VAPID_SUBJECT'),
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
    ],

    'vercel' => [
        'cron_secret' => env('CRON_SECRET'),
    ],
];
