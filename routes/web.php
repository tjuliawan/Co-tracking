<?php

use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Route;

// Root → arahkan ke panel dispatcher Driver_Hub.
// Semua route web Driver_Hub didaftarkan di
// app/Modules/DriverHub/Routes/web.php (dimuat oleh DriverHubServiceProvider).
Route::get('/', fn () => Redirect::route('driver-hub.web.dashboard'));
