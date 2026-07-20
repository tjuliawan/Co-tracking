<?php

namespace App\Modules\DriverHub\Http\Controllers\Web;

use App\Modules\DriverHub\Models\Longlat;
use App\Modules\DriverHub\Models\Route as DrvRoute;
use App\Modules\DriverHub\Services\MasterImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * CRUD master rute (drv_ms_route) untuk dispatcher.
 * Setiap rute = sequence titik (ms_point_1..6) yang merefer drv_tr_longlat.
 */
class MasterRouteController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $rows = DrvRoute::query()
            ->with(['point1', 'point2', 'point3', 'point4', 'point5', 'point6'])
            ->when($q !== '', function ($w) use ($q) {
                $w->where(function ($qq) use ($q) {
                    $qq->where('route_vhcl_code', 'like', "%{$q}%")
                       ->orWhere('drv_route_desc', 'like', "%{$q}%");
                });
            })
            ->orderBy('route_vhcl_code')
            ->paginate(10)
            ->withQueryString();

        return view('driver_hub::dispatcher.master.route.index', [
            'rows' => $rows,
            'q'    => $q,
        ]);
    }

    public function create(): View
    {
        return view('driver_hub::dispatcher.master.route.form', [
            'row'      => new DrvRoute(['rec_status' => 1]),
            'longlats' => $this->longlatOptions(),
            'isEdit'   => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePayload($request);
        $data['rec_usercreated'] = $this->me();
        $data['rec_userupdated'] = $this->me();

        $row = DrvRoute::create($data);

        return redirect()
            ->route('driver-hub.web.master.route.index')
            ->with('success', 'Rute ' . $row->route_vhcl_code . ' berhasil dibuat.');
    }

    public function edit(int $id): View
    {
        $row = DrvRoute::findOrFail($id);

        return view('driver_hub::dispatcher.master.route.form', [
            'row'      => $row,
            'longlats' => $this->longlatOptions(),
            'isEdit'   => true,
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $row  = DrvRoute::findOrFail($id);
        $data = $this->validatePayload($request, $id);
        $data['rec_userupdated'] = $this->me();

        $row->update($data);

        return redirect()
            ->route('driver-hub.web.master.route.index')
            ->with('success', 'Rute ' . $row->route_vhcl_code . ' berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $row = DrvRoute::findOrFail($id);
        $code = $row->route_vhcl_code;
        $row->delete();

        return redirect()
            ->route('driver-hub.web.master.route.index')
            ->with('success', 'Rute ' . $code . ' dihapus.');
    }

    public function template(MasterImportService $service): Response
    {
        $csv = $service->routeTemplateCsv();
        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-master-rute.csv"',
        ]);
    }

    /**
     * Export semua master rute ke CSV (UTF-8 BOM) sebagai snapshot terbaru.
     */
    public function export(MasterImportService $service): Response
    {
        $csv = $service->exportRouteCsv();
        $stamp = date('Ymd-His');
        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="master-rute-' . $stamp . '.csv"',
        ]);
    }

    public function importForm(): View
    {
        return view('driver_hub::dispatcher.master.route.import', [
            'longlats' => $this->longlatOptions(),
        ]);
    }

    public function import(Request $request, MasterImportService $service): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ], [], ['file' => 'File CSV']);

        $result = $service->importRoute($request->file('file'), $this->me());

        $msg = sprintf(
            'Import selesai: %d ditambahkan, %d diperbarui, %d baris bermasalah.',
            $result['created'], $result['updated'], count($result['errors'])
        );

        return redirect()
            ->route('driver-hub.web.master.route.index')
            ->with('success', $msg)
            ->with('import_errors', $result['errors']);
    }

    private function validatePayload(Request $request, ?int $ignoreId = null): array
    {
        $codeRule = ['required', 'string', 'max:200'];
        $codeRule[] = 'unique:drv_ms_route,route_vhcl_code'
            . ($ignoreId ? ',' . $ignoreId : '');

        $pointRule = ['nullable', 'string', 'exists:drv_tr_longlat,drv_code_longlat'];

        $validated = $request->validate([
            'route_vhcl_code' => $codeRule,
            'drv_route_desc'  => ['nullable', 'string', 'max:200'],
            'ms_point_1'      => $pointRule,
            'ms_point_2'      => $pointRule,
            'ms_point_3'      => $pointRule,
            'ms_point_4'      => $pointRule,
            'ms_point_5'      => $pointRule,
            'ms_point_6'      => $pointRule,
            'rec_status'      => ['nullable', 'boolean'],
        ], [], [
            'route_vhcl_code' => 'Kode rute',
            'drv_route_desc'  => 'Deskripsi',
        ]);

        $validated['rec_status'] = $request->boolean('rec_status');

        // normalize empty string to null for points
        foreach (['ms_point_1','ms_point_2','ms_point_3','ms_point_4','ms_point_5','ms_point_6'] as $f) {
            if (($validated[$f] ?? '') === '') {
                $validated[$f] = null;
            }
        }

        return $validated;
    }

    private function longlatOptions()
    {
        return Longlat::query()
            ->where('rec_status', 1)
            ->orderBy('drv_codedesc')
            ->orderBy('drv_name')
            ->get(['drv_code_longlat', 'drv_codedesc', 'drv_name']);
    }

    private function me(): string
    {
        return (string) (Auth::guard('drvhub_web')->user()?->usr_loginname ?? 'system');
    }
}
