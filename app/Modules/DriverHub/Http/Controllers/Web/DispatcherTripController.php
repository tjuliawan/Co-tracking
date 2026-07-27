<?php

namespace App\Modules\DriverHub\Http\Controllers\Web;

use App\Modules\DriverHub\Models\AuditLog;
use App\Modules\DriverHub\Models\Longlat;
use App\Modules\DriverHub\Models\Route as DrvRoute;
use App\Modules\DriverHub\Models\Spk;
use App\Modules\DriverHub\Models\SpkBbm;
use App\Modules\DriverHub\Models\SpkRouteOverride;
use App\Modules\DriverHub\Models\SpkEvent;
use App\Modules\DriverHub\Models\User;
use App\Modules\DriverHub\Services\DriverProvisioningService;
use App\Modules\DriverHub\Services\ImportSpkFromRcmService;
use App\Modules\DriverHub\Services\RcmSpkBrowserService;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Panel Web (Dispatcher) — pembuatan SPK ke table modern drv_tr_spk.
 *
 * Cutover: tidak lagi menulis drvhub_work_orders / drvhub_deliveries.
 */
class DispatcherTripController extends Controller
{
    public function __construct(
        private readonly RcmSpkBrowserService $rcmBrowser,
        private readonly ImportSpkFromRcmService $importFromRcmSvc,
        private readonly DriverProvisioningService $driverProvisioning,
    ) {
    }

    public function index(Request $request)
    {
        $status   = (string) $request->query('status', '');
        $areaCode = (string) $request->query('area_code', '');
        $driverId = (string) $request->query('driver_id', '');
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo   = trim((string) $request->query('date_to', ''));
        $q        = trim((string) $request->query('q', ''));
        $coType   = trim((string) $request->query('co_type', ''));
        $sortBy   = trim((string) $request->query('sort_by', 'drv_spk_date'));
        $sortDir  = trim((string) $request->query('sort_dir', 'desc'));

        if (!in_array($sortDir, ['asc', 'desc'])) $sortDir = 'desc';
        if (!in_array($sortBy, ['drv_spk_code', 'drv_spk_date', 'drv_status'])) $sortBy = 'drv_spk_date';

        $query = Spk::query()
            ->with(['driver', 'fromLonglat', 'destLonglat'])
            ->orderBy($sortBy, $sortDir);

        if ($coType === 'wt') {
            $query->where('drv_co_code', 'like', 'WT-%');
        } elseif ($coType === 'reguler') {
            $query->where(function($q) {
                $q->whereNull('drv_co_code')->orWhere('drv_co_code', 'not like', 'WT-%');
            });
        }

        if ($status !== '') {
            $query->where('drv_status', $status);
        }
        if ($areaCode !== '') {
            $query->where('rec_areacode', $areaCode);
        }
        if ($driverId !== '') {
            $query->where('drv_driver_id', $driverId);
        }
        if ($dateFrom !== '') {
            $query->whereDate('drv_spk_date', '>=', $dateFrom);
        }
        if ($dateTo !== '') {
            $query->whereDate('drv_spk_date', '<=', $dateTo);
        }
        if ($q !== '') {
            $query->where(function ($qq) use ($q) {
                $qq->where('drv_spk_code', 'like', "%{$q}%")
                   ->orWhere('drv_tr_dn_finalcode', 'like', "%{$q}%")
                   ->orWhereHas('driver', fn ($dq) =>
                       $dq->where('usr_loginname', 'like', "%{$q}%")
                          ->orWhere('usr_fullname', 'like', "%{$q}%")
                   );
            });
        }

        $spks     = $query->paginate(10)->withQueryString();
        $statuses = [
            Spk::STATUS_ISSUED, Spk::STATUS_ACCEPTED, Spk::STATUS_IN_PROGRESS,
            Spk::STATUS_CLOSED, Spk::STATUS_EXPIRED, Spk::STATUS_CANCELLED,
        ];
        $areas   = $this->rcmBrowser->todayAreas();
        $driverQuery = User::query()
            ->where('usr_rolecode', 'driver')
            ->where('rec_status', 1);

        $currentUser = Auth::guard('drvhub_web')->user();
        if ($currentUser && !$currentUser->isAdmin() && !empty($currentUser->rec_areacode)) {
            // Banyak driver belum punya rec_areacode terisi (data historis,
            // termasuk driver lokal di luar RCM) — exact-match filter ini
            // dulu diam-diam menyembunyikan driver aktif & valid dari daftar
            // pilihan. Driver tanpa areacode dianggap "belum terkelompokkan"
            // dan tetap ditampilkan ke semua dispatcher; yang benar-benar
            // disembunyikan hanya driver yang eksplisit milik areacode LAIN.
            $driverQuery->where(function ($q) use ($currentUser) {
                $q->where('rec_areacode', $currentUser->rec_areacode)
                  ->orWhereNull('rec_areacode')
                  ->orWhere('rec_areacode', '');
            });
        }

        $drivers = $driverQuery->orderBy('usr_loginname')
            ->get(['id', 'usr_loginname', 'usr_fullname']);

        return view('driver_hub::dispatcher.trips.index', [
            'spks'     => $spks,
            'statuses' => $statuses,
            'status'   => $status,
            'areaCode' => $areaCode,
            'driverId' => $driverId,
            'dateFrom' => $dateFrom,
            'dateTo'   => $dateTo,
            'areas'    => $areas,
            'drivers'  => $drivers,
            'coType'   => $coType,
            'q'        => $q,
            'sortBy'   => $sortBy,
            'sortDir'  => $sortDir,
        ]);
    }

    // =====================================================================
    // RCM Import flow
    // =====================================================================

