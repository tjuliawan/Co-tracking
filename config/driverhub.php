<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Geofence enforcement
    |--------------------------------------------------------------------------
    |
    | Saat true (default produksi), semua endpoint scan / event akan memvalidasi
    | jarak GPS terhadap titik (pool 200m, field 30m). Saat false (mode dev/QA),
    | jarak tetap dihitung & dicatat di drv_distance_m tapi tidak menolak request.
    |
    | Diatur via .env:
    |   DRIVERHUB_ENFORCE_GEOFENCE=false   # bypass radius untuk testing
    */
    'enforce_geofence' => env('DRIVERHUB_ENFORCE_GEOFENCE', true),
];
