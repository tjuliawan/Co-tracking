<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Tandai SPK issued yang sudah lewat expires_at → status expired.
// Jalan tiap 15 menit agar lag tidak lebih dari 15 menit.
Schedule::command('drvhub:expire-spk')->everyFifteenMinutes();

// Resync status_co_tracking di RCM untuk SPK yang writebacknya gagal
// (RCM tidak reachable saat import / scan-close). Jalan tiap jam.
Schedule::command('drvhub:resync-co-tracking')->hourly();

// Hapus breadcrumb GPS (drv_tr_spk_tracking) lebih dari 30 hari untuk SPK
// yang sudah closed/cancelled/expired — tabel ini tumbuh cepat (~20 ribu
// baris/hari) karena tiap trip aktif kirim titik GPS tiap ~30 detik.
// Jalan tiap Minggu dini hari (traffic paling sepi).
Schedule::command('drvhub:purge-tracking')->weekly()->sundays()->at('02:00');