    /**
     * Halaman browse SPK dari RCM (tr_kp_order_DN).
     */
    public function browseRcm(Request $request)
    {
        $filters = [
            'q'        => trim((string) $request->query('q', '')),
            'areacode' => trim((string) $request->query('area_code', '')),
            'driver'   => trim((string) $request->query('driver', '')),
            'date'     => trim((string) $request->query('date', '')),
            'window'   => $request->query('window', ''),
        ];
        $page = $this->rcmBrowser->list($filters, 25);

        // SPK yang sudah ter-import → flag di tampilan.
        $codes = collect($page->items())->pluck('kporderdn_spk')->all();
        $imported = Spk::query()->whereIn('drv_spk_code', $codes)->pluck('drv_spk_code')->all();

        // Resolve nama driver untuk seluruh row halaman ini, agar kolom
        // "Driver" menampilkan nama (Drv_FistName) bukan kode aneh.
        $driverIds = collect($page->items())
            ->pluck('kporderdn_Driver_code')
            ->filter()
            ->unique()
            ->values()
            ->all();
        $driverNames = $this->rcmBrowser->lookupDriverNames($driverIds);

        return view('driver_hub::dispatcher.trips.rcm.browse', [
            'page'        => $page,
            'filters'     => $filters,
            'imported'    => array_flip($imported),
            'driverNames' => $driverNames,
        ]);
    }

    /**
     * Form preview + isi field tambahan untuk import 1 SPK dari RCM.
     */
    public function importFromRcmForm(Request $request, string $kporderdnSpk)
    {
        $rcmRow = $this->rcmBrowser->find($kporderdnSpk);
        abort_if(! $rcmRow, 404, 'SPK tidak ditemukan di RCM.');

        $already = Spk::query()->where('drv_spk_code', $kporderdnSpk)->first();

        $destinations = Longlat::query()
            ->orderBy('drv_codedesc')
            ->orderBy('drv_code_longlat')
            ->get();

        $pools     = $destinations->where('drv_codedesc', 'POOL')->values();
        $factories = $destinations->where('drv_codedesc', 'PABRIK')->values();
        $depots    = $destinations->where('drv_codedesc', 'DEPO')->values();

        $route = DrvRoute::query()
            ->with(['point1', 'point2', 'point3', 'point4', 'point5', 'point6'])
            ->where('route_vhcl_code', $rcmRow->kporderdn_route_vhcl_code ?? '')
            ->first();

        // Bangun list titik rute terurut (skip null).
        // Auto-deteksi POSISIONAL — tidak bergantung drv_codedesc (POOL/PABRIK/DEPO):
        //
        //   point1 → titik scan buka/tutup (pool)
        //   point2 → titik muat (from/origin)
        //   point3+ → iterasi: titik pertama yang bukan SPBU dan bukan sama
        //              dengan pool/from = titik tujuan bongkar
        //
        // Codedesc tetap dipakai HANYA untuk deteksi SPBU (isFuelStop()),
        // karena SPBU selalu identik "isi BBM" di posisi manapun.
        // Untuk PABRIK/DEPO/POOL: posisi di route adalah sumber kebenaran.
        $routePoints = [];
        $autoPool = null;
        $autoFrom = null;
        $autoDest = null;
        if ($route) {
            foreach ([1, 2, 3, 4, 5, 6] as $i) {
                $p = $route->{'point' . $i};
                if (! $p) continue;
                $routePoints[] = $p;
            }

            // point1 = titik scan (pool) — apapun tipenya
            if (isset($routePoints[0])) {
                $autoPool = $routePoints[0]->drv_code_longlat;
            }
            // point2 = titik muat (from) — apapun tipenya
            if (isset($routePoints[1])) {
                $autoFrom = $routePoints[1]->drv_code_longlat;
            }
            // point3+ = tujuan: pertama yang bukan SPBU dan berbeda dari pool & from
            foreach (array_slice($routePoints, 2) as $p) {
                if (! $p->isFuelStop()
                    && $p->drv_code_longlat !== $autoPool
                    && $p->drv_code_longlat !== $autoFrom
                ) {
                    $autoDest = $p->drv_code_longlat;
                    break;
                }
            }
        }

        $rcmDriverName = trim((string) ($rcmRow->kporderdn_Driver_code ?? ''));
        $autoDriver = $rcmDriverName !== ''
            ? User::query()->where('rcm_drv_id', $rcmDriverName)->where('usr_rolecode', 'driver')->first()
            : null;

        // Lookup nama driver dari RCM.ms_driver untuk Driver Plan & Aktual,
        // supaya UI tampil sebagai nama, bukan kode aneh seperti `01-02-0200`.
        $rcmDriverNameMap = $this->rcmBrowser->lookupDriverNames([
            $rcmRow->kporderdn_Driver_code ?? null,
            $rcmRow->kporderdn_Drivercodereal ?? null,
        ]);

        $driverQuery = User::query()
            ->where('usr_rolecode', 'driver')
            ->where('rec_status', 1);

        $currentUser = Auth::guard('drvhub_web')->user();
        if ($currentUser && !$currentUser->isAdmin() && !empty($currentUser->rec_areacode)) {
            // Banyak driver belum punya rec_areacode terisi (data historis,
            // termasuk driver lokal di luar RCM) — exact-match filter ini
            // dulu diam-diam menyembunyikan driver aktif & valid dari daftar
            // pilihan. Driver tanpa areacode dianggap "belum terkelompokkan"
            // dan tetap ditampilkan ke semua dispatcher; yang benar-benar
            // disembunyikan hanya driver yang eksplisit milik areacode LAIN.
            $driverQuery->where(function ($q) use ($currentUser) {
                $q->where('rec_areacode', $currentUser->rec_areacode)
                  ->orWhereNull('rec_areacode')
                  ->orWhere('rec_areacode', '');
            });
        }

        $drivers = $driverQuery->orderBy('usr_loginname')
            ->get();

        return view('driver_hub::dispatcher.trips.rcm.import', [
            'rcm'              => $rcmRow,
            'already'          => $already,
            'route'            => $route,
            'routePoints'      => $routePoints,
            'autoPool'         => $autoPool,
            'autoFrom'         => $autoFrom,
            'autoDest'         => $autoDest,
            'autoDriver'       => $autoDriver,
            'drivers'          => $drivers,
            'pools'            => $pools,
            'factories'        => $factories,
            'depots'           => $depots,
            'destinations'     => $destinations,  // semua longlat untuk dropdown scan point
            'rcmDriverNameMap' => $rcmDriverNameMap,
        ]);
    }

