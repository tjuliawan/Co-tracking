<?php

namespace App\Modules\DriverHub\Http\Controllers\Api\V1;

use App\Modules\DriverHub\Http\Resources\SpkResource;
use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Models\SpkCloseRequest;
use App\Modules\DriverHub\Models\SpkEvent;
use App\Modules\DriverHub\Services\ScanCloseSpkService;
use App\Modules\DriverHub\Services\ScanOpenSpkService;
use App\Modules\DriverHub\Services\SpkBbmService;
use App\Modules\DriverHub\Services\SpkEventService;
use App\Modules\DriverHub\Services\StoreSpkProofService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;

/**
 * API SPK (table modern drv_tr_spk).
 *
 * Endpoint:
 *   GET  /spk                       → list SPK driver yang login (default hide 'issued')
 *   GET  /spk/{code}                → detail SPK
 *   POST /spk/scan-open             → driver klaim SPK di pool
 *   POST /spk/{code}/scan-close     → driver tutup SPK di pool
 *   POST /spk/{code}/event          → konfirmasi event lapangan (radius 50m)
 *   POST /spk/{code}/bbm            → submit form pengisian BBM (saat di SPBU)
 */
class SpkController extends Controller
{
    public function __construct(
        private readonly SpkEventService $eventService,
        private readonly ScanOpenSpkService $scanOpenService,
        private readonly ScanCloseSpkService $scanCloseService,
        private readonly StoreSpkProofService $proofService,
        private readonly SpkBbmService $bbmService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $user   = $request->user();
        $status = (string) $request->query('status', '');

        $q = Spk::query()
            ->with([
                'meta.pool',
                'fromLonglat', 'destLonglat',
                'route.point1', 'route.point2', 'route.point3',
                'route.point4', 'route.point5', 'route.point6',
                'routeOverrides.newPoint',
            ])
            ->where('drv_driver_id', $user->id)
            ->orderByDesc('drv_spk_date');

        if ($status !== '') {
            // Client meminta status spesifik — hormati apa pun (termasuk 'issued'
            // untuk kebutuhan internal dispatcher / debug).
            $q->where('drv_status', $status);
        } else {
            // Default: SPK dengan status 'issued' DISEMBUNYIKAN dari driver.
            // Driver baru "lihat" SPK setelah scan-open di pool (status
            // berubah ke 'accepted' via SpkController::scanOpen).
            $q->where('drv_status', '!=', Spk::STATUS_ISSUED);
        }

        $items = $q->limit(100)->get();

        return response()->json([
            'success' => true,
            'data'    => SpkResource::collection($items),
        ]);
    }

