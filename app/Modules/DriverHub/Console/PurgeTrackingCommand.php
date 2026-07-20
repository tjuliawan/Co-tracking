<?php

namespace App\Modules\DriverHub\Console;

use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Models\SpkTracking;
use Illuminate\Console\Command;

/**
 * Purge baris GPS tracking lama dari drv_tr_spk_tracking.
 *
 * Default: hapus data lebih dari 30 hari — HANYA untuk SPK yang sudah
 * closed/cancelled/expired. SPK yang masih issued/accepted/in_progress
 * TIDAK PERNAH disentuh, apapun umur datanya, supaya live map dispatcher
 * (DispatcherTripController::trackingDataJson, di-poll berulang saat trip
 * aktif) tidak pernah kehilangan data trip yang sedang berjalan.
 *
 * Jalankan via scheduler:
 *   Schedule::command('drvhub:purge-tracking')->weekly();
 *
 * Atau manual:
 *   php artisan drvhub:purge-tracking
 *   php artisan drvhub:purge-tracking --days=90
 *   php artisan drvhub:purge-tracking --dry-run
 */
class PurgeTrackingCommand extends Command
{
    protected $signature = 'drvhub:purge-tracking
                            {--days=30 : Hapus data lebih dari N hari (hanya untuk SPK closed/cancelled/expired)}
                            {--chunk=1000 : Jumlah baris per batch delete}
                            {--dry-run : Hitung tanpa menghapus}';

    protected $description = 'Hapus data GPS tracking (drv_tr_spk_tracking) yang lebih lama dari N hari untuk SPK yang sudah selesai';

    private const DONE_STATUSES = [
        Spk::STATUS_CLOSED,
        Spk::STATUS_CANCELLED,
        Spk::STATUS_EXPIRED,
    ];

    public function handle(): int
    {
        $days  = (int) $this->option('days');
        $chunk = (int) $this->option('chunk');
        $isDry = (bool) $this->option('dry-run');

        if ($days < 7) {
            $this->error('Minimum --days adalah 7 untuk mencegah penghapusan data aktif.');
            return self::FAILURE;
        }

        $cutoff = now()->subDays($days);

        $query = fn () => SpkTracking::query()
            ->where('recorded_at', '<', $cutoff)
            ->whereHas('spk', fn ($q) => $q->whereIn('drv_status', self::DONE_STATUSES));

        $count = $query()->count();

        if ($count === 0) {
            $this->info("Tidak ada data tracking SPK selesai yang lebih lama dari {$days} hari.");
            return self::SUCCESS;
        }

        if ($isDry) {
            $this->warn("[DRY RUN] {$count} baris tracking (SPK closed/cancelled/expired) sebelum {$cutoff->toDateString()} akan dihapus.");
            return self::SUCCESS;
        }

        $this->info("Menghapus {$count} baris tracking (cutoff: {$cutoff->toDateString()}) dalam chunk {$chunk}...");

        $deleted = 0;
        do {
            $batchCount = $query()->limit($chunk)->delete();
            $deleted += $batchCount;
            $this->output->write('.');
        } while ($batchCount === $chunk);

        $this->newLine();
        $this->info("Selesai. Total {$deleted} baris dihapus.");
        return self::SUCCESS;
    }
}