    public function importFromRcm(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kporderdn_spk'          => ['required', 'string', 'max:50'],
            'pool_dest_code'         => ['required', 'string', 'max:20'],
            'from_dest_code'         => ['nullable', 'string', 'max:20'],
            'dest_code'              => ['nullable', 'string', 'max:20'],
            'driver_id'              => ['nullable', 'integer'],
            'allow_reassign'         => ['nullable', 'boolean'],
            'expires_at'             => ['nullable', 'date'],
            'note'                   => ['nullable', 'string', 'max:500'],
            'wajib_bbm'              => ['nullable', 'boolean'],
            'items'                  => ['nullable', 'array'],
            'items.*.product_code'   => ['nullable', 'string', 'max:50'],
            'items.*.product_desc'   => ['nullable', 'string', 'max:200'],
            'items.*.qty_plan'       => ['nullable', 'numeric'],
            'items.*.dntype_code'    => ['nullable', 'string', 'max:50'],
            'items.*.note'           => ['nullable', 'string', 'max:200'],
        ]);

        $data['allow_reassign']  = (bool) ($data['allow_reassign'] ?? false);
        $data['wajib_bbm']       = (bool) ($data['wajib_bbm'] ?? false);
        $data['issuer_loginname'] = Auth::guard('drvhub_web')->user()?->usr_loginname ?? 'dispatcher_web';
        if (! empty($data['items'])) {
            $data['items'] = array_values(array_filter($data['items'], fn ($r) => ! empty($r['product_code'])));
        }

        $spk = $this->importFromRcmSvc->execute($data);

        AuditLog::log('import_spk', $spk, null, ['kporderdn_spk' => $data['kporderdn_spk']]);

        return redirect()
            ->route('driver-hub.web.trips.show', $spk->id)
            ->with('success', 'SPK ' . $spk->drv_spk_code . ' berhasil di-import dari RCM.');
    }

    public function refreshFromRcm(int $spk): RedirectResponse
    {
        $row = Spk::query()->findOrFail($spk);
        $actor = Auth::guard('drvhub_web')->user()?->usr_loginname ?? 'dispatcher_web';
        $fresh = $this->importFromRcmSvc->refresh($row->drv_spk_code, $actor);

        $msg = 'Snapshot RCM SPK ' . $fresh->drv_spk_code . ' ter-update '
             . $fresh->drv_rcm_synced_at?->format('d M Y H:i') . '.';
        if ($fresh->drv_tr_dn_finalcode) {
            $msg .= ' DN: ' . $fresh->drv_tr_dn_finalcode;
        }

        return redirect()
            ->route('driver-hub.web.trips.show', $fresh->id)
            ->with('success', $msg);
    }

    /**
     * Provision akun drvhub_users baru dari RCM.ms_driver.
     * Dipanggil dari halaman import ketika autoDriver = null.
     */
    public function provisionDriverFromRcm(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'rcm_drv_id'    => ['required', 'string', 'max:80'],
            'kporderdn_spk' => ['nullable', 'string', 'max:50'],
        ]);

        $result = $this->driverProvisioning->provisionFromRcm(
            $data['rcm_drv_id'],
            'dispatcher_web',
        );

        $user = $result['user'];
        $tempPwd = $result['temp_password'];

        $msg = 'Akun driver "' . $user->usr_loginname . '" berhasil dibuat. '
             . 'Password sementara: ' . $tempPwd
             . ' — mohon disampaikan ke driver dan minta untuk segera diganti saat login pertama.';

        // Kembali ke import form kalau dipanggil dari sana, supaya
        // dispatcher bisa langsung lanjut.
        if (! empty($data['kporderdn_spk'])) {
            return redirect()
                ->route('driver-hub.web.trips.rcm.import.form', $data['kporderdn_spk'])
                ->with('success', $msg)
                ->with('provisioned_user_id', $user->id);
        }

        return back()->with('success', $msg);
    }

    /**
     * Sambungkan user lokal yang sudah ada ke Drv_Id RCM.
     */
    public function linkDriverToRcm(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id'       => ['required', 'integer'],
            'rcm_drv_id'    => ['required', 'string', 'max:80'],
            'kporderdn_spk' => ['nullable', 'string', 'max:50'],
        ]);

        $user = $this->driverProvisioning->linkExistingUser($data['user_id'], $data['rcm_drv_id']);

        $msg = 'Akun "' . $user->usr_loginname . '" berhasil dihubungkan ke driver RCM.';

        if (! empty($data['kporderdn_spk'])) {
            return redirect()
                ->route('driver-hub.web.trips.rcm.import.form', $data['kporderdn_spk'])
                ->with('success', $msg);
        }

        return back()->with('success', $msg);
    }

    public function show(int $spk)
    {
        $row = Spk::query()
            ->with([
                'driver', 'fromLonglat', 'destLonglat', 'items',
                'meta.pool',
                'route.point1', 'route.point2', 'route.point3',
                'route.point4', 'route.point5', 'route.point6',
                'events'   => fn ($q) => $q->orderBy('rec_datecreated'),
                'bbmLogs'  => fn ($q) => $q->orderBy('rec_datecreated'),
                'bbmLogs.spbu',
                'routeOverrides' => fn ($q) => $q->orderByDesc('drv_requested_at'),
                'routeOverrides.newPoint',
                'routeOverrides.origPoint',
                'closedViaRequest',
            ])
            ->findOrFail($spk);

        $drivers = User::query()
            ->where('usr_rolecode', 'driver')
            ->where('rec_status', 1)
            ->orderBy('usr_loginname')
            ->get();

        // Semua titik longlat aktif untuk dropdown pilih titik baru
        $longlats = Longlat::query()
            ->where('rec_status', 1)
            ->orderBy('drv_codedesc')
            ->orderBy('drv_name')
            ->get(['drv_code_longlat', 'drv_name', 'drv_codedesc']);

        // Ambil data tracking jika ada
        $trackingPoints = \App\Modules\DriverHub\Models\SpkTracking::query()
            ->where('spk_id', $spk)
            ->orderBy('recorded_at')
            ->get();

        return view('driver_hub::dispatcher.trips.single.show', [
            'spk'            => $row,
            'drivers'        => $drivers,
            'longlats'       => $longlats,
            'trackingPoints' => $trackingPoints,
        ]);
    }

    /**
     * Endpoint JSON untuk auto-refresh live map tracking
     */
    public function trackingDataJson(int $spk)
    {
        $trackingPoints = \App\Modules\DriverHub\Models\SpkTracking::query()
            ->where('spk_id', $spk)
            ->orderBy('recorded_at')
            ->get();
            
        return response()->json($trackingPoints);
    }

    public function print(int $spk)
    {
        $row = Spk::query()
            ->with([
                'driver', 'fromLonglat', 'destLonglat', 'items',
                'meta.pool',
                'route.point1', 'route.point2', 'route.point3',
                'route.point4', 'route.point5', 'route.point6',
                'events' => fn ($q) => $q->orderBy('rec_datecreated'),
                'bbmLogs' => fn ($q) => $q->orderBy('rec_datecreated'),
                'bbmLogs.spbu',
            ])
            ->findOrFail($spk);

        return view('driver_hub::dispatcher.trips.single.print', ['spk' => $row]);
    }

    /**
     * Dispatcher approve / reject 1 record drv_tr_spk_bbm.
     * Berjalan dengan policy ringan: hanya dispatcher / admin / super_admin
     * (sudah diproteksi middleware 'drvhub.web' di group route).
     */
    public function approveBbm(Request $request, int $spk, int $bbmId): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'string', 'in:approve,reject'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $spkRow = Spk::query()->findOrFail($spk);
        /** @var SpkBbm $bbm */
        $bbm = SpkBbm::query()
            ->where('id', $bbmId)
            ->where('drv_spk_code', $spkRow->drv_spk_code)
            ->firstOrFail();

        if ($bbm->drv_approval_status !== SpkBbm::APPROVAL_PENDING) {
            return back()->with('error', 'BBM ini sudah pernah diputuskan (status: ' . $bbm->drv_approval_status . ').');
        }

        $actor = (string) (Auth::guard('drvhub_web')->user()?->usr_loginname ?? 'system');

        if ($data['action'] === 'approve') {
            $bbm->update([
                'drv_approval_status'  => SpkBbm::APPROVAL_APPROVED,
                'drv_approved_by'      => $actor,
                'drv_approved_at'      => now(),
                'drv_rejection_reason' => null,
                'rec_userupdated'      => $actor,
            ]);
            $msg = 'BBM #' . $bbm->id . ' di-approve.';
        } else {
            if (empty($data['reason'])) {
                return back()->withErrors(['reason' => 'Alasan penolakan wajib diisi.']);
            }
            $bbm->update([
                'drv_approval_status'  => SpkBbm::APPROVAL_REJECTED,
                'drv_approved_by'      => $actor,
                'drv_approved_at'      => now(),
                'drv_rejection_reason' => $data['reason'],
                'rec_userupdated'      => $actor,
            ]);
            $msg = 'BBM #' . $bbm->id . ' ditolak.';
        }

        AuditLog::log('approve_bbm', $spkRow, null, [
            'bbm_id' => $bbm->id, 
            'action' => $data['action'], 
            'reason' => $data['reason'] ?? null
        ]);

        return redirect()
            ->route('driver-hub.web.trips.show', $spk)
            ->with('success', $msg);
    }

    /**
     * QR code SVG. Berisi `qr_token` (ULID) dari drv_tr_spk_meta, BUKAN
     * drv_spk_code. Driver scan QR ini di handheld untuk fire scan-open.
     */
    public function qr(string $code): Response
    {
        $spk = Spk::query()
            ->with('meta')
            ->where('drv_spk_code', $code)
            ->firstOrFail();

        $token = optional($spk->meta)->drv_qr_token;
        abort_if(! $token, 404, 'QR token belum tersedia untuk SPK ini.');

        $renderer = new ImageRenderer(
            new RendererStyle(280, 1),
            new SvgImageBackEnd()
        );
        $writer = new Writer($renderer);
        $svg = $writer->writeString($token);

        return response($svg, 200, [
            'Content-Type'  => 'image/svg+xml',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * POST /trips/{spk}/force-close  [DIHAPUS — gunakan cancelRequest → SPV approve]
     * Ditandai deprecated; route sudah dihapus dari web.php.
     */
    private function forceClose(Request $request, int $spk): RedirectResponse
    {
        $data = $request->validate([
            'reason'          => ['required', 'string', 'max:500'],
            'spk_snapshot_at' => ['nullable', 'string'],
        ]);

        $row = Spk::query()->findOrFail($spk);

        if (in_array($row->drv_status, [Spk::STATUS_CLOSED, Spk::STATUS_CANCELLED, Spk::STATUS_EXPIRED])) {
            return back()->with('error', 'SPK sudah tidak aktif (status: ' . $row->drv_status . ').');
        }

        // HE20: optimistic concurrency — cegah dua dispatcher beraksi bersamaan.
        if (! empty($data['spk_snapshot_at'])) {
            try {
                $snapshot = \Illuminate\Support\Carbon::parse($data['spk_snapshot_at']);
                if ($row->updated_at && $row->updated_at->gt($snapshot->addSecond())) {
                    return back()->with('error',
                        'Data SPK berubah sejak halaman ini dibuka (kemungkinan dispatcher lain baru saja melakukan aksi). ' .
                        'Refresh halaman dan coba lagi.'
                    );
                }
            } catch (\Throwable) { /* parse error → lewati saja */ }
        }

        $actor = (string) (Auth::guard('drvhub_web')->user()?->usr_loginname ?? 'system');

        $row->load('meta');

        DB::transaction(function () use ($row, $data, $actor) {
            $row->update([
                'drv_status'      => Spk::STATUS_CANCELLED,
                'drv_note'        => 'Dibatalkan paksa oleh Dispatcher: ' . $data['reason'],
                'rec_userupdated' => $actor,
            ]);

            // Tulis event 'force_closed' ke drv_tr_spk_event agar audit trail
            // tersedia di timeline SPK (bukan hanya di drv_audit_logs).
            // Gunakan pool_dest_code sebagai titik referensi (tidak ada GPS nyata
            // karena aksi ini dilakukan dari web panel PC dispatcher).
            $destCode = $row->meta?->drv_pool_dest_code
                ?? $row->drv_from_code
                ?? $row->drv_dest_code;

            if ($destCode) {
                SpkEvent::create([
                    'drv_spk_code'        => $row->drv_spk_code,
                    'drv_event'           => 'force_closed',
                    'drv_dest_code'       => $destCode,
                    'drv_latitude'        => 0.0,
                    'drv_longitude'       => 0.0,
                    'drv_distance_m'      => 0,
                    'drv_note'            => 'Force close oleh dispatcher. Alasan: ' . $data['reason'],
                    'drv_actor_loginname' => $actor,
                    'rec_areacode'        => (string) $row->rec_areacode,
                    'rec_comcode'         => (string) $row->rec_comcode,
                ]);
            }
        });

        AuditLog::log('force_close_spk', $row, null, ['reason' => $data['reason']]);

        return redirect()
            ->route('driver-hub.web.trips.show', $spk)
            ->with('success', 'SPK ' . $row->drv_spk_code . ' berhasil ditutup paksa.');
    }

    // =========================================================================
    // OVERRIDE TITIK RUTE SPK — request oleh Dispatcher, approval oleh SPV
    // =========================================================================

    /**
     * POST /trips/{spk}/route-override
     * Dispatcher mengajukan perubahan titik pada posisi tertentu (point 1–6).
     * SPK terus berjalan normal — override baru berlaku setelah SPV approve.
     */
    public function routeOverrideRequest(Request $request, int $spk): RedirectResponse
    {
        $data = $request->validate([
            'point_pos'  => ['required', 'integer', 'min:1', 'max:6'],
            'new_code'   => ['required', 'string', 'max:50',
                             'exists:drv_tr_longlat,drv_code_longlat'],
            'reason'     => ['required', 'string', 'max:500'],
        ]);

        $row = Spk::query()->findOrFail($spk);

        if (in_array($row->drv_status, [Spk::STATUS_CLOSED, Spk::STATUS_CANCELLED, Spk::STATUS_EXPIRED])) {
            return back()->with('error', 'SPK sudah tidak aktif.');
        }

        // Cegah duplikat pending pada posisi yang sama
        $existingPending = SpkRouteOverride::query()
            ->where('drv_spk_id', $spk)
            ->where('drv_point_pos', $data['point_pos'])
            ->where('drv_override_status', SpkRouteOverride::STATUS_PENDING)
            ->exists();

        if ($existingPending) {
            return back()->with('error', 'Sudah ada permohonan ubah titik pada posisi ini yang menunggu persetujuan SPV.');
        }

        // Ambil kode titik asli dari rute template
        $origCode = null;
        if ($row->route) {
            $origCode = $row->route->{'ms_point_' . $data['point_pos']};
        }

        $actor = (string) (Auth::guard('drvhub_web')->user()?->usr_loginname ?? 'system');

        SpkRouteOverride::create([
            'drv_spk_id'          => $spk,
            'drv_spk_code'        => $row->drv_spk_code,
            'drv_point_pos'       => $data['point_pos'],
            'drv_orig_code'       => $origCode,
            'drv_new_code'        => $data['new_code'],
            'drv_reason'          => $data['reason'],
            'drv_requested_by'    => $actor,
            'drv_requested_at'    => now(),
            'drv_override_status' => SpkRouteOverride::STATUS_PENDING,
            'rec_status'          => 1,
        ]);

        AuditLog::log('route_override_request', $row, null, [
            'point_pos' => $data['point_pos'],
            'orig_code' => $origCode,
            'new_code'  => $data['new_code'],
            'reason'    => $data['reason'],
        ]);

        return back()->with('success', 'Permohonan ubah titik rute diajukan ke SPV. SPK tetap berjalan dengan rute lama sampai disetujui.');
    }

    /**
     * POST /trips/{spk}/route-override/{override}/approve
     * SPV menyetujui perubahan titik — override berlaku efektif.
     */
    public function routeOverrideApprove(Request $request, int $spk, int $override): RedirectResponse
    {
        $user = Auth::guard('drvhub_web')->user();
        if (! $user || (! $user->isSpv() && ! $user->isAdmin())) {
            return back()->with('error', 'Hanya SPV atau Admin yang dapat menyetujui ubah titik rute.');
        }

        $ov = SpkRouteOverride::query()
            ->where('id', $override)
            ->where('drv_spk_id', $spk)
            ->firstOrFail();

        if (! $ov->isPending()) {
            return back()->with('error', 'Permohonan ini sudah diputuskan sebelumnya.');
        }

        $actor = (string) ($user->usr_loginname ?? 'system');

        $ov->update([
            'drv_override_status' => SpkRouteOverride::STATUS_APPROVED,
            'drv_approved_by'     => $actor,
            'drv_actioned_at'     => now(),
        ]);

        AuditLog::log('route_override_approve', $ov, null, [
            'point_pos'    => $ov->drv_point_pos,
            'orig_code'    => $ov->drv_orig_code,
            'new_code'     => $ov->drv_new_code,
            'requested_by' => $ov->drv_requested_by,
        ]);

        return back()->with('success', 'Override titik rute disetujui. Titik baru berlaku efektif.');
    }

    /**
     * POST /trips/{spk}/route-override/{override}/reject
     * SPV menolak perubahan titik — rute asli tetap berlaku.
     */
    public function routeOverrideReject(Request $request, int $spk, int $override): RedirectResponse
    {
        $user = Auth::guard('drvhub_web')->user();
        if (! $user || (! $user->isSpv() && ! $user->isAdmin())) {
            return back()->with('error', 'Hanya SPV atau Admin yang dapat menolak ubah titik rute.');
        }

        $data = $request->validate([
            'reject_reason' => ['required', 'string', 'max:500'],
        ]);

        $ov = SpkRouteOverride::query()
            ->where('id', $override)
            ->where('drv_spk_id', $spk)
            ->firstOrFail();

        if (! $ov->isPending()) {
            return back()->with('error', 'Permohonan ini sudah diputuskan sebelumnya.');
        }

        $actor = (string) ($user->usr_loginname ?? 'system');

        $ov->update([
            'drv_override_status' => SpkRouteOverride::STATUS_REJECTED,
            'drv_approved_by'     => $actor,
            'drv_reject_reason'   => $data['reject_reason'],
            'drv_actioned_at'     => now(),
        ]);

        AuditLog::log('route_override_reject', $ov, null, [
            'point_pos'     => $ov->drv_point_pos,
            'reject_reason' => $data['reject_reason'],
        ]);

        return back()->with('success', 'Permohonan ubah titik ditolak. Rute asli tetap berlaku.');
    }

    // =========================================================================
    // PEMBATALAN SPK — request oleh Dispatcher, approval oleh SPV
    // =========================================================================

    /**
     * POST /trips/{spk}/cancel-request
     * Dispatcher mengajukan permohonan pembatalan SPK dengan alasan.
     * SPK tidak langsung dibatalkan — menunggu approval SPV.
     */
    public function cancelRequest(Request $request, int $spk): RedirectResponse
    {
        $data = $request->validate([
            'cancel_reason' => ['required', 'string', 'max:500'],
        ]);

        $row = Spk::query()->findOrFail($spk);

        if (in_array($row->drv_status, [Spk::STATUS_CLOSED, Spk::STATUS_CANCELLED, Spk::STATUS_EXPIRED])) {
            return back()->with('error', 'SPK sudah tidak aktif (status: ' . $row->drv_status . ').');
        }
        if ($row->drv_cancel_status === Spk::CANCEL_PENDING) {
            return back()->with('error', 'Permohonan pembatalan sudah diajukan sebelumnya dan menunggu persetujuan SPV.');
        }

        $actor = (string) (Auth::guard('drvhub_web')->user()?->usr_loginname ?? 'system');

        $row->update([
            'drv_cancel_by'           => $actor,
            'drv_cancel_reason'       => $data['cancel_reason'],
            'drv_cancel_status'       => Spk::CANCEL_PENDING,
            'drv_cancel_approved_by'  => null,
            'drv_cancel_reject_reason'=> null,
            'drv_cancel_requested_at' => now(),
            'drv_cancel_actioned_at'  => null,
            'rec_userupdated'         => $actor,
        ]);

        AuditLog::log('cancel_request_spk', $row, null, ['reason' => $data['cancel_reason']]);

        return back()->with('success', 'Permohonan pembatalan SPK ' . $row->drv_spk_code . ' telah diajukan. Menunggu persetujuan SPV.');
    }

    /**
     * POST /trips/{spk}/cancel-approve
     * SPV menyetujui permohonan pembatalan — SPK langsung jadi cancelled.
     */
    public function cancelApprove(Request $request, int $spk): RedirectResponse
    {
        $user = Auth::guard('drvhub_web')->user();
        if (! $user || (! $user->isSpv() && ! $user->isAdmin())) {
            return back()->with('error', 'Hanya SPV atau Admin yang dapat menyetujui pembatalan.');
        }

        $row = Spk::query()->findOrFail($spk);

        if ($row->drv_cancel_status !== Spk::CANCEL_PENDING) {
            return back()->with('error', 'Tidak ada permohonan pembatalan yang menunggu persetujuan.');
        }

        $actor = (string) ($user->usr_loginname ?? 'system');

        DB::transaction(function () use ($row, $actor) {
            $row->update([
                'drv_status'             => Spk::STATUS_CANCELLED,
                'drv_cancel_status'      => Spk::CANCEL_APPROVED,
                'drv_cancel_approved_by' => $actor,
                'drv_cancel_actioned_at' => now(),
                'rec_userupdated'        => $actor,
            ]);

            // Audit trail di event timeline
            $destCode = $row->drv_dest_code ?? $row->drv_from_code;
            if ($destCode) {
                SpkEvent::create([
                    'drv_spk_code'        => $row->drv_spk_code,
                    'drv_event'           => 'cancelled',
                    'drv_dest_code'       => $destCode,
                    'drv_latitude'        => 0.0,
                    'drv_longitude'       => 0.0,
                    'drv_distance_m'      => 0,
                    'drv_note'            => 'Pembatalan disetujui oleh SPV ' . $actor . '. Alasan: ' . ($row->drv_cancel_reason ?? '—'),
                    'drv_actor_loginname' => $actor,
                    'rec_areacode'        => (string) $row->rec_areacode,
                    'rec_comcode'         => (string) $row->rec_comcode,
                ]);
            }
        });

        AuditLog::log('cancel_approve_spk', $row, null, [
            'cancel_by'     => $row->drv_cancel_by,
            'cancel_reason' => $row->drv_cancel_reason,
        ]);

        return back()->with('success', 'Pembatalan SPK ' . $row->drv_spk_code . ' telah disetujui.');
    }

    /**
     * POST /trips/{spk}/cancel-reject
     * SPV menolak permohonan pembatalan — SPK kembali aktif seperti semula.
     */
    public function cancelReject(Request $request, int $spk): RedirectResponse
    {
        $user = Auth::guard('drvhub_web')->user();
        if (! $user || (! $user->isSpv() && ! $user->isAdmin())) {
            return back()->with('error', 'Hanya SPV atau Admin yang dapat menolak pembatalan.');
        }

        $data = $request->validate([
            'reject_reason' => ['required', 'string', 'max:500'],
        ]);

        $row = Spk::query()->findOrFail($spk);

        if ($row->drv_cancel_status !== Spk::CANCEL_PENDING) {
            return back()->with('error', 'Tidak ada permohonan pembatalan yang menunggu persetujuan.');
        }

        $actor = (string) ($user->usr_loginname ?? 'system');

        $row->update([
            'drv_cancel_status'        => Spk::CANCEL_REJECTED,
            'drv_cancel_approved_by'   => $actor,
            'drv_cancel_reject_reason' => $data['reject_reason'],
            'drv_cancel_actioned_at'   => now(),
            'rec_userupdated'          => $actor,
        ]);

        AuditLog::log('cancel_reject_spk', $row, null, [
            'cancel_by'     => $row->drv_cancel_by,
            'reject_reason' => $data['reject_reason'],
        ]);

        return back()->with('success', 'Permohonan pembatalan SPK ' . $row->drv_spk_code . ' telah ditolak. SPK tetap aktif.');
    }

    /**
     * POST /trips/{spk}/reassign
     * Intervensi Darurat: Dispatcher mengoper SPK yang sedang berjalan ke Supir lain.
     */
    public function reassign(Request $request, int $spk): RedirectResponse
    {
        $data = $request->validate([
            'new_driver_id'  => ['required', 'integer', 'exists:drv_users,id'],
            'reason'         => ['required', 'string', 'max:500'],
            'spk_snapshot_at'=> ['nullable', 'string'],
        ]);

        $row = Spk::query()->findOrFail($spk);

        if (in_array($row->drv_status, [Spk::STATUS_CLOSED, Spk::STATUS_CANCELLED, Spk::STATUS_EXPIRED])) {
            return back()->with('error', 'Tidak bisa mengoper SPK yang sudah ' . $row->drv_status . '.');
        }

        // HE20: optimistic concurrency — cegah dua dispatcher beraksi bersamaan.
        if (! empty($data['spk_snapshot_at'])) {
            try {
                $snapshot = \Illuminate\Support\Carbon::parse($data['spk_snapshot_at']);
                if ($row->updated_at && $row->updated_at->gt($snapshot->addSecond())) {
                    return back()->with('error',
                        'Data SPK berubah sejak halaman ini dibuka (kemungkinan dispatcher lain baru saja melakukan aksi). ' .
                        'Refresh halaman dan coba lagi.'
                    );
                }
            } catch (\Throwable) { /* parse error → lewati saja */ }
        }

        if ((int) $row->drv_driver_id === (int) $data['new_driver_id']) {
            return back()->with('error', 'Supir pengganti tidak boleh sama dengan supir saat ini.');
        }

        // HE9: blokir reassign saat driver sedang aktif di lapangan.
        // SPK in_progress artinya driver sudah scan-open dan sedang berjalan.
        // Dispatcher harus hubungi driver atau gunakan Force Close terlebih dahulu.
        if ($row->drv_status === Spk::STATUS_IN_PROGRESS) {
            return back()->with('error',
                'Tidak dapat mengoper SPK yang sedang in_progress — driver aktif di lapangan. ' .
                'Hubungi driver terlebih dahulu. Jika darurat, gunakan Batalkan Paksa SPK, lalu buat SPK baru untuk supir pengganti.'
            );
        }

        $oldDriverId = $row->drv_driver_id;
        $actor = (string) (Auth::guard('drvhub_web')->user()?->usr_loginname ?? 'system');

        $row->update([
            'drv_driver_id'   => $data['new_driver_id'],
            'drv_note'        => 'Dioper ke supir ID ' . $data['new_driver_id'] . ' oleh Dispatcher. Alasan: ' . $data['reason'],
            'rec_userupdated' => $actor,
        ]);

        AuditLog::log('reassign_spk', $row, null, [
            'old_driver_id' => $oldDriverId,
            'new_driver_id' => $data['new_driver_id'],
            'reason'        => $data['reason'],
        ]);

        return redirect()
            ->route('driver-hub.web.trips.show', $spk)
            ->with('success', 'SPK ' . $row->drv_spk_code . ' berhasil dioper ke supir baru.');
    }

    /**
     * API untuk mencari kendaraan di ms_vehicle (RCM).
     */
    public function searchVehicles(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $query = DB::connection('rcm')->table('ms_vehicle')
            ->where('rec_status', 1);

        if ($q !== '') {
            $query->where('Vh_Code', 'like', "%{$q}%");
        }

        $vehicles = $query->limit(20)->get(['Vh_Code', 'Vh_typechasiss', 'Vh_Brand']);

        return response()->json([
            'data' => $vehicles
        ]);
    }

    /**
     * POST /trips/{spk}/oper-supir
     * Intervensi Darurat: Dispatcher mengoper SPK dalam kondisi APAPUN (misal: kecelakaan).
     */
    public function operSupir(Request $request, int $spk): RedirectResponse
    {
        $data = $request->validate([
            'new_driver_id' => ['required', 'integer', 'exists:drv_users,id'],
            'reason'        => ['required', 'string', 'max:500'],
        ]);

        $row = Spk::query()->findOrFail($spk);

        if ((int) $row->drv_driver_id === (int) $data['new_driver_id']) {
            return back()->with('error', 'Supir pengganti tidak boleh sama dengan supir saat ini.');
        }

        $oldDriverId = $row->drv_driver_id;
        $actor = (string) (Auth::guard('drvhub_web')->user()?->usr_loginname ?? 'system');

        $newDriver = User::query()->find($data['new_driver_id']);

        $row->update([
            'drv_driver_id'   => $newDriver->id,
            'drv_rcm_drv_id'  => $newDriver->rcm_drv_id,
            'drv_note'        => trim($row->drv_note . "\n[Emergency Override: Dioper ke supir ID " . $newDriver->id . " oleh Dispatcher. Alasan: " . $data['reason'] . "]"),
            'rec_userupdated' => $actor,
        ]);

        AuditLog::log('emergency_reassign_spk', $row, null, [
            'old_driver_id' => $oldDriverId,
            'new_driver_id' => $newDriver->id,
            'reason'        => $data['reason'],
        ]);

        return redirect()
            ->route('driver-hub.web.trips.show', $spk)
            ->with('success', 'Darurat: SPK ' . $row->drv_spk_code . ' berhasil dioper ke supir ' . $newDriver->usr_fullname . '.');
    }

    /**
     * POST /trips/{spk}/oper-armada
     * Intervensi Darurat: Dispatcher mengoper armada dalam kondisi APAPUN.
     */
    public function operArmada(Request $request, int $spk): RedirectResponse
    {
        $data = $request->validate([
            'new_vehicle_code' => ['required', 'string'],
            'reason'           => ['required', 'string', 'max:500'],
        ]);

        $row = Spk::query()->findOrFail($spk);

        $oldVehicle = $row->drv_vehicle_code;
        $newVehicle = $data['new_vehicle_code'];
        
        if ($oldVehicle === $newVehicle) {
            return back()->with('error', 'Kendaraan pengganti tidak boleh sama dengan kendaraan saat ini.');
        }

        $actor = (string) (Auth::guard('drvhub_web')->user()?->usr_loginname ?? 'system');

        $row->update([
            'drv_vehicle_code' => $newVehicle,
            'drv_note'         => trim($row->drv_note . "\n[Emergency Override: Armada dioper dari " . $oldVehicle . " ke " . $newVehicle . " oleh Dispatcher. Alasan: " . $data['reason'] . "]"),
            'rec_userupdated'  => $actor,
        ]);

        AuditLog::log('emergency_reassign_vehicle', $row, null, [
            'old_vehicle_code' => $oldVehicle,
            'new_vehicle_code' => $newVehicle,
            'reason'           => $data['reason'],
        ]);

        return redirect()
            ->route('driver-hub.web.trips.show', $spk)
            ->with('success', 'Darurat: Armada untuk SPK ' . $row->drv_spk_code . ' berhasil diubah ke ' . $newVehicle . '.');
    }
    /**
     * POST /trips/{spk}/toggle-bbm
     * Toggle status Wajib BBM untuk SPK
     */
    public function toggleWajibBbm(Request $request, int $spk)
    {
        $row = Spk::query()->findOrFail($spk);

        $wajibBbm = $request->input('drv_wajib_bbm') ? 1 : 0;
        $actor = (string) (Auth::guard('drvhub_web')->user()?->usr_loginname ?? 'system');

        $row->update([
            'drv_wajib_bbm' => $wajibBbm,
            'rec_userupdated' => $actor,
        ]);

        AuditLog::log('toggle_wajib_bbm', $row, null, [
            'drv_wajib_bbm' => $wajibBbm,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Status Wajib BBM berhasil diperbarui.',
                'drv_wajib_bbm' => $wajibBbm,
            ]);
        }

        return redirect()
            ->route('driver-hub.web.trips.show', $spk)
            ->with('success', 'Status Wajib BBM berhasil diperbarui.');
    }
}
