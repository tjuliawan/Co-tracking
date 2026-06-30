<?php

namespace App\Modules\DriverHub\Console;

use App\Modules\DriverHub\Models\SpkTracking;
use Illuminate\Console\Command;

/**
 * Purge baris GPS tracking lama dari drv_tr_spk_tracking.
 *
 * Default: hapus data lebih dari 90 hari.
 * Estimasi volume: ~60.000 baris/hari × 90 hari ≈ 5,4 juta baris → batasi chunk.
 *
 * Jalankan via scheduler:
 *   $schedule->command('drvhub:purge-tracking')->weekly();
 *
 * Atau manual:
 *   php artisan drvhub:purge-tracking
 *   php artisan drvhub:purge-tracking --days=30
 *   php artisan drvhub:purge-tracking --dry-run
 */
class PurgeTrackingCommand extends Command
{
    protected $signature = 'drvhub:purge-tracking
                            {--days=90 : Hapus data lebih dari N hari}
                            {--chunk=1000 : Jumlah baris per batch delete}
                            {--dry-run : Hitung tanpa menghapus}';

    protected $description = 'Hapus data GPS tracking (drv_tr_spk_tracking) yang lebih lama dari N hari';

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

        $count = SpkTracking::query()
            ->where('created_at', '<', $cutoff)
            ->count();

        if ($count === 0) {
            $this->info("Tidak ada data tracking lebih dari {$days} hari.");
            return self::SUCCESS;
        }

        if ($isDry) {
            $this->warn("[DRY RUN] {$count} baris tracking sebelum {$cutoff->toDateString()} akan dihapus.");
            return self::SUCCESS;
        }

        $this->info("Menghapus {$count} baris tracking (cutoff: {$cutoff->toDateString()}) dalam chunk {$chunk}...");

        $deleted = 0;
        do {
            $batchCount = SpkTracking::query()
                ->where('created_at', '<', $cutoff)
                ->limit($chunk)
                ->delete();
            $deleted += $batchCount;
            $this->output->write('.');
        } while ($batchCount === $chunk);

        $this->newLine();
        $this->info("Selesai. Total {$deleted} baris dihapus.");
        return self::SUCCESS;
    }
}
