<?php

use App\Modules\DriverHub\Http\Controllers\Web\DispatcherDashboardController;
use App\Modules\DriverHub\Http\Controllers\Web\DispatcherTripController;
use Illuminate\Support\Facades\Route;

Route::prefix('driver-hub')
    ->name('driver-hub.web.')
    ->middleware('web')
    ->group(function () {

        // Landing — dashboard ringkas
        Route::get('/', [DispatcherDashboardController::class, 'index'])
            ->name('dashboard');

        // Daftar SPK (semua / filter status)
        Route::get('trips', [DispatcherTripController::class, 'index'])
            ->name('trips.index');

        // Single Trip — Dispatcher
        Route::get('trips/single/create', [DispatcherTripController::class, 'createSingle'])
            ->name('trips.single.create');
        Route::post('trips/single', [DispatcherTripController::class, 'storeSingle'])
            ->name('trips.single.store');
        Route::get('trips/{workOrder}', [DispatcherTripController::class, 'show'])
            ->name('trips.show');
    });
