<?php

/*
 * CORS: siapa saja yang boleh memanggil API dari browser.
 * Di lokal, localhost dengan port apa pun diizinkan (flutter run memakai port acak).
 * Di production, isi CORS_ALLOWED_ORIGINS di .env, contoh:
 *   CORS_ALLOWED_ORIGINS=https://admin.somniva.id,https://app.somniva.id
 */
return [
    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => array_values(array_filter(
        array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', '')))
    )),

    'allowed_origins_patterns' => env('APP_ENV') === 'production'
        ? []
        : ['#^https?://(localhost|127\.0\.0\.1)(:\d+)?$#'],

    'allowed_headers' => ['Accept', 'Authorization', 'Content-Type', 'X-Requested-With'],

    'exposed_headers' => [],

    'max_age' => 600,

    'supports_credentials' => false,
];