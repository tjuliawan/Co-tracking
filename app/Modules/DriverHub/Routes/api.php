<?php

use App\Modules\DriverHub\Http\Controllers\Api\V1\AppVersionController;
use App\Modules\DriverHub\Http\Controllers\Api\V1\AuthController;
use App\Modules\DriverHub\Http\Controllers\Api\V1\DriverInOutController;
use App\Modules\DriverHub\Http\Controllers\Api\V1\LookupController;
use App\Modules\DriverHub\Http\Controllers\Api\V1\SpkController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/driver-hub')
    ->name('driver-hub.')
    ->middleware('api')
    ->group(function () {

        // ----------- Public (lookup + auth entry) -----------
        // Lookup tidak perlu throttle ketat — cukup 60/menit.
        Route::middleware('throttle:60,1')->group(function () {
            Route::get('companies', [LookupController::class, 'companies'])
                ->name('companies.index');
            Route::get('branches', [LookupController::class, 'branches'])
                ->name('branches.index');

            // In-app update check — dicek di splash screen, SEBELUM login.
            Route::get('app-version', [AppVersionController::class, 'latest'])
                ->name('app-version.latest');
        });

        // Auth entry: throttle ketat 10 request/menit per IP untuk cegah brute-force.
        Route::middleware('throttle:10,1')->group(function () {
            Route::post('auth/register', [AuthController::class, 'register'])
                ->name('auth.register');
            Route::post('auth/login', [AuthController::class, 'login'])
                ->name('auth.login');
        });

        // ----------- Protected -----------
        // DEV token middleware (dipasang di DriverHubServiceProvider sebagai 'drvhub.dev-auth').
        // Akan diganti ke 'auth:driver-hub-api' (Sanctum) saat paketnya dipasang.
        // throttle:120,1 = max 120 request/menit per user (2 req/detik cukup untuk FG service).
        Route::middleware(['drvhub.dev-auth', 'throttle:120,1'])->group(function () {

            Route::post('auth/logout', [AuthController::class, 'logout'])
                ->name('auth.logout');
            Route::get('auth/me', [AuthController::class, 'me'])
                ->name('auth.me');
            Route::post('auth/update-password', [AuthController::class, 'updatePassword'])
                ->name('auth.update-password');

            // Check-in/out driver (drv_inout_controll) — gerbang tombol
            // "Scan SPK" di Home: driver wajib scan QR Pool sebelum boleh
            // klaim SPK baru. Checkout otomatis saat SPK closed (SpkObserver).
            Route::get('inout/status', [DriverInOutController::class, 'status'])
                ->name('inout.status');
            Route::post('inout/checkin', [DriverInOutController::class, 'checkin'])
                ->name('inout.checkin');
            Route::post('inout/skip', [DriverInOutController::class, 'skip'])
                ->name('inout.skip');

            // ----- SPK modern (drv_tr_spk_h) — satu-satunya flow trip -----
            Route::get('spk', [SpkController::class, 'index'])
                ->name('spk.index');

            // scan-open & scan-close didaftarkan SEBELUM 'spk/{code}' agar
            // path 'scan-open' tidak ter-cocok sebagai {code}.
            Route::post('spk/scan-open', [SpkController::class, 'scanOpen'])
                ->name('spk.scan-open');
            Route::post('spk/{code}/scan-close', [SpkController::class, 'scanClose'])
                ->name('spk.scan-close');

            Route::get('spk/{code}', [SpkController::class, 'show'])
                ->name('spk.show');
            Route::post('spk/{code}/event', [SpkController::class, 'storeEvent'])
                ->name('spk.event');
            Route::post('spk/{code}/event/{eventId}/proof', [SpkController::class, 'storeProof'])
                ->whereNumber('eventId')
                ->name('spk.event.proof');

            // BBM (pengisian bahan bakar saat di SPBU). Hanya muncul di
            // checkpoint list handheld bila route SPK punya titik SPBU.
            Route::post('spk/{code}/bbm', [SpkController::class, 'storeBbm'])
                ->name('spk.bbm.store');

            // Tracking Batch GPS dari layanan Foreground Service Android
            Route::post('spk/{code}/locations', [SpkController::class, 'storeTrackingBatch'])
                ->name('spk.locations.store');

            // Force-close request: driver tiba di pool tapi CO tracking belum selesai.
            Route::post('spk/{code}/close-request', [SpkController::class, 'createCloseRequest'])
                ->name('spk.close-request.create');
            Route::get('spk/{code}/close-request/status', [SpkController::class, 'closeRequestStatus'])
                ->name('spk.close-request.status');
        });
    });
