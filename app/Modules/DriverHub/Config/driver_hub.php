<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Feature flag
    |--------------------------------------------------------------------------
    | Kalau false, ServiceProvider tidak meregister route Driver_Hub.
    | Migration tetap dimuat (loadMigrationsFrom dijalankan sebelum guard ini).
    */
    'enabled' => env('DRIVER_HUB_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Work Order
    |--------------------------------------------------------------------------
    */
    'work_order' => [
        // TTL default SPK sejak issued_at (detik). Default 8 jam.
        'expires_in_seconds' => env('DRIVER_HUB_WO_EXPIRES_IN', 8 * 3600),
        // Panjang manual_code fallback (digit numerik).
        'manual_code_length' => 8,
    ],

    /*
    |--------------------------------------------------------------------------
    | Tracking
    |--------------------------------------------------------------------------
    */
    'tracking_interval_seconds' => env('DRIVER_HUB_TRACKING_INTERVAL', 30),

    /*
    |--------------------------------------------------------------------------
    | API Auth
    |--------------------------------------------------------------------------
    | Kalau false, route /api/v1/driver-hub/* berjalan tanpa middleware
    | auth:driver-hub-api (Sanctum). Hanya untuk dev / smoke test integrasi
    | Android sebelum login flow selesai dibangun.
    */
    'api_auth_enabled' => env('DRIVER_HUB_API_AUTH', false),

    /*
    |--------------------------------------------------------------------------
    | Dev fallback issuer
    |--------------------------------------------------------------------------
    | Saat api_auth_enabled=false, controller membutuhkan issuer SPK. Pakai
    | username admin pertama yang ditemukan, atau set explicit di sini.
    */
    'dev_issuer_username' => env('DRIVER_HUB_DEV_ISSUER', 'dispatcher1'),
];
