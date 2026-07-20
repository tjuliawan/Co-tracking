<?php

namespace App\Modules\DriverHub\Http\Controllers\Web;

use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;

class DriverPerformanceController extends Controller
{
    public function index(Request $request)
    {
        $dateFrom = $request->query('date_from') ?: now()->startOfMonth()->format('Y-m-d');
        $dateTo   = $request->query('date_to')   ?: now()->format('Y-m-d');
        $driverId = (string) $request->query('driver_id', '');
        $areaCode = (string) $request->query('area_code', '');

        $from = Carbon::parse($dateFrom)->startOfDay();
        $to   = Carbon::parse($dateTo)->endOfDay();

        // Batas maksimal 90 hari agar tidak overload.
        if ($from->diffInDays($to) > 90) {
            $to = $from->copy()->addDays(89)->endOfDay();
        }

        $spks = Spk::query()
            ->with(['driver:id,usr_loginname,usr_fullname,rec_areacode'])
            ->whereNotNull('drv_driver_id')
            ->whereBetween('drv_spk_date', [$from, $to])
            ->where(function ($q) {
                // Exclude Water Tanker.
                $q->whereNull('drv_co_code')->orWhere('drv_co_code', 'not like', 'WT-%');
            })
            ->when($driverId, fn ($q) => $q->where('drv_driver_id', $driverId))
            ->when($areaCode, fn ($q) => $q->where('rec_areacode', $areaCode))
            ->get(['id', 'drv_driver_id', 'drv_status', 'drv_spk_date', 'drv_spk_code', 'rec_areacode']);

        // Hitung metrik per driver.
        $perDriverAll = $spks
            ->groupBy('drv_driver_id')
            ->map(function ($group) {
                $total     = $group->count();
                $closed    = $group->where('drv_status', Spk::STATUS_CLOSED)->count();
                $cancelled = $group->where('drv_status', Spk::STATUS_CANCELLED)->count();
                $expired   = $group->where('drv_status', Spk::STATUS_EXPIRED)->count();
                $active    = $group->whereIn('drv_status', [
                    Spk::STATUS_IN_PROGRESS,
                    Spk::STATUS_ACCEPTED,
                    Spk::STATUS_ISSUED,
                ])->count();
                // Compliance: closed / semua kecuali cancelled (cancelled = keputusan dispatcher, bukan driver).
                $nonCancelled = $total - $cancelled;
                $compliance   = $nonCancelled > 0 ? round($closed / $nonCancelled * 100) : null;

                return [
                    'driver'        => $group->first()->driver,
                    'total'         => $total,
                    'closed'        => $closed,
                    'active'        => $active,
                    'expired'       => $expired,
                    'cancelled'     => $cancelled,
                    'non_cancelled' => $nonCancelled,
                    'compliance'    => $compliance,
                ];
            })
            ->sortBy('compliance')   // worst first — untuk monitoring SOP
            ->values();

        // Summary dihitung dari SELURUH driver pada periode ini (bukan cuma
        // halaman aktif) — baru setelah itu $perDriver dipaginate untuk tabel.
        $summary = [
            'total_drivers'    => $perDriverAll->count(),
            'total_spks'       => $spks->count(),
            'total_closed'     => $spks->where('drv_status', Spk::STATUS_CLOSED)->count(),
            'avg_compliance'   => $perDriverAll->whereNotNull('compliance')->avg('compliance'),
            'below_80_pct'     => $perDriverAll->filter(fn ($d) => $d['compliance'] !== null && $d['compliance'] < 80)->count(),
        ];

        $perPage = 10;
        $page    = max(1, (int) $request->query('page', 1));
        $perDriver = new LengthAwarePaginator(
            $perDriverAll->forPage($page, $perPage)->values(),
            $perDriverAll->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        $drivers = User::where('usr_rolecode', 'driver')
            ->where('rec_status', 1)
            ->orderBy('usr_loginname')
            ->get(['id', 'usr_loginname', 'usr_fullname', 'rec_areacode']);

        $areas = Spk::query()
            ->select('rec_areacode')
            ->distinct()
            ->orderBy('rec_areacode')
            ->pluck('rec_areacode');

        return view('driver_hub::dispatcher.laporan.driver-performance.index', compact(
            'perDriver', 'summary', 'drivers', 'areas',
            'from', 'to', 'driverId', 'areaCode',
        ));
    }
}
