<?php

use App\Modules\DriverHub\Http\Controllers\Api\V1\AuthController;
use App\Modules\DriverHub\Http\Controllers\Api\V1\LookupController;
use App\Modules\DriverHub\Http\Controllers\Api\V1\TripController;
use App\Modules\DriverHub\Http\Controllers\Api\V1\WorkOrderController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/driver-hub')
    ->name('driver-hub.')
    ->middleware('api')
    ->group(function () {

        // ----------- Public (lookup + auth entry) -----------
        Route::get('companies', [LookupController::class, 'companies'])
            ->name('companies.index');
        Route::get('companies/{company}/branches', [LookupController::class, 'branches'])
            ->name('companies.branches');

        Route::post('auth/register', [AuthController::class, 'register'])
            ->name('auth.register');
        Route::post('auth/login', [AuthController::class, 'login'])
            ->name('auth.login');

        // ----------- Protected -----------
        // DEV token middleware (dipasang di DriverHubServiceProvider sebagai 'drvhub.dev-auth').
        // Akan diganti ke 'auth:driver-hub-api' (Sanctum) saat paketnya dipasang.
        Route::middleware('drvhub.dev-auth')->group(function () {

            Route::post('auth/logout', [AuthController::class, 'logout'])
                ->name('auth.logout');
            Route::get('auth/me', [AuthController::class, 'me'])
                ->name('auth.me');

            // Trips / SPK
            Route::get('work-orders', [WorkOrderController::class, 'index'])
                ->name('work-orders.index');
            Route::post('trips/single', [TripController::class, 'storeSingle'])
                ->name('trips.single.store');
            Route::get('trips/{workOrder}', [TripController::class, 'show'])
                ->name('trips.show');
        });
    });
