<?php

namespace App\Modules\DriverHub\Http\Controllers\Web;

use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Models\SpkCloseRequest;
use App\Modules\DriverHub\Models\SpkEvent;
use App\Modules\DriverHub\Models\SpkMeta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Dispatcher — approve / reject permintaan force-close SPK dari driver.
 *
 * Flow:
 *   1. Driver tiba di pool, CO tracking belum selesai.
 *   2. Android POST /api/v1/driver-hub/spk/{code}/close-request (API).
 *   3. Dispatcher melihat daftar di halaman ini dan memberi keputusan.
 *   4. Approve → SPK di-force-close + status_co_tracking = 1 di RCM.
 *   5. Android polling /api/v1/driver-hub/spk/{code}/close-request/status
 *      dan menampilkan hasilnya ke driver.
 */
class SpkCloseRequestController extends Controller
{
    /**
     * GET /driver-hub/spk-close-requests
     * Daftar semua permintaan force-close (default: pending saja).
     */
    public function index(Request $request): View
    {
        $filterStatus = $request->query('status', 'pending');
        $allowedStatuses = ['pending', 'approved', 'rejected', 'all'];
        if (! in_array($filterStatus, $allowedStatuses)) {
            $filterStatus = 'pending';
        }

        $q = SpkCloseRequest::query()
            ->with([
                'driver',
                // withoutGlobalScope: SPK tetap harus tampil meski soft-deleted (rec_status=0),
                // supaya histori "Disetujui/Ditolak" lama tidak kehilangan konteks rute/kendaraan.
                'spk' => fn ($sq) => $sq->withoutGlobalScope('rec_status')
                    ->with(['fromLonglat', 'destLonglat']),
            ])
            ->orderByDesc('rec_datecreated');

        if ($filterStatus !== 'all') {
            $q->where('drv_status', $filterStatus);
        }

        $requests = $q->paginate(10)->withQueryString();

        $pendingCount = SpkCloseRequest::where('drv_status', SpkCloseRequest::STATUS_PENDING)->count();

        return view('driver_hub::dispatcher.spk_close_requests.index', compact(
            'requests', 'filterStatus', 'pendingCount'
        ));
    }

    /**
     * POST /driver-hub/spk-close-requests/{id}/approve
     * Dispatcher menyetujui permintaan force-close.
     *
     * Side effect:
     *  - drv_tr_spk_h.drv_status = 'closed', drv_date_end = now()
     *  - drv_tr_spk_meta.drv_closed_at / drv_close_lat / drv_close_lng
     *  - INSERT drv_tr_spk_event (event='scan_close', actor=dispatcher)
     *  - tr_kp_order_DN.status_co_tracking = 1 (fire-and-forget)
     *  - drv_tr_spk_close_request.drv_status = 'approved'
     */
    public function approve(Request $request, int $id): RedirectResponse
    {
        $closeReq = SpkCloseRequest::findOrFail($id);

        if (! $closeReq->isPending()) {
            return back()->with('error', 'Permintaan ini sudah diproses sebelumnya.');
        }

        $spk = Spk::query()
            ->with(['meta', 'events'])
            ->withoutGlobalScope('rec_status')
            ->where('drv_spk_code', $closeReq->drv_spk_code)
            ->first();

        if (! $spk) {
            return back()->with('error', 'SPK tidak ditemukan.');
        }

        if (! in_array($spk->drv_status, [Spk::STATUS_ACCEPTED, Spk::STATUS_IN_PROGRESS])) {
            return back()->with('error', "SPK sudah berstatus '{$spk->drv_status}', tidak perlu di-close.");
        }

        $actor = Auth::guard('drvhub_web')->user()->usr_loginname;
        $now   = now();

        DB::transaction(function () use ($closeReq, $spk, $actor, $now) {
            // Force-close SPK. drv_nomor_rekening TIDAK disentuh — sudah diisi
            // dari RCM.ms_driver.drv_no_rek saat import SPK, itu satu-satunya
            // sumber kebenaran.
            $spk->drv_status                 = Spk::STATUS_CLOSED;
            $spk->drv_date_end               = $now;
            $spk->drv_close_type             = Spk::CLOSE_TYPE_REQUEST;
            $spk->drv_closed_via_request_id  = $closeReq->id;
            $spk->rec_userupdated            = $actor;
            $spk->save();

            // Update meta.
            $meta = $spk->meta;
            if ($meta) {
                $meta->drv_closed_at   = $now;
                $meta->drv_close_lat   = $closeReq->drv_latitude;
                $meta->drv_close_lng   = $closeReq->drv_longitude;
                $meta->rec_userupdated = $actor;
                $meta->save();
            }

            // Catat event scan_close dengan aktor = dispatcher (bukan driver).
            SpkEvent::create([
                'drv_spk_code'        => $spk->drv_spk_code,
                'drv_event'           => 'scan_close',
                'drv_dest_code'       => optional($meta)->drv_pool_dest_code,
                'drv_latitude'        => $closeReq->drv_latitude,
                'drv_longitude'       => $closeReq->drv_longitude,
                'drv_distance_m'      => 0,
                'drv_actor_loginname' => $actor,
                'drv_note'            => 'Force-close disetujui dispatcher: ' . ($closeReq->drv_reason ?? '-'),
                'rec_areacode'        => (string) $spk->rec_areacode,
                'rec_comcode'         => (string) $spk->rec_comcode,
            ]);

            // Tandai close request sebagai approved.
            $closeReq->drv_status      = SpkCloseRequest::STATUS_APPROVED;
            $closeReq->drv_approved_by = $actor;
            $closeReq->drv_approved_at = $now;
            $closeReq->rec_userupdated = $actor;
            $closeReq->save();
        });

        // Update status_co_tracking di RCM (fire-and-forget).
        try {
            DB::connection('rcm')
                ->table('tr_kp_order_DN')
                ->where('kporderdn_spk', $closeReq->drv_spk_code)
                ->update(['status_co_tracking' => 1]);
        } catch (\Throwable $e) {
            Log::warning(
                "[SpkCloseRequestController] Gagal update status_co_tracking RCM " .
                "untuk SPK {$closeReq->drv_spk_code}: " . $e->getMessage()
            );
        }

        return back()->with('success', "SPK {$closeReq->drv_spk_code} berhasil di-close. Driver akan mendapat notifikasi.");
    }

    /**
     * POST /driver-hub/spk-close-requests/{id}/reject
     */
    public function reject(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'reject_reason' => ['required', 'string', 'max:500'],
        ]);

        $closeReq = SpkCloseRequest::findOrFail($id);

        if (! $closeReq->isPending()) {
            return back()->with('error', 'Permintaan ini sudah diproses sebelumnya.');
        }

        $actor = Auth::guard('drvhub_web')->user()->usr_loginname;

        $closeReq->drv_status        = SpkCloseRequest::STATUS_REJECTED;
        $closeReq->drv_reject_reason = $data['reject_reason'];
        $closeReq->drv_approved_by   = $actor;
        $closeReq->drv_approved_at   = now();
        $closeReq->rec_userupdated   = $actor;
        $closeReq->save();

        return back()->with('success', "Permintaan close SPK {$closeReq->drv_spk_code} ditolak.");
    }
}
