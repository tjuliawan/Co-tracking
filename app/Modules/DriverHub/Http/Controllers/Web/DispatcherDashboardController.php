<?php

namespace App\Modules\DriverHub\Http\Controllers\Web;

use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Models\SpkEvent;
use App\Modules\DriverHub\Models\User;
use App\Modules\DriverHub\Services\RcmSpkBrowserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DispatcherDashboardController extends Controller
{
    public function __construct(
        private readonly RcmSpkBrowserService $rcmBrowser,
    ) {}

    /**
     * Mapping pasangan event → label fase + tipe (travel/stop).
     * Memungkinkan urutan dinamis (mis. SPBU sebelum/sesudah Depo, atau tanpa SPBU).
     * Fallback: dipakai untuk pasangan event yang tidak terdaftar di sini.
     */
    private const PHASE_MAP = [
        // (event_a, event_b) => [label, kind]
        'scan_open|arrived_pabrik'      => ['Pool → Pabrik',     'travel'],
        'arrived_pabrik|loaded'         => ['Di Pabrik (muat)',  'stop'],
        'loaded|arrived_spbu'           => ['Pabrik → SPBU',     'travel'],
        'loaded|arrived_depo'           => ['Pabrik → Depo',     'travel'],
        'arrived_spbu|left_spbu'        => ['Di SPBU (isi BBM)', 'stop'],
        'left_spbu|arrived_depo'        => ['SPBU → Depo',       'travel'],
        'left_spbu|arrived_pabrik'      => ['SPBU → Pabrik',     'travel'],
        'arrived_depo|unloaded'         => ['Di Depo (bongkar)', 'stop'],
        'unloaded|arrived_spbu'         => ['Depo → SPBU',       'travel'],
        'unloaded|scan_close'           => ['Depo → Pool',       'travel'],
        'left_spbu|scan_close'          => ['SPBU → Pool',       'travel'],
        'arrived_pabrik|arrived_spbu'   => ['Pabrik → SPBU',     'travel'],
        'arrived_spbu|arrived_depo'     => ['SPBU → Depo',       'travel'],
    ];

    private static function phaseLabelFor(string $a, string $b): array
    {
        $key = $a . '|' . $b;
        if (isset(self::PHASE_MAP[$key])) {
            return self::PHASE_MAP[$key];
        }
        // Fallback label dibentuk dari nama event mentah.
        $stopEvents = ['loaded', 'left_spbu', 'unloaded'];
        $kind = in_array($b, $stopEvents, true) ? 'stop' : 'travel';
        $pretty = fn ($e) => str_replace('_', ' ', $e);
        return [ucfirst($pretty($a)) . ' → ' . ucfirst($pretty($b)), $kind];
    }

    /**
     * Bangun timeline aktual SPK dari urutan event yang tercatat.
     * Tiap entry: ['label', 'kind', 'min', 'a', 'b', 'at_a', 'at_b'].
     *
     * @param  \Illuminate\Support\Collection<int, SpkEvent>  $events
     * @return array<int, array{label:string,kind:string,min:int,a:string,b:string}>
     */
    private static function timelineFor($events): array
    {
        // Urutkan dulu by rec_datecreated.
        $sorted = $events->sortBy('rec_datecreated')->values();

        // Dedup event yang sama berurutan (kalau driver retry).
        $compact = [];
        foreach ($sorted as $e) {
            $last = end($compact);
            if ($last && $last->drv_event === $e->drv_event) continue;
            $compact[] = $e;
        }

        $timeline = [];
        for ($i = 0; $i < count($compact) - 1; $i++) {
            $a = $compact[$i];
            $b = $compact[$i + 1];
            [$label, $kind] = self::phaseLabelFor($a->drv_event, $b->drv_event);
            $sec = (int) abs($b->rec_datecreated->getTimestamp() - $a->rec_datecreated->getTimestamp());
            $timeline[] = [
                'label' => $label,
                'kind'  => $kind,
                'sec'   => $sec,
                'min'   => (int) round($sec / 60),
                'a'     => $a->drv_event,
                'b'     => $b->drv_event,
            ];
        }
        return $timeline;
    }

    public function index(Request $request)
    {
        $startDateStr = $request->query('start_date');
        $endDateStr = $request->query('end_date');
        $driverId = $request->query('driver_id');
        $spkStatus = $request->query('spk_status');
        
        $startDate = $startDateStr ? Carbon::parse($startDateStr)->startOfDay() : Carbon::today()->startOfDay();
        $endDate = $endDateStr ? Carbon::parse($endDateStr)->endOfDay() : Carbon::today()->endOfDay();

        $baseQuery = Spk::query()
            ->where(function($q) {
                $q->whereNull('drv_co_code')->orWhere('drv_co_code', 'not like', 'WT-%');
            })
            ->when($driverId, fn($q) => $q->where('drv_driver_id', $driverId));

        // Hitung sekali jalan via grup status agar tidak query 6×.
        $byStatus = (clone $baseQuery)
            ->selectRaw('drv_status, COUNT(*) as total')
            ->groupBy('drv_status')
            ->pluck('total', 'drv_status');

        $issued      = (int) ($byStatus[Spk::STATUS_ISSUED]      ?? 0);
        $accepted    = (int) ($byStatus[Spk::STATUS_ACCEPTED]    ?? 0);
        $inProgress  = (int) ($byStatus[Spk::STATUS_IN_PROGRESS] ?? 0);
        $closed      = (int) ($byStatus[Spk::STATUS_CLOSED]      ?? 0);
        $expired     = (int) ($byStatus[Spk::STATUS_EXPIRED]     ?? 0);
        $cancelled   = (int) ($byStatus[Spk::STATUS_CANCELLED]   ?? 0);

        // SPK yang masih "berjalan" di lapangan = accepted (sudah scan-open
        // di pool tapi belum loaded) + in_progress (sudah loaded sampai
        // sebelum scan_close).
        $onTrip = $accepted + $inProgress;

        // SPK aktif (accepted/in_progress) yang sudah ada drivernya, di-index by driver_id.
        // Dipakai untuk: hitung driver on-trip & tampil daftar driver beserta SPK aktifnya.
        $activeSpkByDriver = (clone $baseQuery)
            ->with(['fromLonglat', 'destLonglat'])
            ->whereIn('drv_status', [Spk::STATUS_ACCEPTED, Spk::STATUS_IN_PROGRESS])
            ->whereNotNull('drv_driver_id')
            ->orderByDesc('drv_spk_date')
            ->get()
            ->groupBy('drv_driver_id');

        $driversOnTrip = $activeSpkByDriver->count();

        // Selesai pada rentang tanggal yang difilter (berdasarkan drv_date_end atau fallback rec_dateupdated).
        $doneInPeriod = (int) (clone $baseQuery)
            ->where('drv_status', Spk::STATUS_CLOSED)
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('drv_date_end', [$startDate, $endDate])
                  ->orWhere(function ($qq) use ($startDate, $endDate) {
                      $qq->whereNull('drv_date_end')
                         ->whereBetween('rec_dateupdated', [$startDate, $endDate]);
                  });
            })
            ->count();

        // Total SPK terbit pada rentang tanggal
        $issuedInPeriod = (int) (clone $baseQuery)
            ->whereBetween('drv_spk_date', [$startDate, $endDate])
            ->count();

        // SPK yang sudah diproses (accepted, in_progress, closed) pada rentang tersebut
        $processedInPeriod = (int) (clone $baseQuery)
            ->whereIn('drv_status', [Spk::STATUS_ACCEPTED, Spk::STATUS_IN_PROGRESS, Spk::STATUS_CLOSED])
            ->whereBetween('drv_spk_date', [$startDate, $endDate])
            ->count();

        // SPK yang sedang dalam proses (accepted, in_progress) pada rentang tersebut
        $onTripInPeriod = (int) (clone $baseQuery)
            ->whereIn('drv_status', [Spk::STATUS_ACCEPTED, Spk::STATUS_IN_PROGRESS])
            ->whereBetween('drv_spk_date', [$startDate, $endDate])
            ->count();

        // SPK yang belum diproses (masih issued) pada rentang tersebut
        $pendingInPeriod = (int) (clone $baseQuery)
            ->where('drv_status', Spk::STATUS_ISSUED)
            ->whereBetween('drv_spk_date', [$startDate, $endDate])
            ->count();

        $stats = [
            // Status SPK Keseluruhan (Global)
            'issued'       => $issued,
            'accepted'     => $accepted,
            'in_progress'  => $inProgress,
            'on_trip'      => $onTrip,
            'closed'       => $closed,
            'expired'      => $expired,
            'cancelled'    => $cancelled,
            'total'        => $issued + $accepted + $inProgress + $closed + $expired + $cancelled,

            // Statistik Berdasarkan Rentang Tanggal (Date Range)
            'issued_in_period'    => $issuedInPeriod,
            'processed_in_period' => $processedInPeriod,
            'on_trip_in_period'   => $onTripInPeriod,
            'pending_in_period'   => $pendingInPeriod,
            'done_in_period'      => $doneInPeriod,

            // Driver
            'drivers'         => User::where('usr_rolecode', 'driver')->where('rec_status', 1)->count(),
            'pending'         => User::where('usr_rolecode', 'driver')->where('rec_status', 0)->count(),
            'drivers_on_trip' => $driversOnTrip,
            'drivers_free'    => max(0, User::where('usr_rolecode', 'driver')->where('rec_status', 1)->count() - $driversOnTrip),
        ];

        // SPK aktif untuk panel "Sedang Berjalan".
        // Karena ini status real-time, kita hilangkan filter tanggal agar SPK
        // yang dibuat kemarin tetapi masih jalan hari ini tetap muncul.
        $activeTrips = (clone $baseQuery)->with(['driver', 'fromLonglat', 'destLonglat', 'events' => fn($q) => $q->orderByDesc('rec_datecreated')])
            ->whereIn('drv_status', [Spk::STATUS_ACCEPTED, Spk::STATUS_IN_PROGRESS])
            ->when($spkStatus, fn($q) => $q->where('drv_status', $spkStatus))
            ->orderByDesc('drv_spk_date')
            ->limit(8)
            ->get()
            ->map(function ($spk) {
                $latestEvent = $spk->events->first();
                $loc = 'Menunggu Persiapan';
                if ($latestEvent) {
                    switch($latestEvent->drv_event) {
                        case 'arrived_pabrik':
                        case 'loaded':
                            $loc = 'Pabrik'; break;
                        case 'arrived_depo':
                        case 'unloaded':
                            $loc = 'Depo'; break;
                        case 'arrived_spbu':
                        case 'left_spbu':
                            $loc = 'SPBU'; break;
                        case 'scan_open':
                            $loc = 'Perjalanan dari Pool'; break;
                        case 'scan_close':
                            $loc = 'Pool (Selesai)'; break;
                    }
                }
                $spk->setAttribute('current_location', $loc);
                return $spk;
            });

        // Daftar semua driver aktif beserta status on-trip / free + SPK yg sedang dibawa.
        $drivers = User::where('usr_rolecode', 'driver')
            ->where('rec_status', 1)
            ->orderBy('usr_fullname')
            ->orderBy('usr_loginname')
            ->get()
            ->map(function (User $u) use ($activeSpkByDriver) {
                $spks = $activeSpkByDriver->get($u->id);
                $u->setAttribute('is_on_trip', (bool) $spks);
                $u->setAttribute('active_spks', $spks ?? collect());
                return $u;
            });

        // SPK hari ini dari RCM — ditampilkan di panel dashboard.
        $todayWinRaw  = trim((string) $request->query('today_win', ''));
        $todayFilters = [
            'date'     => trim((string) $request->query('today_date', now()->format('Y-m-d'))),
            'areacode' => trim((string) $request->query('today_area', '')),
            'trans_in' => $request->query('trans_in', '1') !== '0',
            'window'   => $todayWinRaw !== '' ? str_pad(ltrim($todayWinRaw, '0') ?: '0', 2, '0', STR_PAD_LEFT) : '',
            'co_type'  => trim((string) $request->query('today_co_type', '')),
        ];
        $todayAreas   = $this->rcmBrowser->todayAreas();
        $todayRcmRows = $this->rcmBrowser->todayList($todayFilters);
        $todayCodes   = $todayRcmRows->pluck('kporderdn_spk')->all();
        // Gunakan withoutGlobalScope agar SPK yang sudah di-soft-delete tetap terdeteksi
        // sebagai "sudah diimpor" dan tidak bisa di-import ulang (mencegah duplicate key).
        $todayImported = array_flip(
            Spk::withoutGlobalScope('rec_status')
                ->whereIn('drv_spk_code', $todayCodes)
                ->pluck('drv_spk_code')
                ->all()
        );
        $todayDriverNames = $this->rcmBrowser->lookupDriverNames(
            $todayRcmRows->pluck('kporderdn_Driver_code')->filter()->unique()->values()->all()
        );

        // Permohonan pembatalan SPK yang belum diputuskan (untuk panel SPV)
        $pendingCancels = Spk::query()
            ->with('driver')
            ->where('drv_cancel_status', Spk::CANCEL_PENDING)
            ->orderBy('drv_cancel_requested_at')
            ->get();

        // Permohonan ubah titik rute yang belum diputuskan (untuk panel SPV)
        $pendingRouteOverrides = \App\Modules\DriverHub\Models\SpkRouteOverride::query()
            ->with(['spk', 'newPoint'])
            ->where('drv_override_status', \App\Modules\DriverHub\Models\SpkRouteOverride::STATUS_PENDING)
            ->where('rec_status', 1)
            ->orderBy('drv_requested_at')
            ->get();

        // Cari BBM yang pending
        $pendingBbms = \App\Modules\DriverHub\Models\SpkBbm::query()
            ->with(['spk', 'spbu'])
            ->where('drv_approval_status', \App\Modules\DriverHub\Models\SpkBbm::APPROVAL_PENDING)
            ->whereHas('spk', function($q) use ($startDate, $endDate) {
                $q->whereBetween('drv_spk_date', [$startDate, $endDate]);
            })
            ->get();

        return view('driver_hub::dispatcher.dashboard', compact(
            'stats', 'activeTrips', 'drivers', 'driverId', 'spkStatus', 'pendingBbms',
            'startDateStr', 'endDateStr', 'startDate', 'endDate',
            'todayRcmRows', 'todayImported', 'todayDriverNames', 'todayFilters', 'todayAreas',
            'pendingCancels', 'pendingRouteOverrides'
        ));
    }

    /**
     * JSON endpoint untuk panel tracking di dashboard (AJAX).
     */
    public function trackingData(Request $request)
    {
        return response()->json($this->trackingPayload($request));
    }

    /**
     * JSON endpoint untuk polling jumlah antrean BBM yang pending.
     */
    public function pendingBbmCount(Request $request)
    {
        $count = \App\Modules\DriverHub\Models\SpkBbm::query()
            ->where('drv_approval_status', \App\Modules\DriverHub\Models\SpkBbm::APPROVAL_PENDING)
            ->count();

        return response()->json(['count' => $count]);
    }

    /**
     * JSON endpoint — SPK dari RCM yang belum di-import dan windownya akan segera tiba.
     *
     * Window W01=00:00, W02=02:00, ..., W12=22:00 (setiap 2 jam).
     * Alert dikirim 2 jam sebelum window mulai, dan selama window berlangsung.
     */
    public function windowAlerts(): JsonResponse
    {
        $now                   = now();
        $alertThresholdMinutes = 120; // 2 jam sebelum window

        // Tentukan window mana yang perlu alert
        $candidates = [];
        for ($w = 1; $w <= 12; $w++) {
            $winStr    = str_pad($w, 2, '0', STR_PAD_LEFT);
            $startHour = ($w - 1) * 2;

            $todayStart = $now->copy()->startOfDay()->addHours($startHour);
            $todayEnd   = $todayStart->copy()->addHours(2);

            if ($now->between($todayStart, $todayEnd)) {
                // Window sedang berlangsung
                $candidates[] = [
                    'win'           => $winStr,
                    'date'          => $todayStart->toDateString(),
                    'minutes_until' => 0,
                    'active'        => true,
                ];
            } elseif ($todayStart->gt($now) && (int) $todayStart->diffInMinutes($now) <= $alertThresholdMinutes) {
                // Window akan mulai hari ini, dalam 2 jam ke depan
                $minutes = (int) $todayStart->diffInMinutes($now);
                $candidates[] = [
                    'win'           => $winStr,
                    'date'          => $todayStart->toDateString(),
                    'minutes_until' => $minutes,
                    'active'        => false,
                ];
            } else {
                // Cek crossover midnight: window besok yang sudah dekat
                $tomorrowStart = $todayStart->copy()->addDay();
                if ($tomorrowStart->gt($now) && (int) $tomorrowStart->diffInMinutes($now) <= $alertThresholdMinutes) {
                    $minutes = (int) $tomorrowStart->diffInMinutes($now);
                    $candidates[] = [
                        'win'           => $winStr,
                        'date'          => $tomorrowStart->toDateString(),
                        'minutes_until' => $minutes,
                        'active'        => false,
                    ];
                }
            }
        }

        if (empty($candidates)) {
            return response()->json(['count' => 0, 'windows' => []]);
        }

        $dates = array_unique(array_column($candidates, 'date'));
        $wins  = array_unique(array_column($candidates, 'win'));

        // Query RCM — ambil SPK hari-hari yang relevan dengan window yang akan segera tiba
        try {
            $rcmSpks = DB::connection('rcm')
                ->table('tr_kp_order_DN')
                ->whereIn(DB::raw('CONVERT(date, kporderdn_codate)'), $dates)
                ->whereIn('kporderdn_win', $wins)
                ->where('rec_status', 1)
                ->get([
                    'kporderdn_spk',
                    'kporderdn_win',
                    'kporderdn_codate',
                    'kporderdn_Driver_code',
                    'kporderdn_cocode',
                ]);
        } catch (\Throwable $e) {
            return response()->json(['count' => 0, 'windows' => [], 'error' => 'rcm_unavailable']);
        }

        if ($rcmSpks->isEmpty()) {
            return response()->json(['count' => 0, 'windows' => []]);
        }

        // Filter yang sudah di-import ke CO Tracking
        $importedSet = array_flip(
            Spk::whereIn('drv_spk_code', $rcmSpks->pluck('kporderdn_spk'))
                ->pluck('drv_spk_code')
                ->toArray()
        );

        $pending = $rcmSpks->filter(fn ($r) => ! array_key_exists($r->kporderdn_spk, $importedSet));

        if ($pending->isEmpty()) {
            return response()->json(['count' => 0, 'windows' => []]);
        }

        // Bangun label "X mnt lagi" / "Y jam Z mnt lagi" / "Berlangsung"
        $formatMinutes = function (int $m): string {
            if ($m <= 0)   return 'Berlangsung';
            if ($m < 60)   return "{$m} mnt lagi";
            $h = intdiv($m, 60);
            $r = $m % 60;
            return $r > 0 ? "{$h} jam {$r} mnt lagi" : "{$h} jam lagi";
        };

        $candidateMap = collect($candidates)->keyBy('win');

        $windows = $pending
            ->groupBy('kporderdn_win')
            ->map(function ($group, $win) use ($candidateMap, $formatMinutes) {
                $c       = $candidateMap->get($win);
                $winNum  = (int) $win;
                $minutes = $c['minutes_until'] ?? 0;

                return [
                    'window'       => $win,
                    'time_label'   => sprintf('%02d:00', ($winNum - 1) * 2),
                    'minutes_until'=> $minutes,
                    'active'       => $c['active'] ?? false,
                    'label'        => $formatMinutes($minutes),
                    'spks'         => $group->map(fn ($r) => [
                        'code'       => $r->kporderdn_spk,
                        'driver'     => $r->kporderdn_Driver_code ?: '—',
                        'import_url' => route('driver-hub.web.trips.rcm.import.form', [
                            'kporderdnSpk' => $r->kporderdn_spk,
                        ]),
                    ])->values(),
                ];
            })
            ->sortBy('minutes_until')
            ->values();

        return response()->json([
            'count'   => $pending->count(),
            'windows' => $windows,
        ]);
    }

    /**
     * Halaman "SPK Selesai" — daftar SPK status=closed dengan ringkasan
     * durasi total + per fase. Paginasi server-side.
     */
    public function completed(Request $request)
    {
        $perPage = 10;
        $from = $request->query('from')
            ? Carbon::parse($request->query('from'))->startOfDay()
            : Carbon::now()->subDays(90)->startOfDay();
        $to = $request->query('to')
            ? Carbon::parse($request->query('to'))->endOfDay()
            : Carbon::now()->endOfDay();
        $q         = trim((string) $request->query('q', ''));
        $driverId  = trim((string) $request->query('driver_id', ''));
        $closeType = trim((string) $request->query('close_type', ''));

        $base = Spk::query()
            ->where('drv_status', Spk::STATUS_CLOSED)
            ->where(function($q) {
                $q->whereNull('drv_co_code')->orWhere('drv_co_code', 'not like', 'WT-%');
            })
            ->whereBetween('drv_spk_date', [$from, $to])
            ->when($driverId !== '', fn ($qq) => $qq->where('drv_driver_id', $driverId))
            ->when(
                in_array($closeType, [Spk::CLOSE_TYPE_NORMAL, Spk::CLOSE_TYPE_REQUEST], true),
                fn ($qq) => $qq->where('drv_close_type', $closeType)
            )
            ->when($q !== '', fn ($qq) => $qq->where(function ($w) use ($q) {
                $w->where('drv_spk_code', 'like', "%{$q}%")
                  ->orWhere('drv_tr_dn_finalcode', 'like', "%{$q}%");
            }));

        // Pagination terlebih dahulu agar buildTracking hanya menghitung halaman aktif.
        $paginator = (clone $base)
            ->with(['driver', 'fromLonglat', 'destLonglat', 'closedViaRequest',
                    'events' => fn ($q) => $q->orderBy('rec_datecreated')])
            ->orderByDesc('drv_spk_date')
            ->paginate($perPage)
            ->withQueryString();

        // Hitung durasi per row paginator (in-place tambahan attribute) — pakai timeline dinamis.
        $paginator->getCollection()->transform(function (Spk $spk) {
            $eventTimes = $spk->events
                ->groupBy('drv_event')
                ->map(fn ($g) => $g->first()->rec_datecreated);

            $tStart = $eventTimes->get(SpkEvent::EVENT_SCAN_OPEN);
            $tEnd   = $eventTimes->get(SpkEvent::EVENT_SCAN_CLOSE);
            $totalSec = ($tStart && $tEnd)
                ? (int) abs($tEnd->getTimestamp() - $tStart->getTimestamp())
                : null;

            $timeline = self::timelineFor($spk->events);
            $phaseSec = [];
            $longestLabel = null;
            $longestSec   = -1;
            foreach ($timeline as $ph) {
                $phaseSec[$ph['label']] = max($phaseSec[$ph['label']] ?? 0, $ph['sec']);
                if ($ph['sec'] > $longestSec) {
                    $longestSec = $ph['sec'];
                    $longestLabel = $ph['label'];
                }
            }
            $phaseMin = array_map(fn ($s) => (int) round($s / 60), $phaseSec);

            $spk->setAttribute('start_at',      $tStart);
            $spk->setAttribute('end_at',        $tEnd);
            $spk->setAttribute('total_sec',     $totalSec);
            $spk->setAttribute('total_min',     $totalSec === null ? null : (int) round($totalSec / 60));
            $spk->setAttribute('timeline',      $timeline);
            $spk->setAttribute('phase_sec',     $phaseSec);
            $spk->setAttribute('phase_min',     $phaseMin);
            $spk->setAttribute('longest_label', $longestLabel);
            $spk->setAttribute('longest_sec',   $longestSec >= 0 ? $longestSec : null);
            $spk->setAttribute('longest_min',   $longestSec >= 0 ? (int) round($longestSec / 60) : null);
            return $spk;
        });

        // Ringkasan agregat lintas seluruh hasil (bukan hanya halaman aktif).
        $aggregate = (clone $base)
            ->with(['events' => fn ($q) => $q->orderBy('rec_datecreated')])
            ->get();

        $totalSecs   = [];
        $phaseTotals = [];
        $longestCnt  = [];
        foreach ($aggregate as $spk) {
            $eventTimes = $spk->events
                ->groupBy('drv_event')
                ->map(fn ($g) => $g->first()->rec_datecreated);

            $a = $eventTimes->get(SpkEvent::EVENT_SCAN_OPEN);
            $b = $eventTimes->get(SpkEvent::EVENT_SCAN_CLOSE);
            if ($a && $b) {
                $totalSecs[] = (int) abs($b->getTimestamp() - $a->getTimestamp());
            }
            $tl = self::timelineFor($spk->events);
            $longestL = null; $longestS = -1;
            foreach ($tl as $ph) {
                $phaseTotals[$ph['label']][] = $ph['sec'];
                if ($ph['sec'] > $longestS) {
                    $longestS = $ph['sec'];
                    $longestL = $ph['label'];
                }
            }
            if ($longestL !== null) {
                $longestCnt[$longestL] = ($longestCnt[$longestL] ?? 0) + 1;
            }
        }

        // Susun phaseLabels canonical first.
        $canonicalOrder = [
            'Pool → Pabrik', 'Di Pabrik (muat)',
            'Pabrik → SPBU', 'Pabrik → Depo',
            'Di SPBU (isi BBM)',
            'SPBU → Depo', 'SPBU → Pabrik', 'SPBU → Pool',
            'Di Depo (bongkar)',
            'Depo → SPBU', 'Depo → Pool',
        ];
        $observed = $phaseTotals;
        $phaseLabels = [];
        foreach ($canonicalOrder as $lbl) {
            if (isset($observed[$lbl])) { $phaseLabels[] = $lbl; unset($observed[$lbl]); }
        }
        $extra = array_keys($observed); sort($extra);
        $phaseLabels = array_merge($phaseLabels, $extra);

        $phaseAvgSec = [];
        $phaseAvg    = [];
        foreach ($phaseLabels as $label) {
            $arr = $phaseTotals[$label] ?? [];
            if ($arr) {
                $avgSec = (int) round(array_sum($arr) / count($arr));
                $phaseAvgSec[$label] = $avgSec;
                $phaseAvg[$label]    = (int) round($avgSec / 60);
            } else {
                $phaseAvgSec[$label] = null;
                $phaseAvg[$label]    = null;
            }
        }
        arsort($longestCnt);

        $summary = [
            'total'         => $aggregate->count(),
            'avg_total_sec' => $totalSecs ? (int) round(array_sum($totalSecs) / count($totalSecs)) : null,
            'min_total_sec' => $totalSecs ? min($totalSecs) : null,
            'max_total_sec' => $totalSecs ? max($totalSecs) : null,
            'avg_total'     => $totalSecs ? (int) round((array_sum($totalSecs) / count($totalSecs)) / 60) : null,
            'min_total'     => $totalSecs ? (int) round(min($totalSecs) / 60) : null,
            'max_total'     => $totalSecs ? (int) round(max($totalSecs) / 60) : null,
            'phase_avg_sec' => $phaseAvgSec,
            'phase_avg'     => $phaseAvg,
            'top_longest'   => $longestCnt ? array_key_first($longestCnt) : null,
            'top_count'     => $longestCnt ? reset($longestCnt) : 0,
        ];

        $completedDrivers = User::query()
            ->where('usr_rolecode', 'driver')
            ->where('rec_status', 1)
            ->orderBy('usr_fullname')
            ->orderBy('usr_loginname')
            ->get();

        return view('driver_hub::dispatcher.completed', [
            'spks'      => $paginator,
            'summary'   => $summary,
            'phases'    => $phaseLabels,
            'from'      => $from,
            'to'        => $to,
            'q'         => $q,
            'driverId'  => $driverId,
            'closeType' => $closeType,
            'drivers'   => $completedDrivers,
        ]);
    }

    /**
     * Halaman tracking durasi SPK per fase (versi full page, fallback non-JS).
     * Menampilkan tabel SPK dengan durasi tiap fase + fase terlama.
     * Filter via query string (sama dengan export()).
     *
     * Tabel dipaginate (10/halaman) dari $rows yang sudah dihitung buildTracking()
     * — tanpa query DB kedua — karena summary/rata-rata fase di atas tabel tetap
     * butuh menghitung atas seluruh hasil filter, bukan cuma halaman aktif.
     */
    public function tracking(Request $request)
    {
        [$from, $to, $rows, $phases, $summary] = $this->buildTracking($request);

        $perPage = 10;
        $page    = max(1, (int) $request->query('page', 1));
        $paginatedRows = new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        $driverList = User::where('usr_rolecode', 'driver')
            ->where('rec_status', 1)
            ->orderBy('usr_fullname')
            ->orderBy('usr_loginname')
            ->get();

        return view('driver_hub::dispatcher.tracking', [
            'rows'       => $paginatedRows,
            'phases'     => array_keys($phases),
            'summary'    => $summary,
            'from'       => $from,
            'to'         => $to,
            'driverList' => $driverList,
            'filters'    => [
                'status'    => $request->query('status'),
                'driver_id' => $request->query('driver_id'),
                'q'         => $request->query('q'),
            ],
        ]);
    }

    /**
     * Bentuk payload tracking yang siap dipakai di Blade/JSON.
     * Versi serializable (tidak return Collection of objects).
     */
    private function trackingPayload(Request $request): array
    {
        [$from, $to, $rows, $phases, $summary] = $this->buildTracking($request);

        $phaseLabels = array_keys($phases);

        $serialRows = $rows->map(function ($r) use ($phaseLabels) {
            $spk = $r->spk;
            return [
                'code'          => $spk->drv_spk_code,
                'dn'            => $spk->drv_tr_dn_finalcode,
                'status'        => $spk->drv_status,
                'date'          => optional($spk->drv_spk_date)->format('Y-m-d H:i'),
                'driver'        => $spk->driver?->display_name,
                'helper'        => $spk->drv_helper_code,
                'vehicle'       => $spk->drv_vehicle_code,
                'truck_type'    => $spk->drv_typetruck,
                'from'          => $spk->fromLonglat?->drv_name ?: $spk->drv_from_code,
                'dest'          => $spk->destLonglat?->drv_name ?: $spk->drv_dest_code,
                'start'         => $r->start?->format('Y-m-d H:i'),
                'end'           => $r->end?->format('Y-m-d H:i'),
                'total_sec'     => $r->total_sec,
                'total_min'     => $r->total_min,
                'phase_sec'     => array_map(fn ($l) => $r->phase_sec[$l] ?? null, $phaseLabels),
                'phase_min'     => array_map(fn ($l) => $r->phase_min[$l] ?? null, $phaseLabels),
                'timeline'      => $r->timeline,
                'longest_label' => $r->longest_label,
                'longest_sec'   => $r->longest_sec,
                'longest_min'   => $r->longest_min,
                'show_url'      => route('driver-hub.web.trips.show', $spk->drv_spk_code),
            ];
        })->values()->all();

        // Top SPK selesai berdasarkan total durasi — buat chart komposisi per-SPK.
        $topSpk = collect($serialRows)
            ->filter(fn ($r) => $r['total_sec'] !== null)
            ->sortByDesc('total_sec')
            ->take(8)
            ->map(fn ($r) => [
                'code'      => $r['code'],
                'driver'    => $r['driver'],
                'total_sec' => $r['total_sec'],
                'total_min' => $r['total_min'],
                'phase_sec' => $r['phase_sec'],
                'phase_min' => $r['phase_min'],
                'timeline'  => $r['timeline'],
            ])
            ->values()
            ->all();

        return [
            'from'          => $from->toDateString(),
            'to'            => $to->toDateString(),
            'phases'        => $phaseLabels,
            'summary'       => $summary,
            'rows'          => $serialRows,
            'phase_avg_sec' => array_values($summary['phase_averages_sec']),
            'phase_avg'     => array_values($summary['phase_averages']),
            'longest_dist'  => $rows->pluck('longest_label')->filter()->countBy()->all(),
            'top_spk'       => $topSpk,
        ];
    }

    /**
     * Definisi fase + helper hitung durasi per SPK.
     * Dipakai bersama oleh tracking() (web view) dan export() (CSV).
     *
     * Fase tidak lagi statis — diturunkan dinamis dari urutan event aktual.
     * `$phases` di hasil = union semua label fase yang muncul di dataset,
     * urut menurut frekuensi pertama kemunculan (canonical kalau memungkinkan).
     *
     * @return array [$from, $to, Collection $rows, array $phases, array $summary]
     */
    private function buildTracking(Request $request): array
    {
        $from = $request->query('from')
            ? Carbon::parse($request->query('from'))->startOfDay()
            : Carbon::now()->subDays(30)->startOfDay();
        $to = $request->query('to')
            ? Carbon::parse($request->query('to'))->endOfDay()
            : Carbon::now()->endOfDay();

        // Urutan canonical (kalau muncul, ditempatkan di urutan ini).
        $canonicalOrder = [
            'Pool → Pabrik', 'Di Pabrik (muat)',
            'Pabrik → SPBU', 'Pabrik → Depo',
            'Di SPBU (isi BBM)',
            'SPBU → Depo', 'SPBU → Pabrik', 'SPBU → Pool',
            'Di Depo (bongkar)',
            'Depo → SPBU', 'Depo → Pool',
        ];

        $spks = Spk::query()
            ->with(['driver', 'fromLonglat', 'destLonglat', 'events' => fn ($q) => $q->orderBy('rec_datecreated')])
            ->where(function($q) {
                $q->whereNull('drv_co_code')->orWhere('drv_co_code', 'not like', 'WT-%');
            })
            ->whereBetween('drv_spk_date', [$from, $to])
            ->when($request->filled('status'), fn ($q) => $q->where('drv_status', $request->query('status')))
            ->when($request->filled('driver_id'), fn ($q) => $q->where('drv_driver_id', $request->query('driver_id')))
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = trim((string) $request->query('q'));
                $query->where(function ($w) use ($term) {
                    $w->where('drv_spk_code', 'like', "%{$term}%")
                      ->orWhere('drv_tr_dn_finalcode', 'like', "%{$term}%");
                });
            })
            ->orderByDesc('drv_spk_date')
            ->get();

        $observedLabels = []; // label => true, untuk union.

        $rows = $spks->map(function (Spk $spk) use (&$observedLabels) {
            $eventTimes = $spk->events
                ->groupBy('drv_event')
                ->map(fn ($g) => $g->first()->rec_datecreated);

            $tStart = $eventTimes->get(SpkEvent::EVENT_SCAN_OPEN);
            $tEnd   = $eventTimes->get(SpkEvent::EVENT_SCAN_CLOSE);
            $totalSec = ($tStart && $tEnd) ? (int) abs($tEnd->getTimestamp() - $tStart->getTimestamp()) : null;

            $timeline = self::timelineFor($spk->events);

            // Akumulasi per label (jika label muncul >1x dalam SPK, ambil terbesar — kasus retry/edge).
            $phaseSec = [];
            $longestLabel = null;
            $longestSec   = -1;
            foreach ($timeline as $ph) {
                $observedLabels[$ph['label']] = true;
                $phaseSec[$ph['label']] = max($phaseSec[$ph['label']] ?? 0, $ph['sec']);
                if ($ph['sec'] > $longestSec) {
                    $longestSec = $ph['sec'];
                    $longestLabel = $ph['label'];
                }
            }
            $phaseMin = array_map(fn ($s) => (int) round($s / 60), $phaseSec);

            return (object) [
                'spk'           => $spk,
                'start'         => $tStart,
                'end'           => $tEnd,
                'total_sec'     => $totalSec,
                'total_min'     => $totalSec === null ? null : (int) round($totalSec / 60),
                'timeline'      => $timeline,
                'phase_sec'     => $phaseSec,
                'phase_min'     => $phaseMin,
                'longest_label' => $longestLabel,
                'longest_sec'   => $longestSec >= 0 ? $longestSec : null,
                'longest_min'   => $longestSec >= 0 ? (int) round($longestSec / 60) : null,
            ];
        });

        // Susun phases label = canonical first (jika muncul), lalu sisanya alfabet.
        $phaseLabels = [];
        foreach ($canonicalOrder as $lbl) {
            if (isset($observedLabels[$lbl])) {
                $phaseLabels[] = $lbl;
                unset($observedLabels[$lbl]);
            }
        }
        $extra = array_keys($observedLabels);
        sort($extra);
        $phaseLabels = array_merge($phaseLabels, $extra);

        // $phases dipakai export() — pertahankan kontrak [label => null] (tidak butuh event tuple lagi).
        $phases = array_fill_keys($phaseLabels, null);

        // Ringkasan: rata-rata per fase + fase terlama paling sering muncul.
        $phaseAveragesSec = [];
        $phaseAverages    = [];
        foreach ($phaseLabels as $label) {
            $vals = $rows->pluck('phase_sec.' . $label)->filter(fn ($v) => $v !== null);
            if ($vals->isNotEmpty()) {
                $avgSec = (int) round($vals->avg());
                $phaseAveragesSec[$label] = $avgSec;
                $phaseAverages[$label]    = (int) round($avgSec / 60);
            } else {
                $phaseAveragesSec[$label] = null;
                $phaseAverages[$label]    = null;
            }
        }
        $longestCounts = $rows->pluck('longest_label')->filter()->countBy()->sortDesc();

        $completedRows = $rows->filter(fn ($r) => $r->total_sec !== null);
        $summary = [
            'total_rows'         => $rows->count(),
            'completed'          => $completedRows->count(),
            'avg_total_sec'      => $completedRows->isNotEmpty() ? (int) round($completedRows->avg('total_sec')) : null,
            'max_total_sec'      => $completedRows->isNotEmpty() ? (int) $completedRows->max('total_sec') : null,
            'min_total_sec'      => $completedRows->isNotEmpty() ? (int) $completedRows->min('total_sec') : null,
            'avg_total_min'      => $completedRows->isNotEmpty() ? (int) round($completedRows->avg('total_sec') / 60) : null,
            'max_total_min'      => $completedRows->isNotEmpty() ? (int) round($completedRows->max('total_sec') / 60) : null,
            'min_total_min'      => $completedRows->isNotEmpty() ? (int) round($completedRows->min('total_sec') / 60) : null,
            'phase_averages_sec' => $phaseAveragesSec,
            'phase_averages'     => $phaseAverages,
            'top_longest_phase'  => $longestCounts->keys()->first(),
            'top_longest_count'  => $longestCounts->values()->first() ?? 0,
        ];

        return [$from, $to, $rows, $phases, $summary];
    }

    /**
     * Export tracking SPK ke CSV (Excel-friendly).
     */
    public function export(Request $request): StreamedResponse
    {
        [$from, $to, $rows, $phases] = $this->buildTracking($request);

        $filename = 'tracking-spk_'
            . $from->format('Ymd') . '-' . $to->format('Ymd')
            . '_' . Carbon::now()->format('His') . '.csv';

        return response()->streamDownload(function () use ($rows, $phases) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel deteksi UTF-8.

            $header = [
                'Kode SPK', 'DN', 'Status', 'Tanggal Terbit',
                'Driver', 'ID RCM Driver', 'Helper',
                'Kendaraan', 'Tipe Truck',
                'Asal', 'Tujuan',
                'Mulai (scan_open)', 'Selesai (scan_close)',
                'Total Durasi (menit)',
            ];
            foreach (array_keys($phases) as $label) {
                $header[] = $label . ' (menit)';
            }
            $header[] = 'Fase Terlama';
            $header[] = 'Durasi Fase Terlama (menit)';
            $header[] = 'Catatan';
            fputcsv($out, $header);

            foreach ($rows as $r) {
                $spk = $r->spk;
                $row = [
                    $spk->drv_spk_code,
                    $spk->drv_tr_dn_finalcode ?: '',
                    $spk->drv_status,
                    optional($spk->drv_spk_date)->format('Y-m-d H:i'),
                    $spk->driver?->display_name ?: '',
                    $spk->drv_rcm_drv_id ?: '',
                    $spk->drv_helper_code ?: '',
                    $spk->drv_vehicle_code ?: '',
                    $spk->drv_typetruck ?: '',
                    $spk->fromLonglat?->drv_name ?: $spk->drv_from_code,
                    $spk->destLonglat?->drv_name ?: $spk->drv_dest_code,
                    $r->start?->format('Y-m-d H:i') ?? '',
                    $r->end?->format('Y-m-d H:i') ?? '',
                    $r->total_min ?? '',
                ];
                foreach (array_keys($phases) as $label) {
                    $row[] = $r->phase_min[$label] ?? '';
                }
                $row[] = $r->longest_label ?? '';
                $row[] = $r->longest_min ?? '';
                $row[] = $spk->drv_note ?: '';

                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
