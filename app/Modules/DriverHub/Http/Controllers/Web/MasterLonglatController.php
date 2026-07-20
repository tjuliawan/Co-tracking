<?php

namespace App\Modules\DriverHub\Http\Controllers\Web;

use App\Modules\DriverHub\Models\Longlat;
use App\Modules\DriverHub\Services\MasterImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * CRUD master titik (drv_tr_longlat) untuk dispatcher.
 * POOL / PABRIK / DEPO — dipakai SPK & rute.
 */
class MasterLonglatController extends Controller
{
    private const CODEDESC_OPTIONS = ['POOL', 'PABRIK', 'DEPO', 'SPBU'];

    public function index(Request $request): View
    {
        $q        = trim((string) $request->query('q', ''));
        $codedesc = trim((string) $request->query('codedesc', ''));

        $rows = Longlat::query()
            ->when($q !== '', function ($w) use ($q) {
                $w->where(function ($qq) use ($q) {
                    $qq->where('drv_code_longlat', 'like', "%{$q}%")
                       ->orWhere('drv_name', 'like', "%{$q}%")
                       ->orWhere('drv_address', 'like', "%{$q}%");
                });
            })
            ->when($codedesc !== '', fn ($w) => $w->where('drv_codedesc', $codedesc))
            ->orderBy('drv_codedesc')
            ->orderBy('drv_code_longlat')
            ->paginate(10)
            ->withQueryString();

        return view('driver_hub::dispatcher.master.longlat.index', [
            'rows'             => $rows,
            'q'                => $q,
            'codedesc'         => $codedesc,
            'codedescOptions'  => self::CODEDESC_OPTIONS,
        ]);
    }

    public function create(): View
    {
        return view('driver_hub::dispatcher.master.longlat.form', [
            'row'             => new Longlat(['rec_status' => 1]),
            'codedescOptions' => self::CODEDESC_OPTIONS,
            'isEdit'          => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePayload($request);
        // Auto-generate kode bila kosong (POOL001 / PABRIK001 / dst).
        if (empty($data['drv_code_longlat'])) {
            $data['drv_code_longlat'] = Longlat::generateNextCode($data['drv_codedesc']);
        }
        $data['rec_usercreated'] = $this->me();
        $data['rec_userupdated'] = $this->me();

        $row = Longlat::create($data);

        return redirect()
            ->route('driver-hub.web.master.longlat.index')
            ->with('success', 'Titik ' . $row->drv_code_longlat . ' (' . $row->drv_name . ') berhasil dibuat.');
    }

    public function edit(int $id): View
    {
        $row = Longlat::findOrFail($id);

        return view('driver_hub::dispatcher.master.longlat.form', [
            'row'             => $row,
            'codedescOptions' => self::CODEDESC_OPTIONS,
            'isEdit'          => true,
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $row  = Longlat::findOrFail($id);
        $data = $this->validatePayload($request, $id);
        $data['rec_userupdated'] = $this->me();

        $row->update($data);

        return redirect()
            ->route('driver-hub.web.master.longlat.index')
            ->with('success', 'Titik ' . $row->drv_code_longlat . ' berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $row = Longlat::findOrFail($id);
        $code = $row->drv_code_longlat;
        $row->delete();

        return redirect()
            ->route('driver-hub.web.master.longlat.index')
            ->with('success', 'Titik ' . $code . ' dihapus.');
    }

    /**
     * Download template CSV (UTF-8 BOM) untuk import master titik.
     * Buka di Excel → edit → Save As CSV → upload via importForm.
     */
    public function template(MasterImportService $service): Response
    {
        $csv = $service->longlatTemplateCsv();
        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-master-titik.csv"',
        ]);
    }

    /**
     * Export seluruh data master titik ke CSV (UTF-8 BOM). Dispatcher dapat
     * memakainya sebagai snapshot terbaru untuk men-sinkronkan file Excel
     * master internalnya — sehingga kolom kode hasil auto-generate ikut
     * tersimpan dan re-import berikutnya tidak menghasilkan duplikat.
     */
    public function export(MasterImportService $service): Response
    {
        $csv = $service->exportLonglatCsv();
        $stamp = date('Ymd-His');
        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="master-titik-' . $stamp . '.csv"',
        ]);
    }

    public function importForm(): View
    {
        return view('driver_hub::dispatcher.master.longlat.import');
    }

    public function import(Request $request, MasterImportService $service): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ], [], ['file' => 'File CSV']);

        $result = $service->importLonglat($request->file('file'), $this->me());

        $msg = sprintf(
            'Import selesai: %d ditambahkan, %d diperbarui, %d baris bermasalah.',
            $result['created'], $result['updated'], count($result['errors'])
        );

        return redirect()
            ->route('driver-hub.web.master.longlat.index')
            ->with('success', $msg)
            ->with('import_errors', $result['errors']);
    }

    private function validatePayload(Request $request, ?int $ignoreId = null): array
    {
        $isCreate = $ignoreId === null;
        // Saat create kode boleh kosong (auto-generate). Saat edit wajib.
        $codeRule = $isCreate
            ? ['nullable', 'string', 'max:20', 'regex:/^(POOL|PABRIK|DEPO|SPBU)\d+$/i']
            : ['required', 'string', 'max:20', 'regex:/^(POOL|PABRIK|DEPO|SPBU)\d+$/i'];
        $codeRule[] = 'unique:drv_tr_longlat,drv_code_longlat'
            . ($ignoreId ? ',' . $ignoreId : '');

        $validator = Validator::make($request->all(), [
            'drv_code_longlat' => $codeRule,
            'drv_codedesc'     => ['required', 'in:' . implode(',', self::CODEDESC_OPTIONS)],
            'drv_name'         => ['required', 'string', 'max:100'],
            'drv_latitude'     => ['required', 'numeric', 'between:-90,90'],
            'drv_longitude'    => ['required', 'numeric', 'between:-180,180'],
            'drv_address'      => ['nullable', 'string', 'max:255'],
            'rec_status'       => ['nullable', 'boolean'],
        ], [
            'drv_code_longlat.regex' => 'Kode harus diawali tipe (POOL/PABRIK/DEPO/SPBU) lalu angka, mis. POOL001.',
        ], [
            'drv_code_longlat' => 'Kode titik',
            'drv_codedesc'     => 'Tipe',
            'drv_name'         => 'Nama',
            'drv_latitude'     => 'Latitude',
            'drv_longitude'    => 'Longitude',
            'drv_address'      => 'Alamat',
            'rec_status'       => 'Status',
        ]);

        // Prefix kode harus cocok dengan tipe yang dipilih.
        $validator->after(function ($v) use ($request) {
            $code = strtoupper(trim((string) $request->input('drv_code_longlat', '')));
            $type = strtoupper(trim((string) $request->input('drv_codedesc', '')));
            if ($code !== '' && $type !== '' && !str_starts_with($code, $type)) {
                $v->errors()->add('drv_code_longlat', "Prefix kode harus sesuai dengan tipe ({$type}).");
            }
        });

        $validated = $validator->validate();

        // Normalisasi kode ke uppercase.
        if (!empty($validated['drv_code_longlat'])) {
            $validated['drv_code_longlat'] = strtoupper($validated['drv_code_longlat']);
        }

        $validated['rec_status'] = $request->boolean('rec_status');

        return $validated;
    }

    private function me(): string
    {
        return (string) (Auth::guard('drvhub_web')->user()?->usr_loginname ?? 'system');
    }
}
