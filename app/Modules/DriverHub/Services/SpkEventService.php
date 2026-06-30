<?php

namespace App\Modules\DriverHub\Services;

use App\Modules\DriverHub\Models\Longlat;
use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Models\SpkBbm;
use App\Modules\DriverHub\Models\SpkEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Memproses event lapangan SPK (di pabrik/SPBU/depo).
 * Scan-open & scan-close ditangani service terpisah
 * (ScanOpenSpkService / ScanCloseSpkService).
 *
 * Event lapangan:
 *   - arrived_pabrik (radius 200 m vs titik ASAL  / drv_from_code)
 *   - loaded         (radius 200 m vs titik ASAL) → status → 'in_progress'
 *   - arrived_spbu   (radius 200 m vs titik SPBU dari route)        [opsional]
 *   - left_spbu      (radius 200 m vs titik SPBU; butuh BBM submit) [opsional]
 *   - arrived_depo   (radius 200 m vs titik TUJUAN / drv_dest_code)
 *   - unloaded       (radius 200 m vs titik TUJUAN)
 *
 * State machine — bercabang sesuai ada/tidaknya SPBU di route:
 *
 *   Tanpa SPBU:
 *     (accepted,    scan_open)      → arrived_pabrik
 *     (accepted,    arrived_pabrik) → loaded         ⤳ status='in_progress'
 *     (in_progress, loaded)         → arrived_depo
 *     (in_progress, arrived_depo)   → unloaded
 *     (in_progress, unloaded)       → scan_close (ScanCloseSpkService)
 *
 *   Dengan SPBU di route (route->hasFuelStop() == true):
 *     (in_progress, loaded)       → arrived_spbu
 *     (in_progress, arrived_spbu) → left_spbu        ⤳ butuh ≥1 BBM submitted
 *     (in_progress, left_spbu)    → arrived_depo
 *     (sisanya identik dengan tanpa SPBU)
 *
 * Cabang dipilih otomatis dari Spk->route->hasFuelStop() — handheld tidak
 * perlu memilih cabang, cukup tampilkan/sembunyikan tombol SPBU sesuai
 * data route yang sama.
 */
class SpkEventService
{
    public const FIELD_RADIUS_METERS = 200.0;

    public const FIELD_EVENTS = [
        'arrived_pabrik', 'loaded',
        'arrived_spbu',   'left_spbu',
        'arrived_depo',   'unloaded',
    ];

    private const ORIGIN_EVENTS = ['arrived_pabrik', 'loaded'];
    private const SPBU_EVENTS   = ['arrived_spbu', 'left_spbu'];
    private const DEST_EVENTS   = ['arrived_depo', 'unloaded'];

