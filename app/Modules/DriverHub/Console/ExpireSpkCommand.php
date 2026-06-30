<?php

namespace App\Modules\DriverHub\Console;

use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Models\SpkMeta;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Bulk-expire SPK yang melewati drv_expires_at tanpa pernah di-scan-open.
 *
 * Jalankan via scheduler:
 *   $schedule->command('drvhub:expire-spk')->everyFifteenMinutes();
 *
 * Atau manual:
 *   php artisan drvhub:expire-spk
 *   php artisan drvhub:expire-spk --dry-run   (lihat tanpa mengubah)
 */
class ExpireSpkCommand extends Command
{
    protected $signature   = 'drvhub:expire-spk {--dry-run : Tampilkan SPK yang akan di-expire tanpa mengubah data}';
    protected $description = 'Tandai SPK "issued" yang sudah melewati expires_at menjadi "expired"';

    public function handle(): int
    {
        $isDry = (bool) $this->option('dry-run');

        // Ambil drv_spk_code semua meta yang sudah expired
        // dan SPK-nya masih berstatus 'issued'.
        $expiredCodes = SpkMeta::query()
            ->where('drv_expires_at', '<', now())
            ->pluck('drv_spk_code')
            ->toArray();

        if (empty($expiredCodes)) {
            $this->info('Tidak ada SPK yang perlu di-expire.');
            return self::SUCCESS;
        }

        $query = Spk::query()
            ->whereIn('drv_spk_code', $expiredCodes)
            ->where('drv_status', Spk::STATUS_ISSUED);

        $count = $query->count();

        if ($count === 0) {
            $this->info('Tidak ada SPK issued yang kadaluarsa saat ini.');
            return self::SUCCESS;
        }

        if ($isDry) {
            $this->warn("[DRY RUN] {$count} SPK akan di-expire:");
            $query->get(['drv_spk_code', 'drv_spk_date', 'rec_areacode'])
                ->each(fn ($row) => $this->line("  - {$row->drv_spk_code} (area: {$row->rec_areacode})"));
            return self::SUCCESS;
        }

        DB::transaction(function () use ($query, $count) {
            $query->update([
                'drv_status'      => Spk::STATUS_EXPIRED,
                'rec_userupdated' => 'scheduler',
            ]);
        });

        $this->info("Berhasil mengubah {$count} SPK ke status 'expired'.");
        return self::SUCCESS;
    }
}
