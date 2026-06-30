<?php

namespace App\Modules\DriverHub\Providers;

use App\Modules\DriverHub\Http\Middleware\DevTokenAuth;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Routing\Router;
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

