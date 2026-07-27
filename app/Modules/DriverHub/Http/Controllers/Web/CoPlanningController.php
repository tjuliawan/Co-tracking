<?php

namespace App\Modules\DriverHub\Http\Controllers\Web;

use App\Modules\DriverHub\Models\CoplanAssignment;
use App\Modules\DriverHub\Models\CoplanImportDetail;
use App\Modules\DriverHub\Models\CoplanImportHeader;
use App\Modules\DriverHub\Services\CoPlanningImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CO Planning — olah data mentah client (import Excel) untuk bantu
 * dispatcher menyusun perencanaan. Alat berdiri sendiri, TIDAK terhubung ke
 * SPK/CO Tracking yang berjalan sama sekali.
 */
class CoPlanningController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $batches = CoplanImportHeader::query()
            ->when($q !== '', fn ($w) => $w->where('drv_batch_code', 'like', "%{$q}%")
                ->orWhere('drv_file_name', 'like', "%{$q}%"))
            ->orderByDesc('rec_datecreated')
            ->paginate(10)
            ->withQueryString();

        return view('driver_hub::dispatcher.coplanning.index', [
            'batches' => $batches,
            'q'       => $q,
        ]);
    }

    public function importForm(): View
    {
        return view('driver_hub::dispatcher.coplanning.import');
    }

    public function import(Request $request, CoPlanningImportService $service): RedirectResponse
    {
        $data = $request->validate([
            'file'         => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
            'period_start' => ['required', 'date'],
            'period_end'   => ['required', 'date', 'after_or_equal:period_start'],
        ], [], [
            'file'         => 'File Excel',
            'period_start' => 'Periode dari tanggal',
            'period_end'   => 'Periode sampai tanggal',
        ]);

        $me = Auth::guard('drvhub_web')->user();

        try {
            $result = $service->import(
                $request->file('file'),
                (string) ($me?->usr_loginname ?? 'system'),
                (string) ($me?->rec_areacode ?? ''),
                (string) ($me?->rec_comcode ?? ''),
                $data['period_start'],
                $data['period_end'],
            );
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file Excel: ' . $e->getMessage());
        }

        $msg = sprintf(
            'Import selesai: %d baris masuk ke batch %s (%d baris kosong dilewati).',
            $result['total_rows'], $result['header']->drv_batch_code, $result['skipped_blank']
        );

        return redirect()
            ->route('driver-hub.web.coplanning.show', $result['header']->id)
            ->with('success', $msg);
    }

    /**
     * Whitelist kolom yang boleh dipakai sort_by — jangan pernah teruskan
     * input request mentah ke orderBy() (kolom nonexistent bikin 500 dari
     * DB, bukan celah injeksi karena Laravel escape identifier, tapi tetap
     * bisa crash-kan halaman dari URL yang diutak-atik).
     */
    private const SORTABLE_COLUMNS = [
        'id', 'drv_pk', 'drv_order_id', 'drv_shipment_id', 'drv_so_sto_no',
        'drv_dispatch_no', 'drv_indicator', 'drv_planned_pickup', 'drv_late_pickup',
        'drv_planned_window', 'drv_movement_type', 'drv_source_location_id',
        'drv_source_name', 'drv_dest_location_id', 'drv_dest_name', 'drv_order_type',
        'drv_cancellation_reason', 'drv_service_provider_id', 'drv_transporter_name',
        'drv_equipment_group_id', 'drv_delivery_type', 'drv_total_item_package_count',
        'drv_insert_user', 'drv_domain_name', 'drv_material_desc', 'drv_truck_type',
        'drv_planned_qty', 'drv_no_pol', 'drv_lokasi', 'drv_keterangan',
    ];

    public function show(Request $request, int $id): View
    {
        $batch = CoplanImportHeader::findOrFail($id);

        $fFormat = $request->query('f_format');
        $fWindow = $request->query('f_window');
        $fLokasi = $request->query('f_lokasi');
        $fNama = $request->query('f_nama');
        $fShipment = $request->query('f_shipment');

        $sortBy = $request->query('sort_by', 'id');
        if (! in_array($sortBy, self::SORTABLE_COLUMNS, true)) {
            $sortBy = 'id';
        }
        $sortDir = strtolower((string) $request->query('sort_dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        $rows = $batch->details()
            ->when($fFormat, function ($q) use ($fFormat) {
                if ($fFormat === 'unpulled') {
                    // "Belum ditempatkan" = belum masuk format MANAPUN — baris
                    // yang sudah "Direncanakan" (assignment ada, format_code
                    // masih null) tetap ikut di sini, bukan dianggap selesai.
                    $q->whereDoesntHave('assignment', fn ($sq) => $sq->whereNotNull('drv_format_code'));
                } else {
                    $q->whereHas('assignment', fn ($sq) => $sq->where('drv_format_code', $fFormat));
                }
            })
            ->when($fWindow, fn ($q) => $q->where('drv_planned_window', $fWindow))
            ->when($fLokasi, fn ($q) => $q->where('drv_lokasi', 'like', "%{$fLokasi}%"))
            ->when($fNama, function ($q) use ($fNama) {
                $q->where(function ($q2) use ($fNama) {
                    $q2->where('drv_source_name', 'like', "%{$fNama}%")
                       ->orWhere('drv_dest_name', 'like', "%{$fNama}%");
                });
            })
            ->when($fShipment, fn ($q) => $q->where('drv_shipment_id', 'like', "%{$fShipment}%"))
            ->orderBy($sortBy, $sortDir)
            ->paginate(10)
            ->withQueryString();

        // Diambil TERLEPAS dari drv_format_code (bisa null = "Direncanakan")
        // supaya blade bisa bedakan 3 keadaan: belum direncanakan sama
        // sekali (tidak ada di map), direncanakan tapi belum ditempatkan
        // (ada di map, drv_format_code null), sudah ditempatkan (ada di
        // map, drv_format_code terisi).
        $pulledMap = CoplanAssignment::whereIn('drv_coplan_d_id', $rows->pluck('id'))
            ->get([
                'id', 'drv_coplan_d_id', 'drv_format_code',
                'drv_client_code', 'drv_client_name',
                'drv_route_vehicle_code', 'drv_route_vehicle_name',
                'drv_vehicle_code', 'drv_vehicle_name',
                'drv_driver_code', 'drv_driver_name',
                'drv_helper_code', 'drv_helper_name',
                'drv_date', 'drv_product', 'drv_from', 'drv_to', 'drv_qty',
                'drv_window', 'drv_week',
            ])
            ->keyBy('drv_coplan_d_id');

        $formatCounts = CoplanAssignment::whereHas('source', fn ($q) => $q->where('drv_coplan_h_id', $batch->drv_batch_code))
            ->selectRaw('drv_format_code, count(*) as cnt')
            ->groupBy('drv_format_code')
            ->pluck('cnt', 'drv_format_code');

        return view('driver_hub::dispatcher.coplanning.show', array_merge([
            'batch'        => $batch,
            'rows'         => $rows,
            'pulledMap'    => $pulledMap,
            'formats'      => CoplanAssignment::FORMATS,
            'formatCounts' => $formatCounts,
        ], $this->masterDataOptions()));
    }

    public function destroy(int $id): RedirectResponse
    {
        $batch = CoplanImportHeader::findOrFail($id);
        $batch->rec_status = 0;
        $batch->save();

        return redirect()
            ->route('driver-hub.web.coplanning.index')
            ->with('success', 'Batch import ' . $batch->drv_batch_code . ' dihapus.');
    }

    /**
     * AJAX: dispatcher drag-drop baris terpilih (dari show.blade.php) ke
     * kotak format tujuan. Kalau baris itu sudah "Direncanakan" lewat
     * bulkPlan() (assignment ada, drv_format_code masih null), tinggal
     * di-UPDATE drv_format_code-nya — semua Client/Vehicle/Driver/Helper/dll
     * yang sudah diisi ikut terbawa. Baris yang belum pernah direncanakan
     * tetap bisa langsung di-drag (fallback: bikin stub kosong, Co auto dari
     * shipment_id, sisanya dilengkapi belakangan). Baris yang SUDAH
     * ditempatkan di format manapun dilewati (tidak dobel).
     */
    public function pullToFormat(Request $request): JsonResponse
    {
        $data = $request->validate([
            'detail_ids'   => ['required', 'array', 'min:1'],
            'detail_ids.*' => ['integer', 'exists:drv_tr_coplan_import_d,id'],
            'format_code'  => ['required', 'string', Rule::in(array_keys(CoplanAssignment::FORMATS))],
        ]);

        $alreadyPlaced = CoplanAssignment::whereIn('drv_coplan_d_id', $data['detail_ids'])
            ->whereNotNull('drv_format_code')
            ->pluck('drv_coplan_d_id')
            ->all();
        $toPull = array_values(array_diff($data['detail_ids'], $alreadyPlaced));

        $me = Auth::guard('drvhub_web')->user();
        $actor = (string) ($me?->usr_loginname ?? 'system');
        $areaCode = (string) ($me?->rec_areacode ?? '');
        $comCode = (string) ($me?->rec_comcode ?? '');
        $formatCode = $data['format_code'];

        $planned = CoplanAssignment::whereIn('drv_coplan_d_id', $toPull)
            ->whereNull('drv_format_code')
            ->get()
            ->keyBy('drv_coplan_d_id');

        $details = CoplanImportDetail::whereIn('id', $toPull)->get();
        $pulledIds = [];

        DB::transaction(function () use ($details, $planned, $formatCode, $actor, $areaCode, $comCode, &$pulledIds) {
            foreach ($details as $d) {
                $existing = $planned->get($d->id);
                if ($existing) {
                    $existing->update([
                        'drv_format_code' => $formatCode,
                        'rec_userupdated' => $actor,
                    ]);
                } else {
                    CoplanAssignment::create([
                        'drv_coplan_d_id' => $d->id,
                        'drv_format_code' => $formatCode,
                        'drv_co'          => $d->drv_shipment_id,
                        'rec_status'      => 1,
                        'rec_areacode'    => $areaCode,
                        'rec_comcode'     => $comCode,
                        'rec_usercreated' => $actor,
                        'rec_userupdated' => $actor,
                    ]);
                }
                $pulledIds[] = $d->id;
            }
        });

        return response()->json([
            'pulled'       => $pulledIds,
            'skipped'      => $alreadyPlaced,
            'format_code'  => $formatCode,
            'format_label' => CoplanAssignment::FORMATS[$formatCode],
        ]);
    }

    /**
     * AJAX: dispatcher pilih banyak baris mentah di halaman Data Baris lalu
     * isi 1 set nilai (Driver/Vehicle/Helper/dll) buat SEMUA baris terpilih
     * sekaligus — dipanggil SEBELUM baris ditempatkan ke format manapun.
     * Field yang dikosongkan di form TIDAK menimpa nilai yang mungkin sudah
     * ada (merge, bukan overwrite total) — supaya bisa bulk-isi Driver dulu,
     * lalu nyusul bulk-isi Vehicle terpisah, tanpa saling menghapus.
     * drv_format_code TIDAK disentuh di sini — tetap null kalau baris ini
     * baru pertama kali "direncanakan" (lihat pullToFormat() utk penempatan).
     */
    public function bulkPlan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'detail_ids'             => ['required', 'array', 'min:1'],
            'detail_ids.*'           => ['integer', 'exists:drv_tr_coplan_import_d,id'],
            'drv_co'                 => ['nullable', 'string', 'max:50'],
            'drv_date'               => ['nullable', 'string', 'max:50'],
            'drv_product'            => ['nullable', 'string', 'max:255'],
            'drv_from'               => ['nullable', 'string', 'max:255'],
            'drv_to'                 => ['nullable', 'string', 'max:255'],
            'drv_qty'                => ['nullable', 'numeric'],
            'drv_client_code'        => ['nullable', 'string', 'max:30'],
            'drv_client_name'        => ['nullable', 'string', 'max:150'],
            'drv_route_vehicle_code' => ['nullable', 'string', 'max:500'],
            'drv_route_vehicle_name' => ['nullable', 'string', 'max:500'],
            'drv_vehicle_code'       => ['nullable', 'string', 'max:30'],
            'drv_vehicle_name'       => ['nullable', 'string', 'max:150'],
            'drv_driver_code'        => ['nullable', 'string', 'max:30'],
            'drv_driver_name'        => ['nullable', 'string', 'max:150'],
            'drv_helper_code'        => ['nullable', 'string', 'max:30'],
            'drv_helper_name'        => ['nullable', 'string', 'max:150'],
            'drv_window'             => ['nullable', 'string', 'max:50'],
            'drv_week'               => ['nullable', 'string', 'max:20'],
        ]);

        $detailIds = $data['detail_ids'];
        unset($data['detail_ids']);

        // Cuma field yang benar-benar diisi di modal yang dipakai buat
        // menimpa — field kosong dilewati sama sekali (tidak ikut di-update
        // query), jadi nilai lama (kalau ada) tetap utuh.
        $fillable = array_filter($data, fn ($v) => $v !== null && $v !== '');

        // Modal kirim <input type="date"> (Y-m-d) — konversi ke d/m/Y biar
        // konsisten dengan format yang dipakai grid Format Olahan
        // (formatBulkUpdate()) dan seluruh CO Planning.
        if (! empty($fillable['drv_date'])) {
            try {
                $fillable['drv_date'] = \Carbon\Carbon::createFromFormat('Y-m-d', $fillable['drv_date'])->format('d/m/Y');
            } catch (\Throwable $e) {
                // biarkan apa adanya kalau formatnya tak terduga
            }
        }

        $me = Auth::guard('drvhub_web')->user();
        $actor = (string) ($me?->usr_loginname ?? 'system');
        $areaCode = (string) ($me?->rec_areacode ?? '');
        $comCode = (string) ($me?->rec_comcode ?? '');

        // Baris yang SUDAH ditempatkan di format manapun tidak boleh
        // "direncanakan ulang" lewat jalur ini (itu tugas grid Format Olahan).
        $placedIds = CoplanAssignment::whereIn('drv_coplan_d_id', $detailIds)
            ->whereNotNull('drv_format_code')
            ->pluck('drv_coplan_d_id')
            ->all();
        $targetIds = array_values(array_diff($detailIds, $placedIds));

        $details = CoplanImportDetail::whereIn('id', $targetIds)->get()->keyBy('id');
        $existing = CoplanAssignment::whereIn('drv_coplan_d_id', $targetIds)->get()->keyBy('drv_coplan_d_id');

        $plannedIds = [];

        DB::transaction(function () use ($targetIds, $details, $existing, $fillable, $actor, $areaCode, $comCode, &$plannedIds) {
            foreach ($targetIds as $id) {
                $d = $details->get($id);
                if (! $d) {
                    continue;
                }

                $row = $existing->get($id);
                if ($row) {
                    $row->fill(array_merge($fillable, ['rec_userupdated' => $actor]))->save();
                } else {
                    CoplanAssignment::create(array_merge([
                        'drv_coplan_d_id' => $d->id,
                        'drv_format_code' => null,
                        'drv_co'          => $d->drv_shipment_id,
                        'drv_from'        => $d->drv_source_name,
                        'drv_to'          => $d->drv_dest_name,
                        'drv_product'     => $d->drv_material_desc,
                        'rec_status'      => 1,
                        'rec_areacode'    => $areaCode,
                        'rec_comcode'     => $comCode,
                        'rec_usercreated' => $actor,
                        'rec_userupdated' => $actor,
                    ], $fillable));
                }
                $plannedIds[] = $id;
            }
        });

        return response()->json([
            'planned' => $plannedIds,
            'skipped' => $placedIds,
        ]);
    }

    /**
     * Batalkan penempatan 1 baris ke format (kebalikan dari pullToFormat) —
     * cuma nge-null-kan drv_format_code, SEMUA data yang sudah diisi
     * (Client/Vehicle/Driver/Helper/dll) tetap utuh, baris balik jadi
     * "Direncanakan". Beda dengan formatDestroy() yang hard-delete total
     * (dipakai tombol "Hapus" di grid Format Olahan — itu memang aksi buang).
     */
    public function unplace(int $id): RedirectResponse
    {
        $assignment = CoplanAssignment::findOrFail($id);
        $assignment->update(['drv_format_code' => null]);

        return redirect(url()->previous())
            ->with('success', 'Baris dikembalikan ke status Direncanakan.');
    }

    /** Pseudo-format_code khusus: baris "Direncanakan" tapi belum ditempatkan (drv_format_code masih null). */
    public const UNASSIGNED_PSEUDO_FORMAT = '_unassigned';

    public function formatIndex(Request $request): View
    {
        $formatCode = (string) $request->query('format_code', (string) array_key_first(CoplanAssignment::FORMATS));
        if ($formatCode !== self::UNASSIGNED_PSEUDO_FORMAT && ! array_key_exists($formatCode, CoplanAssignment::FORMATS)) {
            $formatCode = (string) array_key_first(CoplanAssignment::FORMATS);
        }
        $isUnassigned = $formatCode === self::UNASSIGNED_PSEUDO_FORMAT;

        // Batch = 1 aktivitas import Excel (biasanya 1 hari kerja). Default
        // ke batch terbaru kalau belum pilih. Driver/Vehicle/Helper dalam 1
        // batch dipakai bareng LINTAS FORMAT (satu batch bisa dipecah ke
        // beberapa format) — makanya coverage-nya per batch, bukan per format.
        $batches = CoplanImportHeader::orderByDesc('rec_datecreated')->get(['id', 'drv_batch_code', 'drv_period_start', 'drv_period_end']);
        $batchId = (int) $request->query('batch', 0);
        $batch = $batches->firstWhere('id', $batchId) ?? $batches->first();

        $rows = CoplanAssignment::when($isUnassigned, fn ($q) => $q->whereNull('drv_format_code'), fn ($q) => $q->where('drv_format_code', $formatCode))
            ->when($batch, fn ($q) => $q->whereHas('source', fn ($sq) => $sq->where('drv_coplan_h_id', $batch->drv_batch_code)))
            ->orderByDesc('rec_datecreated')
            ->paginate(10)
            ->withQueryString();

        $formatTotals = CoplanAssignment::when($batch, fn ($q) => $q->whereHas('source', fn ($sq) => $sq->where('drv_coplan_h_id', $batch->drv_batch_code)))
            ->selectRaw('drv_format_code, count(*) as cnt')
            ->groupBy('drv_format_code')
            ->pluck('cnt', 'drv_format_code');
        // Hitungan "Direncanakan" (format_code null) dikelompokkan Eloquent
        // sebagai key kosong/null oleh groupBy — pindahkan ke key pseudo
        // yang eksplisit biar gampang dipakai di blade.
        $formatTotals[self::UNASSIGNED_PSEUDO_FORMAT] = (int) ($formatTotals[''] ?? $formatTotals[null] ?? 0);

        $excludeIds = $rows->pluck('id')->all();

        return view('driver_hub::dispatcher.coplanning.formats.index', array_merge([
            'rows'            => $rows,
            'formatCode'      => $formatCode,
            'isUnassigned'    => $isUnassigned,
            'formats'         => CoplanAssignment::FORMATS,
            'formatTotals'    => $formatTotals,
            'batches'         => $batches,
            'batch'           => $batch,
            // Baseline = jumlah rute driver/vehicle/helper di BATCH ini
            // (lintas format) TIDAK termasuk baris yang sedang tampil di
            // halaman ini — supaya saat dispatcher ganti pilihan di tabel
            // (belum disimpan), panel bisa hitung ulang live di client tanpa
            // dobel-hitung baris yang sama.
            'driverCoverage'  => $this->driverCoverage($batch, $excludeIds),
            'vehicleCoverage' => $this->vehicleCoverage($batch, $excludeIds),
            'helperCoverage'  => $this->helperCoverage($batch, $excludeIds),
        ], $this->masterDataOptions()));
    }

    /**
     * Export hasil olahan (batch + format yang sedang dibuka di Format
     * Olahan) ke file Excel asli (.xlsx, bukan CSV) — kolomnya persis sama
     * dengan grid di halaman: Co/Client/Date/Product/From/To/Route
     * Vehicle/Qty/Vehicle/Driver/Helper/Window/Week. Ambil SEMUA baris
     * (tidak dipaginate) untuk batch+format itu, bukan cuma 1 halaman.
     */
    public function formatExport(Request $request): StreamedResponse
    {
        $batches = CoplanImportHeader::orderByDesc('rec_datecreated')->get(['id', 'drv_batch_code', 'drv_period_start', 'drv_period_end']);
        $batchId = (int) $request->query('batch', 0);
        $batch = $batches->firstWhere('id', $batchId) ?? $batches->first();

        $spreadsheet = new Spreadsheet();
        $headers = ['Co', 'Client', 'Date', 'Product', 'From', 'To', 'Route Vehicle', 'Qty', 'Vehicle', 'Driver', 'Helper', 'Window', 'Week'];

        $sheetIndex = 0;
        foreach (CoplanAssignment::FORMATS as $fCode => $fLabel) {
            $rows = CoplanAssignment::where('drv_format_code', $fCode)
                ->when($batch, fn ($q) => $q->whereHas('source', fn ($sq) => $sq->where('drv_coplan_h_id', $batch->drv_batch_code)))
                ->orderBy('id')
                ->get();

            if ($sheetIndex === 0) {
                $sheet = $spreadsheet->getActiveSheet();
            } else {
                $sheet = $spreadsheet->createSheet();
            }
            
            $sheet->setTitle(substr(preg_replace('/[\[\]:*?\/\\\\]/', '', $fLabel), 0, 31));

            $sheet->fromArray($headers, null, 'A1');
            $sheet->getStyle('A1:M1')->getFont()->setBold(true);
            $sheet->getStyle('A1:M1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('F3F4F6');

            $r = 2;
            foreach ($rows as $row) {
                $sheet->fromArray([
                    $row->drv_co,
                    $row->drv_client_name,
                    $row->drv_date,
                    $row->drv_product,
                    $row->drv_from,
                    $row->drv_to,
                    $row->drv_route_vehicle_name,
                    $row->drv_qty !== null ? (float) $row->drv_qty : null,
                    $row->drv_vehicle_name,
                    $row->drv_driver_name,
                    $row->drv_helper_name,
                    $row->drv_window,
                    $row->drv_week,
                ], null, "A{$r}");
                $r++;
            }

            foreach (range('A', 'M') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
            $sheetIndex++;
        }

        $spreadsheet->setActiveSheetIndex(0);

        $batchLabel = $batch ? preg_replace('/[^A-Za-z0-9\-]/', '', $batch->drv_batch_code) : 'semua-batch';
        $filename = 'coplan-all-formats-' . $batchLabel . '-' . now()->format('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Simpan banyak baris sekaligus (1 form membungkus semua baris di
     * halaman Format Olahan — pola grid seperti Excel, bukan modal edit
     * satu-satu). Baris yang tidak berubah tetap ikut ter-update, tidak
     * masalah karena isinya sama.
     */
    public function formatBulkUpdate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'format_code'                   => ['required', 'string'],
            'batch'                         => ['nullable', 'integer'],
            'rows'                          => ['required', 'array', 'min:1'],
            'rows.*.id'                     => ['required', 'integer', 'exists:drv_tr_coplan_assignment,id'],
            'rows.*.drv_co'                 => ['nullable', 'string', 'max:50'],
            'rows.*.drv_date'               => ['nullable', 'string', 'max:50'],
            'rows.*.drv_product'            => ['nullable', 'string', 'max:255'],
            'rows.*.drv_from'               => ['nullable', 'string', 'max:255'],
            'rows.*.drv_to'                 => ['nullable', 'string', 'max:255'],
            'rows.*.drv_qty'                => ['nullable', 'numeric'],
            'rows.*.drv_client_code'        => ['nullable', 'string', 'max:30'],
            'rows.*.drv_client_name'        => ['nullable', 'string', 'max:150'],
            'rows.*.drv_route_vehicle_code' => ['nullable', 'string', 'max:500'],
            'rows.*.drv_route_vehicle_name' => ['nullable', 'string', 'max:500'],
            'rows.*.drv_vehicle_code'       => ['nullable', 'string', 'max:30'],
            'rows.*.drv_vehicle_name'       => ['nullable', 'string', 'max:150'],
            'rows.*.drv_driver_code'        => ['nullable', 'string', 'max:30'],
            'rows.*.drv_driver_name'        => ['nullable', 'string', 'max:150'],
            'rows.*.drv_helper_code'        => ['nullable', 'string', 'max:30'],
            'rows.*.drv_helper_name'        => ['nullable', 'string', 'max:150'],
            'rows.*.drv_window'             => ['nullable', 'string', 'max:50'],
            'rows.*.drv_week'               => ['nullable', 'string', 'max:20'],
        ]);

        $actor = (string) (Auth::guard('drvhub_web')->user()?->usr_loginname ?? 'system');

        DB::transaction(function () use ($data, $actor) {
            foreach ($data['rows'] as $row) {
                $id = $row['id'];
                unset($row['id']);
                $row['rec_userupdated'] = $actor;

                // Kolom Date sekarang diisi via <input type="date"> (kirim
                // Y-m-d) — konversi balik ke d/m/Y biar konsisten dengan
                // format tanggal yang dipakai di seluruh CO Planning
                // (drv_planned_pickup dst).
                if (! empty($row['drv_date'])) {
                    try {
                        $row['drv_date'] = \Carbon\Carbon::createFromFormat('Y-m-d', $row['drv_date'])->format('d/m/Y');
                    } catch (\Throwable $e) {
                        // biarkan apa adanya kalau formatnya tak terduga
                    }
                }

                CoplanAssignment::whereKey($id)->update($row);
            }
        });

        return redirect()
            ->route('driver-hub.web.coplanning.formats.index', array_filter([
                'format_code' => $data['format_code'],
                'batch'       => $data['batch'] ?? null,
            ]))
            ->with('success', count($data['rows']) . ' baris berhasil disimpan.');
    }

    /**
     * Dipakai dari 2 tempat: tombol "Hapus" di Format Olahan, dan tombol
     * "batalkan tarik" (×) di badge show.blade.php — makanya redirect balik
     * ke halaman asal (url()->previous()), bukan selalu ke formats.index.
     *
     * HAPUS BENERAN (bukan soft-delete rec_status=0) — sengaja, karena kalau
     * cuma di-nonaktifkan, baris "hantu" itu tetap nyangkut di DB dan bikin
     * 1 drv_coplan_d_id kelihatan py 2 drv_format_code begitu baris yang
     * sama ditarik ulang ke format lain (bug nyata yang ditemukan user).
     * Baris draft/hasil olahan CO Planning ini tidak butuh jejak audit
     * seperti SPK — begitu dibatalkan/dihapus ya hilang beneran.
     */
    public function formatDestroy(int $id): RedirectResponse
    {
        CoplanAssignment::findOrFail($id)->delete();

        return redirect(url()->previous())
            ->with('success', 'Baris dihapus dari format.');
    }

    /**
     * Master data RCM (Client/Route Vehicle/Vehicle/Driver/Helper) untuk
     * combobox di grid inline-edit Format Olahan. Dipreload jadi JSON dan
     * difilter client-side dengan Alpine — pola sama seperti combobox
     * kendaraan di modal "Oper Armada" (DispatcherTripController), bukan
     * AJAX search. Driver & Helper diambil langsung dari RCM (ms_driver /
     * ms_helper) — bukan drv_users lokal — supaya dispatcher bisa pilih dari
     * SEMUA driver/helper aktif di RCM, bukan cuma yang sudah py akun app.
     *
     * @return array<string, mixed>
     */
    private function masterDataOptions(): array
    {
        $clients = DB::connection('rcm')->table('ms_client')
            ->where('rec_status', 1)
            ->orderBy('clien_desc')
            ->get(['clien_id', 'clien_desc']);

        $routeVehicles = DB::connection('rcm')->table('ms_routevehicle')
            ->orderBy('routveh_code')
            ->get(['routveh_code', 'routveh_desc']);

        $vehicles = DB::connection('rcm')->table('ms_vehicle')
            ->where('rec_status', 1)
            ->orderBy('Vh_Code')
            ->get(['Vh_Code']);

        $drivers = DB::connection('rcm')->table('ms_driver')
            ->where('rec_status', 1)
            ->orderBy('Drv_FistName')
            ->get(['Drv_Id', 'Drv_FistName', 'Drv_LastName']);

        $helpers = DB::connection('rcm')->table('ms_helper')
            ->where('rec_status', 1)
            ->orderBy('Hlper_FistName')
            ->get(['Hlper_Id', 'Hlper_FistName', 'Hlper_LastName']);

        return [
            'clientOptions'       => $clients->map(fn ($c) => [
                'id' => $c->clien_id, 'label' => trim($c->clien_id . ' - ' . $c->clien_desc),
            ])->values()->all(),
            'routeVehicleOptions' => $routeVehicles->map(fn ($r) => [
                'id' => $r->routveh_code, 'label' => trim($r->routveh_code . ' - ' . $r->routveh_desc),
            ])->values()->all(),
            'vehicleOptions'      => $vehicles->map(fn ($v) => [
                'id' => $v->Vh_Code, 'label' => $v->Vh_Code,
            ])->values()->all(),
            'driverOptions'       => $drivers->map(fn ($d) => [
                'id' => $d->Drv_Id, 'label' => $this->rcmPersonName($d->Drv_FistName, $d->Drv_LastName),
            ])->values()->all(),
            'helperOptions'       => $helpers->map(fn ($h) => [
                'id' => $h->Hlper_Id, 'label' => $this->rcmPersonName($h->Hlper_FistName, $h->Hlper_LastName),
            ])->values()->all(),
        ];
    }

    /**
     * RCM (ms_driver/ms_helper) sering isi Drv_LastName/Hlper_LastName
     * sama persis dengan FirstName (data legacy) — kalau digabung apa
     * adanya jadi dobel (mis. "Fadri Andaludin Yusuf Fadri Andaludin
     * Yusuf"). Dedupe di sini biar nama yang ditampilkan bersih.
     */
    private function rcmPersonName(?string $first, ?string $last): string
    {
        $first = trim((string) $first);
        $last = trim((string) $last);

        if ($last === '' || $last === $first) {
            return $first;
        }

        return trim($first . ' ' . $last);
    }

    /**
     * Untuk 1 BATCH (lintas semua format di batch itu): baseline jumlah rute
     * per driver AKTIF DI RCM (ms_driver — bukan cuma yang sudah py akun
     * drv_users lokal) — TIDAK termasuk baris di $excludeAssignmentIds
     * (baris yang lagi ditampilkan di grid inline-edit halaman ini). Dipakai
     * sebagai titik awal, lalu di-live-update di client (Alpine) setiap
     * dispatcher ganti pilihan Driver di tabel, tanpa perlu simpan dulu.
     *
     * @return array{drivers: \Illuminate\Support\Collection}
     */
    private function driverCoverage(?CoplanImportHeader $batch, array $excludeAssignmentIds = []): array
    {
        $counts = CoplanAssignment::when($batch, fn ($q) => $q->whereHas('source', fn ($sq) => $sq->where('drv_coplan_h_id', $batch->drv_batch_code)))
            ->whereNotNull('drv_driver_code')
            ->when(! empty($excludeAssignmentIds), fn ($q) => $q->whereNotIn('id', $excludeAssignmentIds))
            ->selectRaw('drv_driver_code, count(*) as cnt')
            ->groupBy('drv_driver_code')
            ->pluck('cnt', 'drv_driver_code');

        $drivers = DB::connection('rcm')->table('ms_driver')
            ->where('rec_status', 1)
            ->orderBy('Drv_FistName')
            ->get(['Drv_Id', 'Drv_FistName', 'Drv_LastName'])
            ->map(fn ($d) => [
                'id'       => $d->Drv_Id,
                'name'     => $this->rcmPersonName($d->Drv_FistName, $d->Drv_LastName),
                'baseline' => (int) ($counts[$d->Drv_Id] ?? 0),
            ])
            ->values();

        return ['drivers' => $drivers];
    }

    /**
     * Sama seperti driverCoverage(), tapi untuk kendaraan (RCM ms_vehicle) —
     * dispatcher juga perlu lihat kendaraan mana yang belum kepakai di
     * batch ini, bukan cuma driver.
     *
     * @return array{vehicles: \Illuminate\Support\Collection}
     */
    private function vehicleCoverage(?CoplanImportHeader $batch, array $excludeAssignmentIds = []): array
    {
        $counts = CoplanAssignment::when($batch, fn ($q) => $q->whereHas('source', fn ($sq) => $sq->where('drv_coplan_h_id', $batch->drv_batch_code)))
            ->whereNotNull('drv_vehicle_code')
            ->when(! empty($excludeAssignmentIds), fn ($q) => $q->whereNotIn('id', $excludeAssignmentIds))
            ->selectRaw('drv_vehicle_code, count(*) as cnt')
            ->groupBy('drv_vehicle_code')
            ->pluck('cnt', 'drv_vehicle_code');

        $vehicles = DB::connection('rcm')->table('ms_vehicle')
            ->where('rec_status', 1)
            ->orderBy('Vh_Code')
            ->get(['Vh_Code'])
            ->map(fn ($v) => [
                'id'       => $v->Vh_Code,
                'name'     => $v->Vh_Code,
                'baseline' => (int) ($counts[$v->Vh_Code] ?? 0),
            ])
            ->values();

        return ['vehicles' => $vehicles];
    }

    /**
     * Sama seperti driverCoverage()/vehicleCoverage(), tapi untuk helper
     * (RCM ms_helper).
     *
     * @return array{helpers: \Illuminate\Support\Collection}
     */
    private function helperCoverage(?CoplanImportHeader $batch, array $excludeAssignmentIds = []): array
    {
        $counts = CoplanAssignment::when($batch, fn ($q) => $q->whereHas('source', fn ($sq) => $sq->where('drv_coplan_h_id', $batch->drv_batch_code)))
            ->whereNotNull('drv_helper_code')
            ->when(! empty($excludeAssignmentIds), fn ($q) => $q->whereNotIn('id', $excludeAssignmentIds))
            ->selectRaw('drv_helper_code, count(*) as cnt')
            ->groupBy('drv_helper_code')
            ->pluck('cnt', 'drv_helper_code');

        $helpers = DB::connection('rcm')->table('ms_helper')
            ->where('rec_status', 1)
            ->orderBy('Hlper_FistName')
            ->get(['Hlper_Id', 'Hlper_FistName', 'Hlper_LastName'])
            ->map(fn ($h) => [
                'id'       => $h->Hlper_Id,
                'name'     => $this->rcmPersonName($h->Hlper_FistName, $h->Hlper_LastName),
                'baseline' => (int) ($counts[$h->Hlper_Id] ?? 0),
            ])
            ->values();

        return ['helpers' => $helpers];
    }
}
