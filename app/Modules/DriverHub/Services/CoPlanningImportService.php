<?php

namespace App\Modules\DriverHub\Services;

use App\Modules\DriverHub\Models\CoplanImportDetail;
use App\Modules\DriverHub\Models\CoplanImportHeader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Import Excel mentahan client untuk CO Planning.
 *
 * Alat olah data murni — TIDAK terhubung ke SPK/drv_tr_spk_h sama sekali.
 * Semua kolom disimpan APA ADANYA (nilai tampilan sel, bukan tipe mentah),
 * tanpa dicocokkan ke master data manapun. Baris kosong total dilewati;
 * baris lain selalu ikut masuk (tidak ada validasi format yang bisa
 * menggagalkan sebuah baris — sesuai keputusan produk).
 */
class CoPlanningImportService
{
    /**
     * Peta: nama header Excel (dinormalisasi — lihat normalizeHeader())
     * → kolom internal. Pencocokan by NAMA kolom, bukan posisi — tahan
     * kalau urutan kolom di file client berubah.
     *
     * Dua format mentahan client didukung sekaligus, dibedakan otomatis
     * lewat kolom mana yang ketemu di header (lihat detectFormat()):
     *  - "TUA": Source Name/Dest Name/Planned PickUp/dst (yang sudah ada).
     *  - "TIV": PK/Order Release ID/Dispatch No/dst — beberapa kolomnya
     *    konsepnya sama dengan TUA jadi dipetakan ke kolom yang SUDAH ADA
     *    (Shipment Id, Source/Dest Name, Order Type, Pickup Date/Window),
     *    sisanya kolom baru murni milik TIV.
     */
    private const HEADER_MAP = [
        // ===== Format TUA =====
        'sourcename'        => 'drv_source_name',
        'destname'          => 'drv_dest_name',
        'plannedpickup'     => 'drv_planned_pickup',
        'plannedpickupdate' => 'drv_planned_pickup',
        'orderid'           => 'drv_order_id',
        'shipmentid'        => 'drv_shipment_id',
        'plannedwindow'     => 'drv_planned_window',
        'materialdesc'      => 'drv_material_desc',
        'ordertype'         => 'drv_order_type',
        'trucktype'         => 'drv_truck_type',
        'plannedquantity'   => 'drv_planned_qty',
        'nopol'             => 'drv_no_pol',
        'lokasi'            => 'drv_lokasi',
        'ket'               => 'drv_keterangan',
        'keterangan'        => 'drv_keterangan',

        // ===== Format TIV — konsep sama dengan TUA, pakai kolom yang sudah ada =====
        'orderreleaseid'          => 'drv_order_id',
        'earlypickupdate'         => 'drv_planned_pickup',
        'pickupwindow'            => 'drv_planned_window',
        'sourcelocationname'      => 'drv_source_name',
        'destinationlocationname' => 'drv_dest_name',

        // ===== Format TIV — kolom baru, tidak ada padanan di TUA =====
        'pk'                     => 'drv_pk',
        'sostono'                => 'drv_so_sto_no',
        'dispatchno'             => 'drv_dispatch_no',
        'indicator'              => 'drv_indicator',
        'latepickupdate'         => 'drv_late_pickup',
        'movementtype'           => 'drv_movement_type',
        'sourcelocationid'       => 'drv_source_location_id',
        'destinationlocationid'  => 'drv_dest_location_id',
        'cancellationreason'     => 'drv_cancellation_reason',
        'serviceproviderid'      => 'drv_service_provider_id',
        'transportername'        => 'drv_transporter_name',
        'equipmentgroupid'       => 'drv_equipment_group_id',
        'deliverytype'           => 'drv_delivery_type',
        'totalitempackagecount'  => 'drv_total_item_package_count',
        'insertuser'             => 'drv_insert_user',
        'domainname'             => 'drv_domain_name',
    ];

    /** Kolom yang HANYA ada di format TIV — dipakai detectFormat(). */
    private const TIV_MARKER_COLUMNS = [
        'drv_pk', 'drv_dispatch_no', 'drv_so_sto_no', 'drv_service_provider_id',
        'drv_transporter_name', 'drv_equipment_group_id', 'drv_delivery_type',
    ];

