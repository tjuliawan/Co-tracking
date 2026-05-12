<?php

namespace App\Modules\DriverHub\Http\Controllers\Api\V1;

use App\Modules\DriverHub\Http\Requests\StoreSingleTripRequest;
use App\Modules\DriverHub\Http\Resources\WorkOrderResource;
use App\Modules\DriverHub\Models\User;
use App\Modules\DriverHub\Models\WorkOrder;
use App\Modules\DriverHub\Services\CreateSingleTripService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;

class TripController extends Controller
{
    public function __construct(
        private readonly CreateSingleTripService $createSingleTrip,
    ) {
    }

    /**
     * POST /api/v1/driver-hub/trips/single
     * Membuat 1 single trip (Delivery single_drop + SPK).
     */
    public function storeSingle(StoreSingleTripRequest $request): JsonResponse
    {
        $payload = $request->validated();
        $payload['issued_by_id'] = $this->resolveIssuerId($request);

        $workOrder = $this->createSingleTrip->execute($payload);

        return response()->json([
            'success' => true,
            'data'    => new WorkOrderResource($workOrder),
            'message' => 'Single trip berhasil dibuat. SPK status=issued.',
            'errors'  => null,
        ], 201);
    }

    /**
     * GET /api/v1/driver-hub/trips/{workOrder}
     */
    public function show(Request $request, WorkOrder $workOrder): JsonResponse
    {
        $workOrder->load([
            'pool',
            'delivery.items',
            'suggestedDriver',
            'suggestedTruck',
            'issuer',
        ]);

        return response()->json([
            'success' => true,
            'data'    => new WorkOrderResource($workOrder),
            'message' => null,
            'errors'  => null,
        ]);
    }

    /**
     * Resolve issuer id:
     *  - kalau ada auth user (Sanctum aktif) -> pakai itu
     *  - kalau tidak (dev mode) -> ambil dari config dev_issuer_username
     */
    private function resolveIssuerId(Request $request): int
    {
        $user = $request->user();
        if ($user) {
            return (int) $user->getAuthIdentifier();
        }

        $username = (string) config('driver_hub.dev_issuer_username', 'dispatcher1');
        $issuerId = (int) (User::where('username', $username)
            ->whereIn('role', ['admin', 'super_admin'])
            ->where('status', 'active')
            ->value('id') ?? 0);

        if ($issuerId <= 0) {
            throw ValidationException::withMessages([
                'issued_by_id' => "Dev mode: user admin '{$username}' tidak ditemukan / tidak aktif. Jalankan seeder dulu.",
            ]);
        }

        return $issuerId;
    }
}
