<?php

/*
 * CORS hanya berlaku untuk peramban (aplikasi pengguna versi web dan panel
 * admin). Aplikasi HP tidak terpengaruh.
 * Asal yang diizinkan diatur lewat CORS_ALLOWED_ORIGINS di .env, dipisah koma,
 * misalnya: https://somniva.example,https://admin.somniva.example
 * Tanpa isian itu, tidak ada asal luar yang diizinkan.
 */
return [
    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => array_values(array_filter(
        array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', '')))
    )),

    // Saat pengembangan, `flutter run -d chrome` memakai port acak di localhost.
    // Pola ini hanya aktif di lingkungan local.
    'allowed_origins_patterns' => env('APP_ENV') === 'local'
        ? ['#^http://(localhost|127\.0\.0\.1)(:\d+)?$#']
        : [],

    'allowed_headers' => ['Accept', 'Authorization', 'Content-Type', 'X-Requested-With'],

    'exposed_headers' => [],

    'max_age' => 600,

    // Autentikasi memakai token Bearer, bukan cookie, jadi kredensial tidak dikirim.
    'supports_credentials' => false,
];