    /**
     * @param  array{
     *   event:string, latitude:float, longitude:float, note?:?string,
     *   actor_loginname?:?string,
     *   surat_jalan_no?:?string, tanda_terima_no?:?string,
     *   qty_full?:?float, qty_empty?:?float
     * }  $data
     * @return array{spk:Spk, event:SpkEvent, distance_m:float}
     */
    public function execute(Spk $spk, array $data): array
    {
        $event = (string) ($data['event'] ?? '');
        if (! in_array($event, self::FIELD_EVENTS, true)) {
            throw ValidationException::withMessages([
                'event' => 'Event tidak dikenal untuk endpoint lapangan.',
            ]);
        }

        $spk->loadMissing([
            'events',
            'route.point1', 'route.point2', 'route.point3',
            'route.point4', 'route.point5', 'route.point6',
            'routeOverrides.newPoint',
        ]);

        // Idempotent retry: kalau last event === event yang diminta, kembalikan
        // event eksisting (mis. proof upload gagal lalu user retry seluruh form).
        $lastEvent = $spk->events->sortByDesc('rec_datecreated')->first();
        if ($lastEvent && $lastEvent->drv_event === $event) {
            return [
                'spk'        => $spk->fresh([
                    'driver', 'items', 'meta.pool', 'events',
                    'route.point1', 'route.point2', 'route.point3',
                    'route.point4', 'route.point5', 'route.point6',
                    'routeOverrides.newPoint',
                ]),
                'event'      => $lastEvent,
                'distance_m' => (float) ($lastEvent->drv_distance_m ?? 0),
                'idempotent' => true,
            ];
        }

        $this->assertNextEvent($spk, $event);

        $longlat = $this->resolveReferenceLonglat($spk, $event);

        if (! $longlat) {
            throw ValidationException::withMessages([
                'event' => 'Titik referensi (drv_tr_longlat) tidak terkonfigurasi untuk SPK ini.',
            ])->status(422);
        }

        $distance = $this->haversineMeters(
            (float) $longlat->drv_latitude,
            (float) $longlat->drv_longitude,
            (float) $data['latitude'],
            (float) $data['longitude'],
        );

        if (config('driverhub.enforce_geofence', true) && $distance > self::FIELD_RADIUS_METERS) {
            $refLabel = match (true) {
                in_array($event, self::SPBU_EVENTS,   true) => 'SPBU',
                in_array($event, self::ORIGIN_EVENTS, true) => 'asal',
                default                                     => 'tujuan',
            };
            throw ValidationException::withMessages([
                'location' => sprintf(
                    'Posisi Anda %.1f meter dari titik %s. Harus dalam radius %d meter.',
                    $distance,
                    $refLabel,
                    (int) self::FIELD_RADIUS_METERS,
                ),
            ])->status(422);
        }

        $actor    = (string) ($data['actor_loginname'] ?? 'driver');
        $destCode = $longlat->drv_code_longlat;

        $spkEvent = DB::transaction(function () use ($spk, $event, $data, $distance, $actor, $destCode) {
            if ($event === 'loaded' && $spk->drv_status !== Spk::STATUS_IN_PROGRESS) {
                $spk->drv_status      = Spk::STATUS_IN_PROGRESS;
                $spk->rec_userupdated = $actor;
                $spk->save();
            }

            return SpkEvent::create([
                'drv_spk_code'        => $spk->drv_spk_code,
                'drv_event'           => $event,
                'drv_dest_code'       => $destCode,
                'drv_latitude'        => $data['latitude'],
                'drv_longitude'       => $data['longitude'],
                'drv_distance_m'      => $distance,
                'drv_surat_jalan_no'  => $event === 'loaded'   ? ($data['surat_jalan_no']  ?? null) : null,
                'drv_tanda_terima_no' => $event === 'unloaded' ? ($data['tanda_terima_no'] ?? null) : null,
                'drv_qty_full'        => $data['qty_full']  ?? null,
                'drv_qty_empty'       => $data['qty_empty'] ?? null,
                'drv_actor_loginname' => $actor,
                'drv_note'            => $data['note'] ?? null,
                'rec_areacode'        => (string) $spk->rec_areacode,
                'rec_comcode'         => (string) $spk->rec_comcode,
            ]);
        });

        return [
            'spk'        => $spk->fresh([
                    'driver', 'items', 'meta.pool', 'events',
                    'route.point1', 'route.point2', 'route.point3',
                    'route.point4', 'route.point5', 'route.point6',
                    'routeOverrides.newPoint',
                ]),
            'event'      => $spkEvent,
            'distance_m' => $distance,
        ];
    }

    /**
     * Pastikan event yang diminta adalah event berikutnya yang sah berdasarkan
     * (drv_status, last drv_tr_spk_event). State machine 3-cabang:
     *
     *   A. Tanpa SPBU       : loaded → arrived_depo → unloaded → [scan_close]
     *   B. SPBU sebelum DEPO: loaded → arrived_spbu → left_spbu → arrived_depo → unloaded
     *   C. SPBU setelah DEPO: loaded → arrived_depo → unloaded → arrived_spbu → left_spbu
     *
     * Cabang dipilih dari posisi SPBU vs DEPO di effectiveRoutePoints().
     */
    private function assertNextEvent(Spk $spk, string $event): void
    {
        $status       = (string) $spk->drv_status;
        $last         = $spk->events->sortByDesc('rec_datecreated')->first();
        $lastE        = $last?->drv_event;
        $hasFuelStop  = $this->routeHasFuelStop($spk);
        $spbuAfterDepo = $hasFuelStop && $spk->routeSpbuAfterDepo();

        $next = match (true) {
            // ── Prabrik (sama di semua cabang) ──────────────────────────
            $status === Spk::STATUS_ACCEPTED    && $lastE === 'scan_open'      => 'arrived_pabrik',
            $status === Spk::STATUS_ACCEPTED    && $lastE === 'arrived_pabrik' => 'loaded',

            // ── Cabang C: SPBU SETELAH DEPO ─────────────────────────────
            $spbuAfterDepo && $status === Spk::STATUS_IN_PROGRESS && $lastE === 'loaded'       => 'arrived_depo',
            $spbuAfterDepo && $status === Spk::STATUS_IN_PROGRESS && $lastE === 'arrived_depo' => 'unloaded',
            $spbuAfterDepo && $status === Spk::STATUS_IN_PROGRESS && $lastE === 'unloaded'     => 'arrived_spbu',
            $spbuAfterDepo && $status === Spk::STATUS_IN_PROGRESS && $lastE === 'arrived_spbu' => 'left_spbu',

            // ── Cabang B: SPBU SEBELUM DEPO ─────────────────────────────
            $hasFuelStop && $status === Spk::STATUS_IN_PROGRESS && $lastE === 'loaded'       => 'arrived_spbu',
            $hasFuelStop && $status === Spk::STATUS_IN_PROGRESS && $lastE === 'arrived_spbu' => 'left_spbu',
            $hasFuelStop && $status === Spk::STATUS_IN_PROGRESS && $lastE === 'left_spbu'    => 'arrived_depo',
            $hasFuelStop && $status === Spk::STATUS_IN_PROGRESS && $lastE === 'arrived_depo' => 'unloaded',

            // ── Cabang A: Tanpa SPBU ─────────────────────────────────────
            $status === Spk::STATUS_IN_PROGRESS && $lastE === 'loaded'       => 'arrived_depo',
            $status === Spk::STATUS_IN_PROGRESS && $lastE === 'arrived_depo' => 'unloaded',

            default => null,
        };

        if ($next === null) {
            throw ValidationException::withMessages([
                'event' => sprintf(
                    'Tidak ada event lapangan yang sah dari status="%s", last_event="%s".',
                    $status,
                    $lastE ?? '(none)',
                ),
            ])->status(422);
        }

        if ($next !== $event) {
            throw ValidationException::withMessages([
                'event' => sprintf(
                    'Transisi tidak valid: dari (status="%s", last="%s") hanya boleh ke "%s". Diminta: "%s".',
                    $status,
                    $lastE ?? '(none)',
                    $next,
                    $event,
                ),
            ])->status(422);
        }

        // ─── Prereq locks ────────────────────────────────────────────────
        // 1. arrived_depo: event 'loaded' wajib punya surat jalan + foto.
        //    Cari event 'loaded' dari collection (bukan hanya $last) agar benar
        //    di cabang B di mana $last saat ini adalah 'left_spbu'.
        if ($event === 'arrived_depo') {
            $loadedEvent = $spk->events->sortByDesc('rec_datecreated')
                ->firstWhere('drv_event', 'loaded');
            if ($loadedEvent) {
                $this->assertProofComplete($loadedEvent, 'loaded', 'drv_surat_jalan_no', 'surat jalan');
            }
        }

        // 2. left_spbu: minimal 1 BBM log sudah submitted.
        if ($event === 'left_spbu') {
            $hasBbm = SpkBbm::query()
                ->where('drv_spk_code', $spk->drv_spk_code)
                ->exists();
            if (! $hasBbm) {
                throw ValidationException::withMessages([
                    'event' => 'Form pengisian BBM belum di-submit. Wajib submit BBM sebelum keluar SPBU.',
                ])->status(422);
            }
        }
    }

