<?php

namespace App\Modules\DriverHub\Http\Controllers\Web;

use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Models\SpkBbm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class BbmDashboardController extends Controller
{
    /**
     * Menampilkan daftar semua BBM yang menunggu persetujuan (Pending).
     */
    public function index(Request $request)
    {
        $status = $request->query('status', SpkBbm::APPROVAL_PENDING);

        $query = SpkBbm::query()
            ->with(['spk.driver', 'spbu', 'spk.fromLonglat', 'spk.destLonglat'])
            ->orderByDesc('rec_datecreated');

        if ($status !== 'all') {
            $query->where('drv_approval_status', $status);
        }

        $bbms = $query->paginate(15)->withQueryString();

        return view('driver_hub::dispatcher.bbm.index', compact('bbms', 'status'));
    }

    /**
     * Proses approve / reject satu BBM.
     */
    public function decide(Request $request, int $bbmId): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'string', 'in:approve,reject'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $bbm = SpkBbm::query()->findOrFail($bbmId);

        if ($bbm->drv_approval_status !== SpkBbm::APPROVAL_PENDING) {
            return back()->with('error', 'BBM ini sudah pernah diputuskan (status: ' . $bbm->drv_approval_status . ').');
        }

        $actor = (string) (Auth::guard('drvhub_web')->user()?->usr_loginname ?? 'system');

        if ($data['action'] === 'approve') {
            $bbm->update([
                'drv_approval_status' => SpkBbm::APPROVAL_APPROVED,
                'drv_approved_by'     => $actor,
                'drv_approved_at'     => now(),
                'rec_userupdated'     => $actor,
            ]);
            return back()->with('success', 'BBM berhasil disetujui.');
        } else {
            if (empty($data['reason'])) {
                return back()->with('error', 'Alasan penolakan wajib diisi.');
            }
            $bbm->update([
                'drv_approval_status'  => SpkBbm::APPROVAL_REJECTED,
                'drv_rejection_reason' => $data['reason'],
                'rec_userupdated'      => $actor,
            ]);
            return back()->with('success', 'BBM berhasil ditolak.');
        }
    }

    /**
     * Proses approve masal (Bulk Approve).
     */
    public function bulkApprove(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'bbm_ids'   => ['required', 'array'],
            'bbm_ids.*' => ['integer'],
        ]);

        $actor = (string) (Auth::guard('drvhub_web')->user()?->usr_loginname ?? 'system');

        $updatedCount = SpkBbm::query()
            ->whereIn('id', $data['bbm_ids'])
            ->where('drv_approval_status', SpkBbm::APPROVAL_PENDING)
            ->update([
                'drv_approval_status' => SpkBbm::APPROVAL_APPROVED,
                'drv_approved_by'     => $actor,
                'drv_approved_at'     => now(),
                'rec_userupdated'     => $actor,
            ]);

        return back()->with('success', "Berhasil menyetujui {$updatedCount} permintaan BBM secara masal.");
    }
}
