<?php

namespace App\Modules\DriverHub\Http\Controllers\Api\V1;

use App\Modules\DriverHub\Http\Resources\WorkOrderResource;
use App\Modules\DriverHub\Models\WorkOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class WorkOrderController extends Controller
{
    /**
     * GET /api/v1/driver-hub/work-orders
     *
     * Query:
     *   - status (optional)  : filter by status (issued|accepted|...)
     *   - mine   (optional)  : 'suggested' | 'claimed' | 'available'
     *
     * Default: SPK yang relevan untuk driver (suggested OR allow_reassign+issued OR sudah diclaim).
     */
    public function index(Request $request): JsonResponse
    {
        $user   = $request->user();
        $status = $request->query('status');
        $mine   = $request->query('mine', 'available');

        $query = WorkOrder::query()
            ->with(['pool', 'delivery.items', 'suggestedDriver', 'suggestedTruck']);

        if ($status) {
            $query->where('status', $status);
        }

        switch ($mine) {
            case 'claimed':
                $query->where('claimed_driver_id', $user->id);
                break;

            case 'suggested':
                $query->where('suggested_driver_id', $user->id);
                break;

            case 'available':
            default:
                // Untuk driver: SPK yang dia bisa kerjakan/lihat
                $query->where(function ($q) use ($user) {
                    $q->where('claimed_driver_id', $user->id)
                      ->orWhere('suggested_driver_id', $user->id)
                      ->orWhere(function ($qq) {
                          $qq->where('allow_reassign', true)
                             ->where('status', WorkOrder::STATUS_ISSUED);
                      });
                });
                break;
        }

        $rows = $query->orderByDesc('issued_at')->limit(100)->get();

        return response()->json([
            'success' => true,
            'data'    => WorkOrderResource::collection($rows),
            'message' => null,
            'errors'  => null,
        ]);
    }
}
