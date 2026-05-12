<?php

namespace App\Modules\DriverHub\Http\Controllers\Web;

use App\Modules\DriverHub\Models\Branch;
use App\Modules\DriverHub\Models\Truck;
use App\Modules\DriverHub\Models\User;
use App\Modules\DriverHub\Models\WorkOrder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class DispatcherDashboardController extends Controller
{
    public function index(Request $request)
    {
        $stats = [
            'issued'      => WorkOrder::where('status', WorkOrder::STATUS_ISSUED)->count(),
            'accepted'    => WorkOrder::where('status', WorkOrder::STATUS_ACCEPTED)->count(),
            'in_progress' => WorkOrder::where('status', WorkOrder::STATUS_IN_PROGRESS)->count(),
            'closed'      => WorkOrder::where('status', WorkOrder::STATUS_CLOSED)->count(),
            'drivers'     => User::where('role', 'driver')->where('status', 'active')->count(),
            'pending'     => User::where('role', 'driver')->where('status', 'pending')->count(),
            'trucks'      => Truck::where('is_active', true)->count(),
            'branches'    => Branch::where('is_active', true)->count(),
        ];

        $recent = WorkOrder::with(['pool', 'delivery', 'suggestedDriver'])
            ->orderByDesc('issued_at')
            ->limit(8)
            ->get();

        return view('driver_hub::dispatcher.dashboard', compact('stats', 'recent'));
    }
}
