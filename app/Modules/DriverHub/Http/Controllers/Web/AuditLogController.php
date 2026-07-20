<?php

namespace App\Modules\DriverHub\Http\Controllers\Web;

use App\Modules\DriverHub\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $q        = trim((string) $request->query('q', ''));
        $action   = trim((string) $request->query('action', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo   = trim((string) $request->query('date_to', ''));

        $query = AuditLog::query()->orderByDesc('created_at');

        if ($q !== '') {
            $query->where(function ($qq) use ($q) {
                $qq->where('user_name', 'like', "%{$q}%")
                   ->orWhere('model_type', 'like', "%{$q}%")
                   ->orWhere('model_id', 'like', "%{$q}%");
            });
        }

        if ($action !== '') {
            $query->where('action', $action);
        }

        if ($dateFrom !== '') {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo !== '') {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $logs    = $query->paginate(10)->withQueryString();
        $actions = AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action');

        return view('driver_hub::dispatcher.audit_logs.index', compact('logs', 'actions', 'q', 'action', 'dateFrom', 'dateTo'));
    }
}
