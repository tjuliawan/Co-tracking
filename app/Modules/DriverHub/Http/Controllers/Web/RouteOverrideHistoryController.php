<?php

namespace App\Modules\DriverHub\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\DriverHub\Models\AuditLog;
use App\Modules\DriverHub\Models\SpkRouteOverride;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RouteOverrideHistoryController extends Controller
{
    public function index(Request $request)
    {
        $q      = $request->input('q', '');
        $status = $request->input('status', '');

        $query = SpkRouteOverride::with(['spk', 'origPoint', 'newPoint'])
            ->orderByDesc('rec_datecreated');

        if ($q) {
            $query->where(function ($sub) use ($q) {
                $sub->where('drv_spk_code', 'like', "%{$q}%")
                    ->orWhere('drv_requested_by', 'like', "%{$q}%")
                    ->orWhere('drv_approved_by', 'like', "%{$q}%");
            });
        }

        if ($status && in_array($status, [
            SpkRouteOverride::STATUS_PENDING,
            SpkRouteOverride::STATUS_APPROVED,
            SpkRouteOverride::STATUS_REJECTED,
        ])) {
            $query->where('drv_override_status', $status);
        }

        $overrides    = $query->paginate(15)->withQueryString();
        $pendingCount = SpkRouteOverride::where('drv_override_status', SpkRouteOverride::STATUS_PENDING)->count();

        // Override off-hours yang perlu review SPV.
        $spvReviewCount = SpkRouteOverride::where('drv_spv_review_needed', 1)
            ->whereNull('drv_spv_reviewed_at')
            ->count();

        $isOffHours   = SpkRouteOverride::isOffHoursNow();
        $me           = Auth::guard('drvhub_web')->user();
        $isSpvOrAdmin = $me && ($me->isSpv() || $me->isAdmin());

        return view('driver_hub::dispatcher.route_overrides.index', compact(
            'overrides', 'q', 'status',
            'pendingCount', 'spvReviewCount',
            'isOffHours', 'isSpvOrAdmin',
        ));
    }

    public function approve(Request $request, int $id): RedirectResponse
    {
        $override = SpkRouteOverride::findOrFail($id);

        if (!$override->isPending()) {
            return back()->with('error', 'Override ini sudah direspon sebelumnya.');
        }

        $me           = Auth::guard('drvhub_web')->user();
        $isSpvOrAdmin = $me->isSpv() || $me->isAdmin();
        $isOffHours   = SpkRouteOverride::isOffHoursNow();

        if (!$isSpvOrAdmin && !$isOffHours) {
            $start = SpkRouteOverride::WORK_HOUR_START;
            $end   = SpkRouteOverride::WORK_HOUR_END;
            return back()->with(
                'error',
                "Persetujuan hanya bisa dilakukan SPV pada jam {$start}:00–{$end}:00. "
                . "Dispatcher dapat menyetujui sendiri di luar jam tersebut."
            );
        }

        $approvedByRole   = $isSpvOrAdmin
            ? SpkRouteOverride::ROLE_SPV
            : SpkRouteOverride::ROLE_DISPATCHER_OFFHOURS;
        $spvReviewNeeded  = $isSpvOrAdmin ? 0 : 1;

        $override->update([
            'drv_override_status'   => SpkRouteOverride::STATUS_APPROVED,
            'drv_approved_by'       => $me->display_name,
            'drv_approved_by_role'  => $approvedByRole,
            'drv_actioned_at'       => now(),
            'drv_spv_review_needed' => $spvReviewNeeded,
        ]);

        AuditLog::log('approve_route_override', $override, null, [
            'status'      => 'approved',
            'role'        => $approvedByRole,
            'spk_code'    => $override->drv_spk_code,
            'off_hours'   => !$isSpvOrAdmin,
            'needs_review'=> $spvReviewNeeded === 1,
        ]);

        $msg = $isSpvOrAdmin
            ? 'Override rute disetujui.'
            : 'Override rute disetujui (di luar jam kerja). SPV akan mereview persetujuan ini.';

        return back()->with('success', $msg);
    }

    public function reject(Request $request, int $id): RedirectResponse
    {
        $request->validate(['reason' => 'required|string|max:500']);

        $override = SpkRouteOverride::findOrFail($id);

        if (!$override->isPending()) {
            return back()->with('error', 'Override ini sudah direspon sebelumnya.');
        }

        $me           = Auth::guard('drvhub_web')->user();
        $isSpvOrAdmin = $me->isSpv() || $me->isAdmin();
        $isOffHours   = SpkRouteOverride::isOffHoursNow();

        if (!$isSpvOrAdmin && !$isOffHours) {
            return back()->with('error', 'Penolakan hanya bisa dilakukan SPV pada jam kerja, atau Dispatcher di luar jam kerja.');
        }

        $override->update([
            'drv_override_status'  => SpkRouteOverride::STATUS_REJECTED,
            'drv_approved_by'      => $me->display_name,
            'drv_approved_by_role' => $isSpvOrAdmin
                ? SpkRouteOverride::ROLE_SPV
                : SpkRouteOverride::ROLE_DISPATCHER,
            'drv_reject_reason'    => $request->input('reason'),
            'drv_actioned_at'      => now(),
        ]);

        AuditLog::log('reject_route_override', $override, null, [
            'status'   => 'rejected',
            'spk_code' => $override->drv_spk_code,
            'reason'   => $request->input('reason'),
        ]);

        return back()->with('success', 'Override rute ditolak.');
    }

    public function markSpvReviewed(Request $request, int $id): RedirectResponse
    {
        $me = Auth::guard('drvhub_web')->user();

        if (!$me || (!$me->isSpv() && !$me->isAdmin())) {
            return back()->with('error', 'Hanya SPV yang dapat menandai sebagai sudah direview.');
        }

        $override = SpkRouteOverride::findOrFail($id);

        $override->update([
            'drv_spv_reviewed_at'  => now(),
            'drv_spv_reviewed_by'  => $me->display_name,
        ]);

        AuditLog::log('spv_review_route_override', $override, null, [
            'spk_code' => $override->drv_spk_code,
        ]);

        return back()->with('success', 'Ditandai sudah direview.');
    }
}
