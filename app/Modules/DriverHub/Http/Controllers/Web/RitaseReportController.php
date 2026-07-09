<?php

namespace App\Modules\DriverHub\Http\Controllers\Web;

use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RitaseReportController extends Controller
{
    public function index(Request $request)
    {
        $dateFrom  = $request->query('date_from');
        $dateTo    = $request->query('date_to');
        $driverId  = $request->query('driver_id');

        $from = $dateFrom ? Carbon::parse($dateFrom)->startOfDay() : Carbon::today()->startOfDay();
        $to   = $dateTo   ? Carbon::parse($dateTo)->endOfDay()     : Carbon::today()->endOfDay();

        // Batas maksimal 31 hari agar query tidak berat.
        if ($from->diffInDays($to) > 31) {
            $to = $from->copy()->addDays(30)->endOfDay();
        }

        $baseQuery = fn () => Spk::query()
            ->where(function ($q) use ($from, $to) {
                $q->whereBetween('drv_spk_date', [$from, $to])
                  ->orWhereBetween('drv_date_start', [$from, $to]);
            })
            ->when($driverId, fn ($q) => $q->where('drv_driver_id', $driverId));

        // Lightweight full-dataset query for summary stats & per-driver breakdown.
        $spksAll = $baseQuery()
            ->with([
                'driver:id,usr_loginname,usr_fullname',
                'bbmLogs:id,drv_spk_code,drv_liter,drv_total',
            ])
            ->orderByDesc('drv_spk_date')
            ->get();

        // Paginated query with full eager loading for the detail table.
        $spks = $baseQuery()
            ->with(['driver', 'fromLonglat', 'destLonglat', 'events', 'bbmLogs'])
            ->orderByDesc('drv_spk_date')
            ->paginate(50)
            ->withQueryString();

        // Hitung summary: total rit per driver dari full dataset.
        $perDriver = $spksAll->groupBy('drv_driver_id')->map(function ($group) {
            $closed    = $group->where('drv_status', Spk::STATUS_CLOSED);
            $totalBbmL = $group->flatMap->bbmLogs->sum('drv_liter');
            $totalBbmV = $group->flatMap->bbmLogs->sum('drv_total');
            return [
                'driver'       => $group->first()->driver,
                'total_rit'    => $group->count(),
                'closed_rit'   => $closed->count(),
                'total_bbm_l'  => round($totalBbmL, 2),
                'total_bbm_v'  => round($totalBbmV, 0),
            ];
        })->values();

        $summary = [
            'total_rit'    => $spksAll->count(),
            'closed_rit'   => $spksAll->where('drv_status', Spk::STATUS_CLOSED)->count(),
            'total_bbm_l'  => round($spksAll->flatMap->bbmLogs->sum('drv_liter'), 2),
            'total_bbm_v'  => round($spksAll->flatMap->bbmLogs->sum('drv_total'), 0),
        ];

        // Data chart: ritase per tanggal (untuk Chart.js di view).
        $chartData = $spksAll
            ->groupBy(fn ($s) => $s->drv_spk_date?->format('d M'))
            ->map->count()
            ->take(31);

        // Daftar driver aktif untuk dropdown filter.
        $drivers = User::query()
            ->where('usr_rolecode', 'driver')
            ->where('rec_status', 1)
            ->orderBy('usr_loginname')
            ->get(['id', 'usr_loginname', 'usr_fullname', 'rec_areacode']);

        return view('driver_hub::dispatcher.laporan.ritase.index', compact(
            'spks', 'perDriver', 'summary', 'chartData', 'drivers', 'from', 'to', 'driverId',
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        $dateFrom = $request->query('date_from');
        $dateTo   = $request->query('date_to');
        $driverId = $request->query('driver_id');

        $from = $dateFrom ? Carbon::parse($dateFrom)->startOfDay() : Carbon::today()->startOfDay();
        $to   = $dateTo   ? Carbon::parse($dateTo)->endOfDay()     : Carbon::today()->endOfDay();

        if ($from->diffInDays($to) > 31) {
            $to = $from->copy()->addDays(30)->endOfDay();
        }

        $spks = Spk::query()
            ->with(['driver', 'fromLonglat', 'destLonglat', 'events', 'bbmLogs'])
            ->where(function ($q) use ($from, $to) {
                $q->whereBetween('drv_spk_date', [$from, $to])
                  ->orWhereBetween('drv_date_start', [$from, $to]);
            })
            ->when($driverId, fn ($q) => $q->where('drv_driver_id', $driverId))
            ->orderBy('drv_spk_date', 'asc')
            ->orderBy('drv_date_start', 'asc')
            ->get();

        $filename = 'ritase_' . $from->format('Ymd') . '_' . $to->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($spks) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar Excel membaca dengan benar.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'No SPK', 'Tgl SPK', 'Driver', 'Asal', 'Tujuan',
                'Tgl Mulai', 'Tgl Selesai', 'Durasi (menit)',
                'Status', 'BBM (L)', 'Nilai BBM (Rp)', 'DN Code',
            ], ';');

            foreach ($spks as $spk) {
                $startAt = $spk->events
                    ->sortBy('rec_datecreated')
                    ->firstWhere('drv_event', 'scan_open')
                    ?->rec_datecreated;
                $closeAt = $spk->events
                    ->sortByDesc('rec_datecreated')
                    ->firstWhere('drv_event', 'scan_close')
                    ?->rec_datecreated;
                $durMin = ($startAt && $closeAt)
                    ? (int) round($closeAt->diffInSeconds($startAt) / 60)
                    : null;

                $bbmL = round($spk->bbmLogs->sum('drv_liter'), 2);
                $bbmV = (int) round($spk->bbmLogs->sum('drv_total'));

                fputcsv($out, [
                    $spk->drv_spk_code,
                    $spk->drv_spk_date?->format('d/m/Y') ?? '-',
                    $spk->driver?->usr_loginname ?? '-',
                    $spk->fromLonglat?->drv_name ?? $spk->drv_from_code ?? '-',
                    $spk->destLonglat?->drv_name ?? $spk->drv_dest_code ?? '-',
                    $startAt?->format('d/m/Y H:i') ?? '-',
                    $closeAt?->format('d/m/Y H:i') ?? '-',
                    $durMin ?? '-',
                    $spk->drv_status,
                    $bbmL ?: '-',
                    $bbmV ?: '-',
                    $spk->drv_tr_dn_finalcode ?? '-',
                ], ';');
            }
            fclose($out);
        }, $filename, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
