<?php

namespace App\Modules\DriverHub\Providers;

use App\Modules\DriverHub\Http\Middleware\DevTokenAuth;
use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Observers\SpkObserver;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Routing\Router;
use Illuminate\Support\Carbon;
use Illuminate\Support\ServiceProvider;

class DriverHubServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../Config/driver_hub.php',
            'driver_hub'
        );
    }

    public function boot(): void
    {
        // Migration selalu dimuat agar `php artisan migrate` ikut jalankan
        // walaupun feature flag dimatikan (supaya rollback aman).
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');

        // Didaftarkan tanpa syarat (bukan di bawah gate feature flag di bawah)
        // karena console command (ExpireSpkCommand, dll) tetap mengubah Spk
        // lepas dari status flag API driver_hub.enabled.
        Spk::observe(SpkObserver::class);

        // Semua timestamp (rec_datecreated, drv_date_start/end, dst) disimpan
        // UTC (config('app.timezone') = 'UTC') — sengaja, best practice
        // storage. Tapi dispatcher perlu lihat jam WIB (Asia/Jakarta), bukan
        // UTC mentah. Sebelum macro ini, banyak blade view langsung
        // ->format() tanpa konversi — bug nyata: scan jam 13:00 WIB
        // kesimpan sbg 06:00 UTC (benar di DB), tapi tampil ke dispatcher
        // sebagai "06:00" (salah, harusnya "13:00"). ->wib() dipakai di
        // seluruh blade module ini alih-alih format() langsung.
        Carbon::macro('wib', function () {
            /** @var Carbon $this */
            return $this->copy()->setTimezone('Asia/Jakarta');
        });

        if ($this->app->runningInConsole()) {
            $this->commands([
                \App\Modules\DriverHub\Console\SmokeSpkCommand::class,
                \App\Modules\DriverHub\Console\ExpireSpkCommand::class,
                \App\Modules\DriverHub\Console\PurgeTrackingCommand::class,
                \App\Modules\DriverHub\Console\ResyncCoTrackingStatusCommand::class,
            ]);
        }

        if (! config('driver_hub.enabled', true)) {
            return;
        }

        // Daftarkan alias middleware sebelum route dimuat.
        /** @var Router $router */
        $router = $this->app['router'];
        $router->aliasMiddleware('drvhub.dev-auth', DevTokenAuth::class);

        $this->loadRoutesFrom(__DIR__ . '/../Routes/api.php');
        $this->loadRoutesFrom(__DIR__ . '/../Routes/web.php');
        $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'driver_hub');
    }
}

