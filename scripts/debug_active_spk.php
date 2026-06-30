<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Models\SpkEvent;
use App\Modules\DriverHub\Models\Longlat;

$spks = Spk::whereIn('drv_status', ['accepted','in_progress'])
    ->orderByDesc('id')->limit(8)
    ->get(['id','drv_spk_code','drv_status','drv_driver_id','drv_from_code','drv_dest_code','drv_route_vhcl_code']);

if ($spks->isEmpty()) { echo "Tidak ada SPK status accepted/in_progress.\n"; exit; }

foreach ($spks as $s) {
    echo "-- SPK #{$s->id} {$s->drv_spk_code} status={$s->drv_status} drv_id={$s->drv_driver_id}"
        ." from={$s->drv_from_code} dest={$s->drv_dest_code} route={$s->drv_route_vhcl_code}\n";

    $evs = SpkEvent::where('drv_spk_code', $s->drv_spk_code)
        ->orderBy('id')
        ->get(['id','drv_event','drv_distance_m','rec_datecreated']);

    foreach ($evs as $e) {
        echo "   evt#{$e->id} {$e->drv_event} dist={$e->drv_distance_m}m at {$e->rec_datecreated}\n";
    }

    $ll = Longlat::where('drv_code_longlat', $s->drv_from_code)->first();
    if ($ll) {
        echo "   from-longlat: {$ll->drv_code_longlat} lat={$ll->drv_latitude} lng={$ll->drv_longitude}\n";
    } else {
        echo "   from-longlat: NOT FOUND (drv_from_code='{$s->drv_from_code}')\n";
    }
    echo "\n";
}
