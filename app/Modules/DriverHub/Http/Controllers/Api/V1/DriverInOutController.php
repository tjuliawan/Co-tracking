<?php

namespace App\Modules\DriverHub\Http\Controllers\Api\V1;

use App\Modules\DriverHub\Models\DriverInOutControl;
use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Services\CheckinService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;

/**
 * API check-in/out driver (drv_inout_controll).
 *
 * Endpoint:
 *   GET  /inout/status   → status modal Home (perlu checkin? ada SPK aktif?)
 *   POST /inout/checkin  → driver scan QR Pool untuk check-in
 *   POST /inout/skip     → driver pilih "Nanti Saja" di modal checkin
 *
 * CATATAN: tombol "Scan SPK" TIDAK digerbang oleh status ini (keputusan
 * bisnis — supaya tidak ada perselisihan operasional). Modal checkin
 * murni pengingat; register_status hanya untuk pencatatan/laporan.
 */
class DriverInOutController extends Controller
{
    public function __construct(
        private readonly CheckinService $checkinService,
    ) {
    }

    public function status(Request $request): JsonResponse
    {
        $user = $request->user();
        $actor = (string) $user->usr_loginname;

        $control = DriverInOutControl::query()->firstOrCreate(
            ['driver_id' => $user->id],
            [
                'register_status' => DriverInOutControl::REGISTER_OUT,
                'rec_usercreate'   => $actor,
                'rec_userupdated'  => $actor,
            ],
        );

        $hasActiveSpk = Spk::query()
            ->where('drv_driver_id', $user->id)
            ->whereIn('drv_status', [Spk::STATUS_ACCEPTED, Spk::STATUS_IN_PROGRESS])
            ->exists();

        // Belum checkin = register_status apa pun SELAIN "in" (OUT maupun
        // SKIPPED keduanya masih perlu diingatkan lagi tiap Home dibuka).
        $needsCheckin = ! $hasActiveSpk && $control->register_status !== DriverInOutControl::REGISTER_IN;

        return response()->json([
            'success' => true,
            'message' => null,
            'errors'  => null,
            'data'    => [
                'has_active_spk'  => $hasActiveSpk,
                'register_status' => (int) $control->register_status,
                'last_spk_status' => $control->last_spk_status,
                'needs_checkin'   => $needsCheckin,
            ],
        ]);
    }

    public function checkin(Request $request): JsonResponse
    {
        $data = $request->validate([
            // max:40 — cukup untuk kode pool mentah (drv_code_longlat, ≤20 char,
            // input manual/fallback) MAUPUN token QR rotasi (Str::random(32),
            // drv_checkin_qr_token.token).
            'pool_code' => ['required', 'string', 'max:40'],
            'latitude'  => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        try {
            $result = $this->checkinService->execute($request->user(), [
                'pool_code' => $data['pool_code'],
                'latitude'  => (float) $data['latitude'],
                'longitude' => (float) $data['longitude'],
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->validator->errors()->first() ?: 'Validasi gagal.',
                'errors'  => $e->validator->errors()->toArray(),
            ], $e->status);
        }

        $control = $result['control'];

        return response()->json([
            'success'    => true,
            'message'    => ($result['idempotent'] ?? false) ? 'Anda sudah check-in.' : 'Check-in berhasil.',
            'distance_m' => round($result['distance_m'], 2),
            'idempotent' => (bool) ($result['idempotent'] ?? false),
            'data'       => [
                'register_status'   => (int) $control->register_status,
                'checkin_at'        => optional($control->checkin_at)->toIso8601String(),
                'checkin_pool_code' => $control->checkin_pool_code,
            ],
            'errors'     => null,
        ]);
    }

    public function skip(Request $request): JsonResponse
    {
        $result = $this->checkinService->skip($request->user());
        $control = $result['control'];

        return response()->json([
            'success' => true,
            'message' => 'Check-in ditunda.',
            'data'    => [
                'register_status' => (int) $control->register_status,
            ],
            'errors'  => null,
        ]);
    }
}
