<?php

namespace App\Modules\DriverHub\Services;

use App\Modules\DriverHub\Models\Longlat;
use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Models\SpkBbm;
use App\Modules\DriverHub\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Membuat record BBM (drv_tr_spk_bbm) untuk SPK yang sedang di SPBU.
 *
 * Pre-condition:
 *   - SPK status = 'in_progress'
 *   - Event terakhir SPK = 'arrived_spbu' (driver sudah konfirmasi masuk SPBU)
 *   - drv_spbu_code valid dan termasuk dalam route SPK
 *
 * Setelah BBM ter-insert, driver baru bisa tap "Keluar SPBU"
 * (event left_spbu). Validasi itu ada di SpkEventService::assertNextEvent.
 *
 * Status approval default: 'pending' — dispatcher review di web panel.
 */
class SpkBbmService
{
    /**
     * @param  array{
     *   spbu_code:string,
     *   jenis_bbm:string,
     *   liter:float,
     *   harga_per_liter:float,
     *   km_meter?:?int,
     * }  $data
     * @return array{spk:Spk, bbm:SpkBbm}
     */
    public function execute(Spk $spk, User $actor, array $data): array
    {
        $spk->loadMissing([
            'events',
            'route.point1', 'route.point2', 'route.point3',
            'route.point4', 'route.point5', 'route.point6',
        ]);

        $this->assertSpkAtSpbu($spk);
        $this->assertSpbuInRoute($spk, $data['spbu_code']);

        $liter  = (float) $data['liter'];
        $harga  = (float) $data['harga_per_liter'];
        $jenis  = $data['jenis_bbm'];

        if (! $spk->drv_wajib_bbm) {
            $liter = 1.0;
            $harga = 1.0;
            $jenis = 'solar';
        }

        if ($liter <= 0 || $liter > 1_000) {
            throw ValidationException::withMessages([
                'liter' => 'Jumlah liter tidak valid. Masukkan antara 0,1 hingga 1.000 liter per pengisian.',
            ])->status(422);
        }
        if ($harga <= 0 || $harga > 50_000) {
            throw ValidationException::withMessages([
                'harga_per_liter' => 'Harga per liter tidak valid. Masukkan nilai antara Rp 1 hingga Rp 50.000 per liter.',
            ])->status(422);
        }

        $total  = round($liter * $harga, 2);

        $bbm = DB::transaction(fn () => SpkBbm::create([
            'drv_spk_code'          => $spk->drv_spk_code,
            'drv_spbu_code'         => $data['spbu_code'],
            'drv_jenis_bbm'         => $jenis,
            'drv_liter'             => $liter,
            'drv_harga_per_liter'   => $harga,
            'drv_total'             => $total,
            'drv_km_meter'          => $data['km_meter'] ?? null,
            'drv_approval_status'   => SpkBbm::APPROVAL_PENDING,
            'rec_areacode'          => (string) $spk->rec_areacode,
            'rec_comcode'           => (string) $spk->rec_comcode,
            'rec_usercreated'       => $actor->usr_loginname,
            'rec_userupdated'       => $actor->usr_loginname,
        ]));

        return [
            'spk' => $spk->fresh([
                'driver', 'items', 'meta.pool', 'events', 'bbmLogs',
                'route.point1', 'route.point2', 'route.point3',
                'route.point4', 'route.point5', 'route.point6',
                'routeOverrides.newPoint',
            ]),
            'bbm' => $bbm,
        ];
    }

    private function assertSpkAtSpbu(Spk $spk): void
    {
        if ($spk->drv_status !== Spk::STATUS_IN_PROGRESS) {
            throw ValidationException::withMessages([
                'spk' => 'BBM hanya bisa dicatat saat SPK in_progress.',
            ])->status(422);
        }

        $last = $spk->events->sortByDesc('rec_datecreated')->first();
        if (! $last || $last->drv_event !== 'arrived_spbu') {
            throw ValidationException::withMessages([
                'spk' => 'Driver belum konfirmasi "Sampai SPBU". Lakukan tap "Sampai SPBU" dulu.',
            ])->status(422);
        }
    }

    private function assertSpbuInRoute(Spk $spk, string $spbuCode): void
    {
        if (! $spk->route) {
            throw ValidationException::withMessages([
                'spbu_code' => 'SPK ini tidak memiliki master route yang ter-attach.',
            ])->status(422);
        }

        // Pakai effectiveRoutePoints() agar route override yang sudah disetujui
        // SPV ikut diperhitungkan (mis. SPBU pindah titik via override).
        $fuelCodes = array_map(
            fn (Longlat $p) => $p->drv_code_longlat,
            array_filter($spk->effectiveRoutePoints(), fn (Longlat $p) => $p->isFuelStop())
        );

        if (! in_array($spbuCode, $fuelCodes, true)) {
            throw ValidationException::withMessages([
                'spbu_code' => "SPBU '{$spbuCode}' bukan bagian dari route SPK ini.",
            ])->status(422);
        }
    }
}
