<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = \App\Modules\DriverHub\Models\User::where('usr_loginname', 'caca.suhaca')->first();
echo "User caca.suhaca - rcm_drv_id: " . ($user->rcm_drv_id ?? 'NULL') . "\n";

if ($user && $user->rcm_drv_id) {
    try {
        $driver = \Illuminate\Support\Facades\DB::connection('tirta_db')->table('ms_driver')
            ->where('driver_id', $user->rcm_drv_id)
            ->first();
        echo "Data ms_driver dari tirta_db:\n";
        print_r($driver);
    } catch (\Exception $e) {
        echo "Error fetching ms_driver: " . $e->getMessage() . "\n";
    }
}
