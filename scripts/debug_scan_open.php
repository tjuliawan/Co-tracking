<?php
use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Models\SpkEvent;
use App\Modules\DriverHub\Models\User;

$last = SpkEvent::where('drv_event', 'scan_open')->orderByDesc('id')->first();
if (! $last) { echo "no scan_open event\n"; return; }

$spk = Spk::where('drv_spk_code', $last->drv_spk_code)->first();

echo "event:  " . json_encode([
    'spk_code' => $last->drv_spk_code,
    'actor'    => $last->drv_actor_loginname,
    'created'  => (string) $last->rec_datecreated,
]) . PHP_EOL;

echo "spk:    " . json_encode([
    'code'      => $spk?->drv_spk_code,
    'status'    => $spk?->drv_status,
    'driver_id' => $spk?->drv_driver_id,
]) . PHP_EOL;

if ($spk?->drv_driver_id) {
    $u = User::find($spk->drv_driver_id);
    echo "driver: " . json_encode([
        'id'        => $u?->id,
        'loginname' => $u?->usr_loginname,
    ]) . PHP_EOL;
}

// What endpoint /spk would return for this driver (filter != 'issued')
if ($spk?->drv_driver_id) {
    $list = Spk::where('drv_driver_id', $spk->drv_driver_id)
        ->where('drv_status', '!=', Spk::STATUS_ISSUED)
        ->get(['drv_spk_code', 'drv_status'])
        ->toArray();
    echo "list:   " . json_encode($list) . PHP_EOL;
}