    /**
     * Cek apakah route SPK ini (dengan override efektif) memiliki titik SPBU.
     * SPK tanpa route_vhcl_code selalu mengikuti cabang TANPA SPBU.
     */
    private function routeHasFuelStop(Spk $spk): bool
    {
        if (! $spk->drv_route_vhcl_code || ! $spk->route) {
            return false;
        }
        return collect($spk->effectiveRoutePoints())
            ->contains(fn (Longlat $p) => $p->isFuelStop());
    }

    /**
     * Pilih titik referensi geofence sesuai event, dari effective route points.
     * Override yang sudah disetujui SPV otomatis tersubstitusi di sini sehingga
     * driver divalidasi ke titik baru, bukan titik template ms_route.
     *
     *   - origin events  → titik PABRIK dalam effective route
     *   - dest   events  → titik DEPO dalam effective route
     *   - spbu   events  → titik SPBU pertama dalam effective route
     */
    private function resolveReferenceLonglat(Spk $spk, string $event): ?Longlat
    {
        $effectivePoints = collect($spk->effectiveRoutePoints());

        if (in_array($event, self::ORIGIN_EVENTS, true)) {
            return $effectivePoints->first(fn (Longlat $p) => $p->drv_codedesc === Longlat::CODEDESC_PABRIK);
        }
        if (in_array($event, self::DEST_EVENTS, true)) {
            return $effectivePoints->first(fn (Longlat $p) => $p->drv_codedesc === Longlat::CODEDESC_DEPO);
        }
        if (in_array($event, self::SPBU_EVENTS, true)) {
            return $effectivePoints->first(fn (Longlat $p) => $p->isFuelStop());
        }
        return null;
    }

    /**
     * Validasi event sebelumnya (mis. 'loaded') punya doc number + ≥1 bukti foto.
     */
    private function assertProofComplete(SpkEvent $event, string $expectedEvent, string $docField, string $docLabel): void
    {
        if ($event->drv_event !== $expectedEvent) {
            return;
        }
        if (empty($event->{$docField})) {
            throw ValidationException::withMessages([
                'event' => "Nomor {$docLabel} belum diisi pada event '{$expectedEvent}'.",
            ])->status(422);
        }
        $hasPhoto = $event->proofs()
            ->where('drv_type', 'photo')
            ->exists();
        if (! $hasPhoto) {
            throw ValidationException::withMessages([
                'event' => "Foto bukti pada event '{$expectedEvent}' belum diunggah.",
            ])->status(422);
        }
    }

    private function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6_371_000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) ** 2;
        return $earthRadius * (2 * atan2(sqrt($a), sqrt(1 - $a)));
    }
}
