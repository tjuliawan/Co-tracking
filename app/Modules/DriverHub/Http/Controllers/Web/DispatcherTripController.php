<?php

namespace App\Modules\DriverHub\Http\Controllers\Web;

use App\Modules\DriverHub\Http\Requests\StoreSingleTripRequest;
use App\Modules\DriverHub\Models\Branch;
use App\Modules\DriverHub\Models\Customer;
use App\Modules\DriverHub\Models\Pool;
use App\Modules\DriverHub\Models\Truck;
use App\Modules\DriverHub\Models\User;
use App\Modules\DriverHub\Models\WorkOrder;
use App\Modules\DriverHub\Services\CreateSingleTripService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;

/**
 * Panel Web (Dispatcher) — pembuatan Single Trip.
 *
 * NOTE: dev-only — untuk demo/uji integrasi. Belum ada auth web. Issuer SPK
 * di-set otomatis ke admin pertama yang aktif (atau bisa dipilih di form).
 */
class DispatcherTripController extends Controller
{
    public function __construct(
        private readonly CreateSingleTripService $createSingleTrip,
    ) {
    }

    /**
     * GET /driver-hub/trips — daftar SPK + filter status & branch.
     */
    public function index(Request $request)
    {
        $status   = $request->query('status');   // issued|accepted|in_progress|closed|...
        $branchId = $request->query('branch_id');
        $q        = trim((string) $request->query('q', ''));

        $query = WorkOrder::with(['pool.branch', 'delivery', 'suggestedDriver', 'suggestedTruck'])
            ->orderByDesc('issued_at');

        if ($status) {
            $query->where('status', $status);
        }
        if ($branchId) {
            $query->whereHas('pool', fn ($p) => $p->where('branch_id', $branchId));
        }
        if ($q !== '') {
            $query->where(function ($qq) use ($q) {
                $qq->where('code', 'like', "%{$q}%")
                   ->orWhere('manual_code', 'like', "%{$q}%");
            });
        }

        $workOrders = $query->paginate(15)->withQueryString();
        $branches   = Branch::where('is_active', true)->orderBy('name')->get();

        $statuses = [
            'issued', 'accepted', 'in_progress', 'closed', 'expired', 'cancelled', 'released',
        ];

        return view('driver_hub::dispatcher.trips.index', compact(
            'workOrders', 'branches', 'statuses', 'status', 'branchId', 'q'
        ));
    }

    public function createSingle(Request $request)
    {
        $branches  = Branch::orderBy('name')->get();
        $pools     = Pool::orderBy('name')->get();
        $drivers   = User::where('role', 'driver')->where('status', 'active')->orderBy('full_name')->get();
        $trucks    = Truck::where('is_active', true)->orderBy('plate_number')->get();
        $customers = Customer::orderBy('name')->get();
        $admins    = User::whereIn('role', ['admin', 'super_admin'])->where('status', 'active')->orderBy('full_name')->get();

        return view('driver_hub::dispatcher.trips.single.create', compact(
            'branches', 'pools', 'drivers', 'trucks', 'customers', 'admins'
        ));
    }

    public function storeSingle(StoreSingleTripRequest $request): RedirectResponse
    {
        $issuerId = (int) $request->input('issued_by_id');
        if ($issuerId <= 0) {
            $issuerId = (int) (User::whereIn('role', ['admin', 'super_admin'])
                ->where('status', 'active')->value('id') ?? 0);
        }
        if ($issuerId <= 0) {
            throw ValidationException::withMessages([
                'issued_by_id' => 'Tidak ada user admin aktif di drvhub_users. Jalankan seeder dulu.',
            ]);
        }

        $payload = $request->validated();
        $payload['issued_by_id'] = $issuerId;

        // Form HTML mengirim items sebagai array bersarang; bersihkan baris kosong.
        if (! empty($payload['items']) && is_array($payload['items'])) {
            $payload['items'] = array_values(array_filter(
                $payload['items'],
                fn ($row) => ! empty($row['item_name'])
            ));
        }

        $workOrder = $this->createSingleTrip->execute($payload);

        return redirect()
            ->route('driver-hub.web.trips.show', $workOrder->id)
            ->with('success', 'SPK ' . $workOrder->code . ' berhasil dibuat.');
    }

    public function show(int $workOrder)
    {
        $wo = WorkOrder::with([
            'pool', 'delivery.items', 'suggestedDriver', 'suggestedTruck', 'issuer',
        ])->findOrFail($workOrder);

        return view('driver_hub::dispatcher.trips.single.show', ['wo' => $wo]);
    }
}