    public function show(Request $request, string $code): JsonResponse
    {
        $spk = $this->findByCodeOrFail($code);

        // Driver hanya boleh lihat SPK miliknya.
        if ((int) $spk->drv_driver_id !== (int) $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'SPK ini bukan milik Anda.',
            ], 403);
        }

        $spk->load([
            'driver', 'items',
            'meta.pool',
            'fromLonglat', 'destLonglat',
            'route.point1', 'route.point2', 'route.point3',
            'route.point4', 'route.point5', 'route.point6',
            'routeOverrides.newPoint',
            'events'       => fn ($q) => $q->orderBy('rec_datecreated'),
            'bbmLogs'      => fn ($q) => $q->orderBy('rec_datecreated'),
            'closeRequest',
        ]);

        return response()->json([
            'success' => true,
            'data'    => new SpkResource($spk),
        ]);
    }

    public function storeEvent(Request $request, string $code): JsonResponse
    {
        $event = (string) $request->input('event', '');

        $data = $request->validate([
            'event'           => ['required', 'string', 'in:arrived_pabrik,loaded,arrived_spbu,left_spbu,arrived_depo,unloaded'],
            'latitude'        => ['required', 'numeric', 'between:-90,90'],
            'longitude'       => ['required', 'numeric', 'between:-180,180'],
            'note'            => ['nullable', 'string', 'max:500'],
            'surat_jalan_no'  => [$event === 'loaded'   ? 'required' : 'nullable', 'string', 'max:50'],
            'tanda_terima_no' => [$event === 'unloaded' ? 'required' : 'nullable', 'string', 'max:50'],
            'qty_full'        => ['nullable', 'numeric', 'min:0'],
            'qty_empty'       => ['nullable', 'numeric', 'min:0'],
        ]);

        $spk = $this->findByCodeOrFail($code);

        if ((int) $spk->drv_driver_id !== (int) $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'SPK ini bukan milik Anda.',
            ], 403);
        }

        try {
            $result = $this->eventService->execute($spk, [
                'event'           => $data['event'],
                'latitude'        => (float) $data['latitude'],
                'longitude'       => (float) $data['longitude'],
                'note'            => $data['note'] ?? null,
                'surat_jalan_no'  => $data['surat_jalan_no'] ?? null,
                'tanda_terima_no' => $data['tanda_terima_no'] ?? null,
                'qty_full'        => isset($data['qty_full'])  ? (float) $data['qty_full']  : null,
                'qty_empty'       => isset($data['qty_empty']) ? (float) $data['qty_empty'] : null,
                'actor_loginname' => $request->user()->usr_loginname,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->validator->errors()->first() ?: 'Validasi gagal.',
                'errors'  => $e->validator->errors()->toArray(),
            ], $e->status);
        }

        return response()->json([
            'success'    => true,
            'message'    => ! empty($result['idempotent']) ? 'Event sudah pernah dikonfirmasi.' : 'Event berhasil dikonfirmasi.',
            'idempotent' => ! empty($result['idempotent']),
            'distance_m' => round($result['distance_m'], 2),
            'data'       => new SpkResource($result['spk']),
        ]);
    }

    /**
     * POST /spk/scan-open
     * Body: { qr_token? OR manual_code?, latitude, longitude, vehicle_code? }
     * Driver klaim SPK di pool.
     */
    public function scanOpen(Request $request): JsonResponse
    {
        $data = $request->validate([
            'qr_token'     => ['nullable', 'string', 'max:40'],
            'manual_code'  => ['nullable', 'string', 'max:40'],
            'latitude'     => ['required', 'numeric', 'between:-90,90'],
            'longitude'    => ['required', 'numeric', 'between:-180,180'],
            'vehicle_code' => ['nullable', 'string', 'max:20'],
        ]);

        if (empty($data['qr_token']) && empty($data['manual_code'])) {
            return response()->json([
                'success' => false,
                'message' => 'qr_token atau manual_code wajib diisi.',
                'errors'  => ['code' => ['qr_token atau manual_code wajib diisi.']],
            ], 422);
        }

        try {
            $result = $this->scanOpenService->execute($request->user(), [
                'qr_token'     => $data['qr_token']    ?? null,
                'manual_code'  => $data['manual_code'] ?? null,
                'latitude'     => (float) $data['latitude'],
                'longitude'    => (float) $data['longitude'],
                'vehicle_code' => $data['vehicle_code'] ?? null,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->validator->errors()->first() ?: 'Validasi gagal.',
                'errors'  => $e->validator->errors()->toArray(),
            ], $e->status);
        }

        return response()->json([
            'success'    => true,
            'message'    => ($result['idempotent'] ?? false) ? 'SPK sudah diklaim sebelumnya.' : 'SPK berhasil dibuka.',
            'idempotent' => (bool) ($result['idempotent'] ?? false),
            'distance_m' => round($result['distance_m'], 2),
            'data'       => new SpkResource($result['spk']),
        ]);
    }

    /**
     * POST /spk/{code}/scan-close
     * Body: { qr_token, latitude, longitude, note? }
     * Driver kembali ke pool & menutup SPK setelah event 'unloaded'.
     */
    public function scanClose(Request $request, string $code): JsonResponse
    {
        $data = $request->validate([
            'qr_token'       => ['nullable', 'string', 'max:40'],
            'latitude'       => ['required', 'numeric', 'between:-90,90'],
            'longitude'      => ['required', 'numeric', 'between:-180,180'],
            'note'           => ['nullable', 'string', 'max:500'],
            'nomor_rekening' => ['nullable', 'string', 'max:50'],
        ]);

        $spk = $this->findByCodeOrFail($code);

        if ((int) $spk->drv_driver_id !== (int) $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'SPK ini bukan milik Anda.',
            ], 403);
        }

        // Konsistensi opsional: kalau qr_token dikirim, harus cocok dengan SPK ini.
        // Kalau kosong (user manual ketik kode SPK), URL path + ownership sudah
        // cukup menjamin identifikasi.
        $spk->loadMissing('meta');
        $providedQr = (string) ($data['qr_token'] ?? '');
        if ($providedQr !== '' && (! $spk->meta || (string) $spk->meta->drv_qr_token !== $providedQr)) {
            return response()->json([
                'success' => false,
                'message' => 'QR token tidak cocok dengan SPK ini.',
            ], 422);
        }

        try {
            $result = $this->scanCloseService->execute($request->user(), [
                'qr_token'       => $providedQr !== '' ? $providedQr : (string) $spk->meta?->drv_qr_token,
                'latitude'       => (float) $data['latitude'],
                'longitude'      => (float) $data['longitude'],
                'note'           => $data['note'] ?? null,
                'nomor_rekening' => $data['nomor_rekening'] ?? null,
            ]);
        } catch (ValidationException $e) {
            $errors      = $e->validator->errors()->toArray();
            $firstMsg    = $e->validator->errors()->first() ?: 'Validasi gagal.';
            // Deteksi error "CO tracking belum selesai" — Android akan menawarkan
            // opsi "Minta Approval Dispatcher" sebagai fallback.
            $isIncomplete = isset($errors['incomplete_co_tracking']);
            return response()->json([
                'success'    => false,
                'message'    => $firstMsg,
                'error_type' => $isIncomplete ? 'incomplete_co_tracking' : null,
                'errors'     => $errors,
            ], $e->status);
        }

        return response()->json([
            'success'    => true,
            'message'    => 'SPK ditutup.',
            'distance_m' => round($result['distance_m'], 2),
            'data'       => new SpkResource($result['spk']),
        ]);
    }

    /**
     * POST /spk/{code}/event/{eventId}/proof
     * Multipart: file (image), type (photo|signature).
     */
    public function storeProof(Request $request, string $code, int $eventId): JsonResponse
    {
        // Catatan: pakai `mimes` (berbasis ekstensi/Content-Type) bukan `image`
        // (yang melakukan finfo_file pada file fisik). Saat akses lewat tunnel
        // (Cloudflare/ngrok) + PHP built-in server, kadang body multipart
        // didekode dengan transfer-encoding chunked sehingga finfo membaca
        // mime sebagai application/octet-stream → `image` selalu 422.
        // StoreSpkProofService di bawah masih melakukan validasi mime lebih
        // lanjut, jadi tetap aman.
        $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'], // 8 MB
            'type' => ['required', 'string', 'in:photo,signature'],
        ]);

        $spk = $this->findByCodeOrFail($code);

        if ((int) $spk->drv_driver_id !== (int) $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'SPK ini bukan milik Anda.',
            ], 403);
        }

        /** @var SpkEvent|null $event */
        $event = SpkEvent::query()
            ->where('id', $eventId)
            ->where('drv_spk_code', $spk->drv_spk_code)
            ->first();

        if (! $event) {
            return response()->json([
                'success' => false,
                'message' => 'Event tidak ditemukan untuk SPK ini.',
            ], 404);
        }

        try {
            $proof = $this->proofService->execute(
                $spk,
                $event,
                $request->file('file'),
                [
                    'type'            => (string) $request->input('type'),
                    'actor_loginname' => (string) $request->user()->usr_loginname,
                ],
            );
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->validator->errors()->first() ?: 'Validasi gagal.',
                'errors'  => $e->validator->errors()->toArray(),
            ], $e->status);
        }

        return response()->json([
            'success' => true,
            'message' => 'Bukti tersimpan.',
            'data'    => [
                'id'             => $proof->id,
                'drv_event_id'   => $proof->drv_event_id,
                'drv_type'       => $proof->drv_type,
                'drv_mime'       => $proof->drv_mime,
                'drv_size_bytes' => $proof->drv_size_bytes,
            ],
        ], 201);
    }

    /**
     * POST /api/v1/driver-hub/spk/{code}/close-request
     * Driver mengajukan permohonan force-close karena CO tracking belum selesai.
     * Idempotent: kalau sudah ada permohonan pending, kembalikan yang ada.
     */
    public function createCloseRequest(Request $request, string $code): JsonResponse
    {
        $spk = $this->findByCodeOrFail($code);

        if ((int) $spk->drv_driver_id !== (int) $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'SPK ini bukan milik Anda.'], 403);
        }

        if ($spk->drv_status === Spk::STATUS_CLOSED) {
            return response()->json(['success' => false, 'message' => 'SPK sudah ditutup.'], 422);
        }

        if (! in_array($spk->drv_status, [Spk::STATUS_ACCEPTED, Spk::STATUS_IN_PROGRESS])) {
            return response()->json([
                'success' => false,
                'message' => "SPK dengan status '{$spk->drv_status}' tidak bisa diajukan close request.",
            ], 422);
        }

        $data = $request->validate([
            'reason'         => ['nullable', 'string', 'max:500'],
            'latitude'       => ['required', 'numeric', 'between:-90,90'],
            'longitude'      => ['required', 'numeric', 'between:-180,180'],
            'nomor_rekening' => ['nullable', 'string', 'max:50'],
        ]);

        // Idempotent: kembalikan request pending yang sudah ada.
        $existing = SpkCloseRequest::where('drv_spk_code', $spk->drv_spk_code)
            ->where('drv_status', SpkCloseRequest::STATUS_PENDING)
            ->first();

        if ($existing) {
            return response()->json([
                'success' => true,
                'message' => 'Permintaan close sudah ada dan sedang menunggu persetujuan.',
                'data'    => $this->presentCloseRequest($existing),
            ]);
        }

        $spk->loadMissing('events');
        $lastEvent = $spk->events->sortByDesc('rec_datecreated')->first()?->drv_event;

        $closeReq = SpkCloseRequest::create([
            'drv_spk_code'      => $spk->drv_spk_code,
            'drv_driver_id'     => $request->user()->id,
            'drv_reason'        => $data['reason'] ?? null,
            'drv_last_event'    => $lastEvent,
            'drv_status'        => SpkCloseRequest::STATUS_PENDING,
            'drv_latitude'      => $data['latitude'],
            'drv_longitude'     => $data['longitude'],
            'drv_nomor_rekening' => $data['nomor_rekening'] ?? null,
            'rec_usercreated'   => $request->user()->usr_loginname,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Permintaan close dikirim. Menunggu persetujuan dispatcher.',
            'data'    => $this->presentCloseRequest($closeReq),
        ], 201);
    }

    /**
     * GET /api/v1/driver-hub/spk/{code}/close-request/status
     * Driver polling status permohonan close request terakhir.
     */
    public function closeRequestStatus(Request $request, string $code): JsonResponse
    {
        $spk = $this->findByCodeOrFail($code);

        if ((int) $spk->drv_driver_id !== (int) $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'SPK ini bukan milik Anda.'], 403);
        }

        $req = SpkCloseRequest::where('drv_spk_code', $spk->drv_spk_code)
            ->orderByDesc('rec_datecreated')
            ->first();

        if (! $req) {
            return response()->json(['success' => false, 'message' => 'Tidak ada permintaan close untuk SPK ini.'], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $this->presentCloseRequest($req),
        ]);
    }

    private function presentCloseRequest(SpkCloseRequest $req): array
    {
        return [
            'id'                => $req->id,
            'drv_spk_code'      => $req->drv_spk_code,
            'drv_status'        => $req->drv_status,
            'drv_last_event'    => $req->drv_last_event,
            'drv_reject_reason' => $req->drv_reject_reason,
            'drv_approved_by'   => $req->drv_approved_by,
            'drv_approved_at'   => optional($req->drv_approved_at)->toIso8601String(),
            'created_at'        => optional($req->rec_datecreated)->toIso8601String(),
        ];
    }

    private function findByCodeOrFail(string $code): Spk
    {
        $spk = Spk::query()->where('drv_spk_code', $code)->first();
        abort_if(! $spk, 404, 'SPK tidak ditemukan.');
        return $spk;
    }

    /**
     * POST /spk/{code}/bbm
     * Body: { spbu_code, jenis_bbm, liter, harga_per_liter, km_meter? }
     *
     * Driver submit form pengisian BBM saat berada di SPBU. Harus dipanggil
     * SETELAH event 'arrived_spbu' dan SEBELUM event 'left_spbu'. Tombol
     * "Keluar SPBU" di handheld baru aktif setelah endpoint ini mengembalikan
     * 201.
     */
    public function storeBbm(Request $request, string $code): JsonResponse
    {
        $data = $request->validate([
            'spbu_code'       => ['required', 'string', 'max:20'],
            'jenis_bbm'       => ['required', 'string', 'in:solar,pertalite,pertamax,dex'],
            'liter'           => ['required', 'numeric', 'gt:0', 'max:9999.99'],
            'harga_per_liter' => ['required', 'numeric', 'gt:0', 'max:999999.99'],
            'km_meter'        => ['nullable', 'integer', 'min:0'],
        ]);

        $spk = $this->findByCodeOrFail($code);

        if ((int) $spk->drv_driver_id !== (int) $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'SPK ini bukan milik Anda.',
            ], 403);
        }

        try {
            $result = $this->bbmService->execute($spk, $request->user(), [
                'spbu_code'       => $data['spbu_code'],
                'jenis_bbm'       => $data['jenis_bbm'],
                'liter'           => (float) $data['liter'],
                'harga_per_liter' => (float) $data['harga_per_liter'],
                'km_meter'        => isset($data['km_meter']) ? (int) $data['km_meter'] : null,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->validator->errors()->first() ?: 'Validasi gagal.',
                'errors'  => $e->validator->errors()->toArray(),
            ], $e->status);
        }

        return response()->json([
            'success' => true,
            'message' => 'BBM tercatat. Anda sekarang bisa tap "Keluar SPBU".',
            'data'    => [
                'id'                  => $result['bbm']->id,
                'drv_spk_code'        => $result['bbm']->drv_spk_code,
                'drv_spbu_code'       => $result['bbm']->drv_spbu_code,
                'drv_jenis_bbm'       => $result['bbm']->drv_jenis_bbm,
                'drv_liter'           => (float) $result['bbm']->drv_liter,
                'drv_harga_per_liter' => (float) $result['bbm']->drv_harga_per_liter,
                'drv_total'           => (float) $result['bbm']->drv_total,
                'drv_km_meter'        => $result['bbm']->drv_km_meter,
                'drv_approval_status' => $result['bbm']->drv_approval_status,
                'created_at'          => optional($result['bbm']->rec_datecreated)->toIso8601String(),
            ],
        ], 201);
    }

    /**
     * POST /spk/{code}/locations
     * Menerima batch koordinat GPS dari Foreground Service Android.
     */
    public function storeTrackingBatch(Request $request, string $code): JsonResponse
    {
        $spk = $this->findByCodeOrFail($code);

        if ((int) $spk->drv_driver_id !== (int) $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'SPK ini bukan milik Anda.',
            ], 403);
        }

        $points = $request->input('points', []);

        if (!is_array($points) || empty($points)) {
            return response()->json([
                'success' => false,
                'message' => 'Points kosong atau format tidak valid.',
            ], 422);
        }

        // Cegah abuse: max 300 titik per batch (~2.5 jam data pada interval 30 detik).
        if (count($points) > 300) {
            return response()->json([
                'success' => false,
                'message' => 'Batch terlalu besar. Maksimal 300 titik per request.',
            ], 422);
        }

        $insertData = [];
        $now = now();
        foreach ($points as $point) {
            $insertData[] = [
                'spk_id'      => $spk->id,
                'lat'         => (float) ($point['lat'] ?? 0),
                'lng'         => (float) ($point['lng'] ?? 0),
                'accuracy'    => isset($point['accuracy']) ? (float) $point['accuracy'] : null,
                'speed'       => isset($point['speed']) ? (float) $point['speed'] : null,
                'recorded_at' => !empty($point['recorded_at']) ? date('Y-m-d H:i:s', strtotime($point['recorded_at'])) : $now,
                'created_at'  => $now,
                'updated_at'  => $now,
            ];
        }

        // Insert massal untuk efisiensi
        \App\Modules\DriverHub\Models\SpkTracking::insert($insertData);

        return response()->json([
            'success' => true,
            'message' => 'Tracking batch tersimpan.',
        ]);
    }
}