    /**
     * @return array{header: CoplanImportHeader, total_rows: int, skipped_blank: int}
     */
    public function import(
        UploadedFile $file,
        string $actor,
        string $areaCode,
        string $comCode,
        string $periodStart,
        string $periodEnd,
    ): array {
        $sheet = IOFactory::load($file->getRealPath())->getActiveSheet();
        $colMap = $this->buildColumnMap($sheet);
        $format = $this->detectFormat($colMap);
        $rows = $this->readRows($sheet, $colMap);

        return DB::transaction(function () use ($rows, $file, $actor, $areaCode, $comCode, $periodStart, $periodEnd, $format) {
            $header = CoplanImportHeader::create([
                'drv_batch_code'    => $this->generateBatchCode(),
                'drv_source_format' => $format,
                'drv_file_name'     => $file->getClientOriginalName(),
                'drv_total_rows'    => 0,
                'drv_period_start'  => $periodStart,
                'drv_period_end'    => $periodEnd,
                'rec_status'        => 1,
                'rec_areacode'      => $areaCode,
                'rec_comcode'       => $comCode,
                'rec_usercreated'   => $actor,
                'rec_userupdated'   => $actor,
            ]);

            $inserted = 0;
            $skippedBlank = 0;
            $validData = [];
            $now = now();

            foreach ($rows as $row) {
                if ($this->isBlankRow($row)) {
                    $skippedBlank++;
                    continue;
                }

                $validData[] = array_merge($row, [
                    'drv_coplan_h_id' => $header->drv_batch_code,
                    'rec_areacode'    => $areaCode,
                    'rec_comcode'     => $comCode,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);
                $inserted++;
            }

            foreach (array_chunk($validData, 500) as $chunk) {
                CoplanImportDetail::insert($chunk);
            }

            $header->drv_total_rows = $inserted;
            $header->save();

            return [
                'header'        => $header,
                'total_rows'    => $inserted,
                'skipped_blank' => $skippedBlank,
            ];
        });
    }

    /**
     * Baris 1 = header — cocokkan tiap kolom ke drv_* internal via
     * HEADER_MAP. Dipisah dari readRows() supaya hasilnya (colMap) bisa
     * dipakai dua kali: deteksi format (detectFormat()) DAN baca baris data.
     *
     * @return array<int, string> index kolom (1-based) → drv_* key
     */
    private function buildColumnMap(Worksheet $sheet): array
    {
        $highestColIndex = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        $colMap = [];
        for ($c = 1; $c <= $highestColIndex; $c++) {
            $label = (string) $sheet->getCell([$c, 1])->getValue();
            $key = self::HEADER_MAP[$this->normalizeHeader($label)] ?? null;
            if ($key !== null) {
                $colMap[$c] = $key;
            }
        }

        return $colMap;
    }

    /**
     * File "TUA" dan "TIV" dibedakan otomatis dari kolom mana yang ketemu
     * di header — kalau ada minimal 1 kolom yang HANYA ada di TIV
     * (TIV_MARKER_COLUMNS), file ini pasti hasil export TIV.
     */
    private function detectFormat(array $colMap): string
    {
        foreach (self::TIV_MARKER_COLUMNS as $marker) {
            if (in_array($marker, $colMap, true)) {
                return CoplanImportHeader::FORMAT_TIV;
            }
        }

        return CoplanImportHeader::FORMAT_TUA;
    }

    /**
     * Baca semua baris data (setelah header) jadi array kolom internal →
     * nilai apa adanya. Sel dibaca satu-satu (bukan lewat rangeToArray)
     * supaya sel bertipe tanggal Excel bisa dideteksi eksplisit
     * (Date::isDateTime) dan selalu diformat konsisten "d/m/Y" — tidak
     * bergantung pada number-format string cell yang bisa bervariasi
     * antar file client (General/ISO/dd-mm-yyyy/dst).
     *
     * @param  array<int, string>  $colMap
     * @return array<int, array<string, string|float|int|null>>
     */
    private function readRows(Worksheet $sheet, array $colMap): array
    {
        $highestRow = $sheet->getHighestDataRow();

        $rows = [];
        for ($r = 2; $r <= $highestRow; $r++) {
            $assoc = [];
            foreach ($colMap as $c => $key) {
                $assoc[$key] = $this->cellValue($sheet->getCell([$c, $r]), $key);
            }
            $rows[] = $assoc;
        }

        return $rows;
    }

    /**
     * Hilangkan semua spasi (termasuk non-breaking space) & karakter
     * non-alfanumerik, lowercase — supaya "Planned PickUp", "Planned  PickUp",
     * "Planned_Pick_Up" dll semua cocok ke key HEADER_MAP yang sama. Ini
     * yang bikin pencocokan header tahan terhadap variasi spasi/format
     * antar file client (root cause kolom tanggal sempat kebaca kosong).
     */
    private function normalizeHeader(string $label): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower(trim($label))) ?? '';
    }

    private function cellValue(Cell $cell, string $key): string|float|int|null
    {
        if ($key === 'drv_planned_qty') {
            return $this->toDecimalOrNull(trim((string) $cell->getCalculatedValue()));
        }

        if ($key === 'drv_total_item_package_count') {
            $qty = $this->toDecimalOrNull(trim((string) $cell->getCalculatedValue()));
            return $qty === null ? null : (int) round($qty);
        }

        if (ExcelDate::isDateTime($cell)) {
            $dt = ExcelDate::excelToDateTimeObject($cell->getCalculatedValue());
            return $dt->format('d/m/Y');
        }

        $raw = trim((string) $cell->getFormattedValue());
        return $raw === '' ? null : $raw;
    }

    private function isBlankRow(array $row): bool
    {
        foreach ($row as $v) {
            if ($v !== null && $v !== '') {
                return false;
            }
        }
        return true;
    }

    private function toDecimalOrNull(string $v): ?float
    {
        if ($v === '') {
            return null;
        }
        // Toleransi format ribuan/desimal locale ID.
        $normalized = str_replace(['.', ','], ['', '.'], $v);
        return is_numeric($normalized) ? (float) $normalized : (is_numeric($v) ? (float) $v : null);
    }

    /**
     * Format: COPLAN-{YYYYMMDD}-{NNNN}, contoh COPLAN-20260716-0001.
     * Nomor urut reset ke 0001 tiap ganti tanggal — dicari dari nomor
     * tertinggi yang sudah ada untuk tanggal hari ini (pola sama seperti
     * MasterImportService::currentMaxRunningNumber()).
     */
    private function generateBatchCode(): string
    {
        $prefix = 'COPLAN-' . now()->format('Ymd') . '-';

        $lastCode = CoplanImportHeader::withoutGlobalScope('rec_status')
            ->where('drv_batch_code', 'like', $prefix . '%')
            ->orderByDesc('drv_batch_code')
            ->value('drv_batch_code');

        $nextSeq = 1;
        if ($lastCode !== null) {
            $tail = substr((string) $lastCode, strlen($prefix));
            if (ctype_digit($tail)) {
                $nextSeq = (int) $tail + 1;
            }
        }

        return $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }
}
