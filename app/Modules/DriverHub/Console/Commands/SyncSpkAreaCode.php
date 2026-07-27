<?php

namespace App\Modules\DriverHub\Console\Commands;

use Illuminate\Console\Command;
use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Models\SpkBbm;
use Illuminate\Support\Facades\DB;

class SyncSpkAreaCode extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'drvhub:sync-areacode';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Backfill empty rec_areacode in drv_tr_spk_h and drv_tr_spk_bbm from RCM tr_kp_order_DN';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting backfill for empty rec_areacode...');

        // Backfill SPKs
        $spks = Spk::withoutGlobalScope('area')
            ->where(function($q) {
                $q->whereNull('rec_areacode')->orWhere('rec_areacode', '');
            })
            ->get();

        $this->info('Found ' . $spks->count() . ' SPK(s) to update.');

        $updatedCount = 0;
        foreach ($spks->chunk(100) as $chunk) {
            $spkCodes = $chunk->pluck('drv_spk_code')->toArray();

            // Fetch from RCM
            $rcmData = DB::connection('rcm')
                ->table('tr_kp_order_DN')
                ->whereIn('kporderdn_spk', $spkCodes)
                ->select('kporderdn_spk', 'rec_areacode')
                ->get()
                ->keyBy('kporderdn_spk');

            foreach ($chunk as $spk) {
                if ($rcmData->has($spk->drv_spk_code)) {
                    $areaCode = $rcmData->get($spk->drv_spk_code)->rec_areacode;
                    if (!empty($areaCode)) {
                        $spk->update(['rec_areacode' => $areaCode]);
                        $updatedCount++;
                    }
                }
            }
        }
        $this->info("Updated {$updatedCount} SPK records.");

        // Backfill BBMs
        $bbms = SpkBbm::withoutGlobalScope('area')
            ->where(function($q) {
                $q->whereNull('rec_areacode')->orWhere('rec_areacode', '');
            })
            ->get();
        
        $this->info('Found ' . $bbms->count() . ' BBM(s) to update.');
        $updatedBbmCount = 0;

        foreach ($bbms->chunk(100) as $chunk) {
            $spkCodes = $chunk->pluck('drv_spk_code')->unique()->toArray();
            
            // Get areas from our own DB since we just synced it
            $spkAreas = Spk::withoutGlobalScope('area')
                ->whereIn('drv_spk_code', $spkCodes)
                ->select('drv_spk_code', 'rec_areacode')
                ->get()
                ->keyBy('drv_spk_code');

            foreach ($chunk as $bbm) {
                if ($spkAreas->has($bbm->drv_spk_code)) {
                    $areaCode = $spkAreas->get($bbm->drv_spk_code)->rec_areacode;
                    if (!empty($areaCode)) {
                        $bbm->update(['rec_areacode' => $areaCode]);
                        $updatedBbmCount++;
                    }
                }
            }
        }
        $this->info("Updated {$updatedBbmCount} BBM records.");

        $this->info('Backfill completed successfully.');
    }
}
