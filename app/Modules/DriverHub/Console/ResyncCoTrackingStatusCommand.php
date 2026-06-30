<?php

namespace App\Modules\DriverHub\Console;

use App\Modules\DriverHub\Models\Spk;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Resync kolom status_co_tracking di RCM.tr_kp_order_DN
 * berdasarkan status aktual SPK di CO Tracking.
 *
 * Semantik:
 *   NULL = tidak pernah masuk CO Tracking (data lama) — kasir boleh proses
 *   0    = sudah diimport ke CO Tracking, belum selesai — kasir diblok
 *   1    = selesai di CO Tracking (scan-close) — kasir boleh proses
 *
 * Gunakan command ini untuk memperbaiki baris yang writebacknya gagal
 * (RCM tidak reachable saat import/scan-close).
 *
 * Jalankan manual:
 *   php artisan drvhub:resync-co-tracking
 *   php artisan drvhub:resync-co-tracking --dry-run
 */
class ResyncCoTrackingStatusCommand extends Command
{
    protected $signature   = 'drvhub:resync-co-tracking
                                {--dry-run : Tampilkan ringkasan tanpa mengubah data RCM}';
    protected $description = 'Resync status_co_tracking di RCM berdasarkan status SPK lokal';

    private const CHUNK = 500;

    public function handle(): int
    {
        $isDry = (bool) $this->option('dry-run');

        if ($isDry) {
            $this->warn('[DRY RUN] Tidak ada perubahan yang akan disimpan ke RCM.');
        }

        $setTo1 = 0;
        $setTo0 = 0;
        $errors = 0;

        // --- Pass 1: SPK closed → status_co_tracking = 1 ---
        $this->line('Pass 1: SPK closed → status_co_tracking = 1 ...');

        Spk::where('drv_status', Spk::STATUS_CLOSED)
            ->chunkById(self::CHUNK, function ($chunk) use ($isDry, &$setTo1, &$errors) {
                $codes = $chunk->pluck('drv_spk_code')->toArray();

                if ($isDry) {
                    // Hitung berapa yang belum = 1 di RCM
                    $count = DB::connection('rcm')
                        ->table('tr_kp_order_DN')
                        ->whereIn('kporderdn_spk', $codes)
                        ->where(fn ($q) => $q->where('status_co_tracking', '!=', 1)->orWhereNull('status_co_tracking'))
                        ->count();
                    $setTo1 += $count;
                    return;
                }

                try {
                    $affected = DB::connection('rcm')
                        ->table('tr_kp_order_DN')
                        ->whereIn('kporderdn_spk', $codes)
                        ->where(fn ($q) => $q->where('status_co_tracking', '!=', 1)->orWhereNull('status_co_tracking'))
                        ->update(['status_co_tracking' => 1]);
                    $setTo1 += $affected;
                } catch (\Throwable $e) {
                    $errors++;
                    Log::error('[ResyncCoTrackingStatusCommand] Pass1 error: ' . $e->getMessage());
                    $this->error('  Error: ' . $e->getMessage());
                }
            }, 'id');

        // --- Pass 2: SPK aktif (belum closed) → perbaiki NULL → 0 ---
        // Hanya sentuh baris yang NULL (import writeback gagal); yang sudah 0 dibiarkan.
        $this->line('Pass 2: SPK aktif dengan status_co_tracking NULL → 0 ...');

        $activeStatuses = [
            Spk::STATUS_ISSUED,
            Spk::STATUS_ACCEPTED,
            Spk::STATUS_IN_PROGRESS,
        ];

        Spk::whereIn('drv_status', $activeStatuses)
            ->chunkById(self::CHUNK, function ($chunk) use ($isDry, &$setTo0, &$errors) {
                $codes = $chunk->pluck('drv_spk_code')->toArray();

                if ($isDry) {
                    $count = DB::connection('rcm')
                        ->table('tr_kp_order_DN')
                        ->whereIn('kporderdn_spk', $codes)
                        ->whereNull('status_co_tracking')
                        ->count();
                    $setTo0 += $count;
                    return;
                }

                try {
                    $affected = DB::connection('rcm')
                        ->table('tr_kp_order_DN')
                        ->whereIn('kporderdn_spk', $codes)
                        ->whereNull('status_co_tracking')
                        ->update(['status_co_tracking' => 0]);
                    $setTo0 += $affected;
                } catch (\Throwable $e) {
                    $errors++;
                    Log::error('[ResyncCoTrackingStatusCommand] Pass2 error: ' . $e->getMessage());
                    $this->error('  Error: ' . $e->getMessage());
                }
            }, 'id');

        // --- Ringkasan ---
        $verb = $isDry ? 'Akan diupdate' : 'Diupdate';
        $this->info("{$verb} {$setTo1} baris → status_co_tracking = 1 (closed)");
        $this->info("{$verb} {$setTo0} baris → status_co_tracking = 0 (aktif, NULL → 0)");

        if ($errors > 0) {
            $this->error("{$errors} chunk gagal diproses. Cek log untuk detail.");
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
