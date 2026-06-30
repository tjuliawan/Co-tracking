<?php

namespace App\Modules\DriverHub\Console;

use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Services\SpkEventService;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class SmokeSpkCommand extends Command
{
    protected $signature = 'drvhub:smoke-spk {--code= : SPK code to test (default: latest)}';
    protected $description = 'Smoke test full SPK event lifecycle (depart → ... → return).';

    public function handle(SpkEventService $svc): int
    {
        $code = $this->option('code');
        $spk = $code ? Spk::where('drv_spk_code', $code)->first() : Spk::orderByDesc('id')->first();
        if (! $spk) {
            $this->error('No SPK row found.');
            return self::FAILURE;
        }

        $this->line("SPK = {$spk->drv_spk_code} initial_status={$spk->drv_status}");

        $spk->drv_status = 'assigned';
        $spk->drv_date_start = null;
        $spk->drv_date_end = null;
        $spk->save();

        $spk->loadMissing(['fromLonglat', 'destLonglat']);
        $from = $spk->fromLonglat;
        $dest = $spk->destLonglat;
        if (! $from || ! $dest) {
            $this->error('Missing fromLonglat or destLonglat.');
            return self::FAILURE;
        }
        $pool = [0.0, 0.0];
        $o    = [(float) $from->drv_latitude, (float) $from->drv_longitude];
        $d    = [(float) $dest->drv_latitude, (float) $dest->drv_longitude];

        $plan = [
            ['depart', $pool],
            ['arrived_pabrik', $o],
            ['loaded', $o],
            ['arrived_depo', $d],
            ['unloaded', $d],
            ['return', $pool],
        ];

        foreach ($plan as [$ev, $c]) {
            try {
                $r = $svc->execute($spk->fresh(['fromLonglat', 'destLonglat']), [
                    'event' => $ev,
                    'latitude' => $c[0],
                    'longitude' => $c[1],
                    'actor_loginname' => 'driver1',
                ]);
                $this->info(sprintf('OK  %-15s dist=%.2fm  status=%s', $ev, $r['distance_m'], $r['spk']->drv_status));
            } catch (\Throwable $e) {
                $this->error(sprintf('ERR %-15s %s', $ev, $e->getMessage()));
                return self::FAILURE;
            }
        }

        $this->line('');
        $this->line('-- out-of-range --');
        $spk->drv_status = 'departed';
        $spk->save();
        try {
            $svc->execute($spk->fresh(['fromLonglat', 'destLonglat']), [
                'event' => 'arrived_pabrik',
                'latitude' => 0.0,
                'longitude' => 0.0,
                'actor_loginname' => 'driver1',
            ]);
            $this->error('UNEXPECTED OK');
            return self::FAILURE;
        } catch (ValidationException $e) {
            $this->info('OK rejected: ' . json_encode($e->errors()));
        }

        return self::SUCCESS;
    }
}
