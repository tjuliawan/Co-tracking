<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
echo 'enforce_geofence = ' . var_export(config('driverhub.enforce_geofence'), true) . PHP_EOL;
echo 'APP_ENV          = ' . config('app.env') . PHP_EOL;
