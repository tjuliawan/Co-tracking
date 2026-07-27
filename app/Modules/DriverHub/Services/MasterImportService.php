<?php

namespace App\Modules\DriverHub\Services;

use App\Modules\DriverHub\Models\Longlat;
use App\Modules\DriverHub\Models\Route as DrvRoute;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Import master data dari file CSV (yang diedit user di Excel/Google Sheets).
 *
 * - File CSV ditulis dengan UTF-8 BOM agar Excel langsung menampilkan
 *   karakter ID dengan benar.
 * - Separator `,` dengan enclosure `"` (default Excel "Save As CSV UTF-8").
 * - Strategi import: UPSERT berdasarkan natural key
 *   (drv_code_longlat / route_vhcl_code). Baris invalid dilewati & dilaporkan
 *   ke caller, baris valid lainnya tetap diproses.
 */
class MasterImportService
{
    /** Header kolom template longlat (urut sama persis dengan CSV). */
    public const LONGLAT_HEADERS = [
        'drv_code_longlat',
        'drv_codedesc',
        'drv_name',
        'drv_latitude',
        'drv_longitude',
        'drv_address',
        'rec_status',
    ];

    /** Header kolom template route. */
    public const ROUTE_HEADERS = [
        'route_vhcl_code',
        'drv_route_desc',
        'ms_point_1',
        'ms_point_2',
        'ms_point_3',
        'ms_point_4',
        'ms_point_5',
        'ms_point_6',
        'rec_status',
    ];

    private const CODEDESC_OPTIONS = ['POOL', 'PABRIK', 'DEPO', 'SPBU'];

    /**
     * Generate isi CSV template Master Titik (longlat).
     *
     * Contoh data dibuat dengan campuran:
     *  - Kolom `drv_code_longlat` diisi manual (POOL001) → dipakai apa adanya.
     *  - Kolom `drv_code_longlat` kosong → auto-generate dari tipe saat import.
     *
     * @return string CSV string (sudah dengan BOM UTF-8).
     */
    public function longlatTemplateCsv(): string
    {
        return $this->buildCsv(self::LONGLAT_HEADERS, [
            ['POOL001', 'POOL',   'POOL CAKUNG',         '-6.1500000', '106.9100000', 'Jl. Cakung Cilincing Raya, Jakarta', '1'],
            ['',        'PABRIK', 'PABRIK MM2100',       '-6.2700000', '107.1100000', 'Kawasan MM2100, Cikarang Barat',     '1'],
            ['',        'DEPO',   'DEPO BANDUNG',        '-6.9170000', '107.6190000', 'Jl. Soekarno-Hatta, Bandung',         '1'],
            ['',        'SPBU',   'SPBU PERTAMINA KM57', '-6.5400000', '107.0500000', 'Tol Cipularang KM 57',                '1'],
        ]);
    }

    /**
     * Generate isi CSV template Master Rute.
     */
    public function routeTemplateCsv(): string
    {
        return $this->buildCsv(self::ROUTE_HEADERS, [
            ['CKG-MM2100-BDG',     'POOL Cakung → PABRIK MM2100 → DEPO Bandung',          'POOL001', 'PABRIK001', 'DEPO001', '', '', '', '1'],
            ['CKG-MM2100-SPBU-BDG','POOL Cakung → PABRIK MM2100 → SPBU KM57 → DEPO Bandung','POOL001','PABRIK001','SPBU001','DEPO001','','','1'],
        ]);
    }

    /**
     * Import file CSV master titik (longlat). Upsert berdasarkan drv_code_longlat.
     *
     * Behavior khusus:
     *  - Bila kolom `drv_code_longlat` kosong, kode di-generate otomatis
     *    dari tipe (POOL001, PABRIK002, dst). Running number per-tipe
     *    dijaga konsisten lintas baris dalam batch, jadi 10 baris POOL
     *    yang kodenya kosong akan jadi POOL001..POOL010.
     *  - Kalau kode diisi manual, divalidasi harus diawali tipe yang sesuai.
     *
     * @return array{created:int, updated:int, errors:array<int, array{row:int, code:string|null, message:string}>}
     */
    public function importLonglat(UploadedFile $file, string $actor): array
    {
        $rows = $this->readCsv($file, self::LONGLAT_HEADERS);
        $created = 0;
        $updated = 0;
        $errors = [];

        // Running counter per-tipe untuk auto-generate kode dalam batch ini.
        // Init dari nilai tertinggi di DB supaya tidak bentrok dgn data lama.
        $counters = [];
        foreach (self::CODEDESC_OPTIONS as $type) {
            $counters[$type] = $this->currentMaxRunningNumber($type);
        }

        // Index lookup tipe+nama → kode existing, untuk dedup baris yang
        // kodenya kosong (cegah duplikat saat user re-import file lama yang
        // belum di-update setelah auto-generate sebelumnya).
        $existingByTypeName = $this->buildLonglatTypeNameIndex();

        DB::transaction(function () use ($rows, $actor, &$created, &$updated, &$errors, &$counters, $existingByTypeName) {
            $validData = [];
            $codes = [];
            $now = now();

            foreach ($rows as $i => $row) {
                $rowNum = $i + 2; // baris di Excel (header = 1)
                $data = $this->normalizeLonglatRow($row);

                // Kode kosong + tipe valid → coba match by tipe+nama dulu, baru auto-generate.
                if (($data['drv_code_longlat'] === '' || $data['drv_code_longlat'] === null)
                    && in_array($data['drv_codedesc'], self::CODEDESC_OPTIONS, true)
                ) {
                    $key = $data['drv_codedesc'] . '|' . mb_strtolower(trim((string) $data['drv_name']));
                    if (isset($existingByTypeName[$key])) {
                        // Reuse kode existing → akan jadi UPDATE, bukan CREATE.
                        $data['drv_code_longlat'] = $existingByTypeName[$key];
                    } else {
                        $counters[$data['drv_codedesc']]++;
                        $data['drv_code_longlat'] = $data['drv_codedesc']
                            . str_pad((string) $counters[$data['drv_codedesc']], 3, '0', STR_PAD_LEFT);
                    }
                }

                $validator = Validator::make($data, [
                    'drv_code_longlat' => ['required', 'string', 'max:20', 'regex:/^(POOL|PABRIK|DEPO|SPBU)\d+$/i'],
                    'drv_codedesc'     => ['required', 'in:' . implode(',', self::CODEDESC_OPTIONS)],
                    'drv_name'         => ['required', 'string', 'max:100'],
                    'drv_latitude'     => ['required', 'numeric', 'between:-90,90'],
                    'drv_longitude'    => ['required', 'numeric', 'between:-180,180'],
                    'drv_address'      => ['nullable', 'string', 'max:255'],
                    'rec_status'       => ['nullable', 'boolean'],
                ], [
                    'drv_code_longlat.regex' => 'Kode harus diawali tipe (POOL/PABRIK/DEPO/SPBU) lalu angka.',
                ]);
                if ($validator->fails()) {
                    $errors[] = [
                        'row'     => $rowNum,
                        'code'    => $data['drv_code_longlat'] ?? null,
                        'message' => implode(' | ', $validator->errors()->all()),
                    ];
                    continue;
                }

                // Prefix kode harus cocok dengan tipe.
                if (!str_starts_with($data['drv_code_longlat'], $data['drv_codedesc'])) {
                    $errors[] = [
                        'row'     => $rowNum,
                        'code'    => $data['drv_code_longlat'],
                        'message' => "Prefix kode harus sesuai tipe ({$data['drv_codedesc']}).",
                    ];
                    continue;
                }

                $data['rec_usercreated'] = $actor;
                $data['rec_userupdated'] = $actor;
                $data['created_at'] = $now;
                $data['updated_at'] = $now;
                
                $validData[] = $data;
                $codes[] = $data['drv_code_longlat'];
            }

            if (empty($validData)) {
                return;
            }

            $existingSet = array_flip(Longlat::query()->whereIn('drv_code_longlat', $codes)->pluck('drv_code_longlat')->all());

            foreach ($validData as $d) {
                if (isset($existingSet[$d['drv_code_longlat']])) {
                    $updated++;
                } else {
                    $created++;
                }
            }

            foreach (array_chunk($validData, 500) as $chunk) {
                Longlat::upsert($chunk, ['drv_code_longlat'], [
                    'drv_codedesc', 'drv_name', 'drv_latitude', 'drv_longitude', 
                    'drv_address', 'rec_status', 'rec_userupdated', 'updated_at'
                ]);
            }
        });

        return ['created' => $created, 'updated' => $updated, 'errors' => $errors];
    }

    /**
     * Bangun index map "TIPE|nama_lowercase" → drv_code_longlat
     * untuk mendeteksi baris yang sudah ada (cegah duplikat saat re-import
     * file lama yang kolom kodenya masih kosong).
     *
     * @return array<string, string>
     */
    private function buildLonglatTypeNameIndex(): array
    {
        $map = [];
        Longlat::query()
            ->select(['drv_code_longlat', 'drv_codedesc', 'drv_name'])
            ->orderBy('drv_code_longlat')
            ->chunk(500, function ($chunk) use (&$map) {
                foreach ($chunk as $row) {
                    $key = strtoupper(trim((string) $row->drv_codedesc))
                        . '|' . mb_strtolower(trim((string) $row->drv_name));
                    // Pertahankan yang pertama (kode terkecil) jika nama duplikat.
                    if (!isset($map[$key])) {
                        $map[$key] = (string) $row->drv_code_longlat;
                    }
                }
            });
        return $map;
    }

    /**
     * Export semua master titik ke string CSV (UTF-8 BOM), siap di-download
     * dispatcher untuk disinkronkan dengan file Excel master mereka.
     *
     * @return string
     */
    public function exportLonglatCsv(): string
    {
        $rows = [];
        Longlat::query()
            ->orderBy('drv_codedesc')
            ->orderBy('drv_code_longlat')
            ->chunk(500, function ($chunk) use (&$rows) {
                foreach ($chunk as $r) {
                    $rows[] = [
                        (string) ($r->drv_code_longlat ?? ''),
                        (string) ($r->drv_codedesc ?? ''),
                        (string) ($r->drv_name ?? ''),
                        is_null($r->drv_latitude)  ? '' : (string) $r->drv_latitude,
                        is_null($r->drv_longitude) ? '' : (string) $r->drv_longitude,
                        (string) ($r->drv_address ?? ''),
                        ((int) ($r->rec_status ?? 0)) ? '1' : '0',
                    ];
                }
            });
        return $this->buildCsv(self::LONGLAT_HEADERS, $rows);
    }

    /**
     * Export semua master rute ke string CSV (UTF-8 BOM).
     */
    public function exportRouteCsv(): string
    {
        $rows = [];
        DrvRoute::query()
            ->orderBy('route_vhcl_code')
            ->chunk(500, function ($chunk) use (&$rows) {
                foreach ($chunk as $r) {
                    $rows[] = [
                        (string) ($r->route_vhcl_code ?? ''),
                        (string) ($r->drv_route_desc ?? ''),
                        (string) ($r->ms_point_1 ?? ''),
                        (string) ($r->ms_point_2 ?? ''),
                        (string) ($r->ms_point_3 ?? ''),
                        (string) ($r->ms_point_4 ?? ''),
                        (string) ($r->ms_point_5 ?? ''),
                        (string) ($r->ms_point_6 ?? ''),
                        ((int) ($r->rec_status ?? 0)) ? '1' : '0',
                    ];
                }
            });
        return $this->buildCsv(self::ROUTE_HEADERS, $rows);
    }

    /**
     * Ambil running number tertinggi yang sudah dipakai untuk prefix tipe ini.
     * Dipakai sebagai starting point auto-generate batch import.
     */
    private function currentMaxRunningNumber(string $type): int
    {
        $prefix = strtoupper($type);
        $codes = Longlat::query()
            ->where('drv_codedesc', $prefix)
            ->where('drv_code_longlat', 'like', $prefix . '%')
            ->pluck('drv_code_longlat');

        $max = 0;
        $prefixLen = strlen($prefix);
        foreach ($codes as $code) {
            $tail = substr((string) $code, $prefixLen);
            if ($tail !== '' && ctype_digit($tail) && (int) $tail > $max) {
                $max = (int) $tail;
            }
        }
        return $max;
    }

    /**
     * Import file CSV master rute. Upsert berdasarkan route_vhcl_code.
     *
     * @return array{created:int, updated:int, errors:array<int, array{row:int, code:string|null, message:string}>}
     */
    public function importRoute(UploadedFile $file, string $actor): array
    {
        $rows = $this->readCsv($file, self::ROUTE_HEADERS);
        $created = 0;
        $updated = 0;
        $errors = [];

        // Cache kode titik valid sekali, biar tidak query per row.
        $validPointCodes = Longlat::query()->pluck('drv_code_longlat')->all();
        $validPointSet = array_flip($validPointCodes);

        DB::transaction(function () use ($rows, $actor, $validPointSet, &$created, &$updated, &$errors) {
            $validData = [];
            $codes = [];
            $now = now();

            foreach ($rows as $i => $row) {
                $rowNum = $i + 2;
                $data = $this->normalizeRouteRow($row);

                $validator = Validator::make($data, [
                    'route_vhcl_code' => ['required', 'string', 'max:200'],
                    'drv_route_desc'  => ['nullable', 'string', 'max:200'],
                    'ms_point_1'      => ['nullable', 'string'],
                    'ms_point_2'      => ['nullable', 'string'],
                    'ms_point_3'      => ['nullable', 'string'],
                    'ms_point_4'      => ['nullable', 'string'],
                    'ms_point_5'      => ['nullable', 'string'],
                    'ms_point_6'      => ['nullable', 'string'],
                    'rec_status'      => ['nullable', 'boolean'],
                ]);
                if ($validator->fails()) {
                    $errors[] = [
                        'row'     => $rowNum,
                        'code'    => $data['route_vhcl_code'] ?? null,
                        'message' => implode(' | ', $validator->errors()->all()),
                    ];
                    continue;
                }

                // Validasi referensi ms_point_X ke drv_tr_longlat secara manual
                // (lebih cepat dari `exists` rule per kolom).
                $invalidPoints = [];
                foreach (['ms_point_1','ms_point_2','ms_point_3','ms_point_4','ms_point_5','ms_point_6'] as $f) {
                    $code = $data[$f];
                    if ($code !== null && !isset($validPointSet[$code])) {
                        $invalidPoints[] = "{$f}={$code}";
                    }
                }
                if (!empty($invalidPoints)) {
                    $errors[] = [
                        'row'     => $rowNum,
                        'code'    => $data['route_vhcl_code'],
                        'message' => 'Kode titik tidak ditemukan di Master Titik: ' . implode(', ', $invalidPoints),
                    ];
                    continue;
                }

                $data['rec_usercreated'] = $actor;
                $data['rec_userupdated'] = $actor;
                $data['created_at'] = $now;
                $data['updated_at'] = $now;
                
                $validData[] = $data;
                $codes[] = $data['route_vhcl_code'];
            }

            if (empty($validData)) {
                return;
            }

            $existingSet = array_flip(DrvRoute::query()->whereIn('route_vhcl_code', $codes)->pluck('route_vhcl_code')->all());

            foreach ($validData as $d) {
                if (isset($existingSet[$d['route_vhcl_code']])) {
                    $updated++;
                } else {
                    $created++;
                }
            }

            foreach (array_chunk($validData, 500) as $chunk) {
                DrvRoute::upsert($chunk, ['route_vhcl_code'], [
                    'drv_route_desc', 'ms_point_1', 'ms_point_2', 'ms_point_3', 
                    'ms_point_4', 'ms_point_5', 'ms_point_6', 'rec_status', 'rec_userupdated', 'updated_at'
                ]);
            }
        });

        return ['created' => $created, 'updated' => $updated, 'errors' => $errors];
    }

    // ===== Internal helpers =====

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function normalizeLonglatRow(array $row): array
    {
        return [
            'drv_code_longlat' => $this->trimUpper($row['drv_code_longlat'] ?? ''),
            'drv_codedesc'     => $this->trimUpper($row['drv_codedesc'] ?? ''),
            'drv_name'         => trim((string) ($row['drv_name'] ?? '')),
            'drv_latitude'     => $this->toDecimal($row['drv_latitude'] ?? null),
            'drv_longitude'    => $this->toDecimal($row['drv_longitude'] ?? null),
            'drv_address'      => $this->nullIfBlank($row['drv_address'] ?? null),
            'rec_status'       => $this->toBool($row['rec_status'] ?? '1'),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function normalizeRouteRow(array $row): array
    {
        return [
            'route_vhcl_code' => trim((string) ($row['route_vhcl_code'] ?? '')),
            'drv_route_desc'  => $this->nullIfBlank($row['drv_route_desc'] ?? null),
            'ms_point_1'      => $this->nullIfBlank($row['ms_point_1'] ?? null),
            'ms_point_2'      => $this->nullIfBlank($row['ms_point_2'] ?? null),
            'ms_point_3'      => $this->nullIfBlank($row['ms_point_3'] ?? null),
            'ms_point_4'      => $this->nullIfBlank($row['ms_point_4'] ?? null),
            'ms_point_5'      => $this->nullIfBlank($row['ms_point_5'] ?? null),
            'ms_point_6'      => $this->nullIfBlank($row['ms_point_6'] ?? null),
            'rec_status'      => $this->toBool($row['rec_status'] ?? '1'),
        ];
    }

    /**
     * Baca CSV jadi array assoc per row, mapping ke header yang diharapkan.
     * Header file boleh urut bebas — pencocokan by nama kolom.
     *
     * @param array<int, string> $expectedHeaders
     * @return array<int, array<string, string>>
     */
    private function readCsv(UploadedFile $file, array $expectedHeaders): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            return [];
        }
        try {
            $header = fgetcsv($handle, 0, ',', '"', '\\');
            if ($header === false) {
                return [];
            }
            // Strip UTF-8 BOM dari kolom pertama (Excel sering tambahin).
            if (isset($header[0])) {
                $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
            }
            $header = array_map(fn ($h) => strtolower(trim((string) $h)), $header);

            $rows = [];
            while (($cols = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                // Lewati baris kosong total.
                if (count(array_filter($cols, fn ($c) => trim((string) $c) !== '')) === 0) {
                    continue;
                }
                $assoc = [];
                foreach ($expectedHeaders as $key) {
                    $idx = array_search($key, $header, true);
                    $assoc[$key] = ($idx !== false && isset($cols[$idx])) ? (string) $cols[$idx] : '';
                }
                $rows[] = $assoc;
            }
            return $rows;
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param array<int, string> $headers
     * @param array<int, array<int, string>> $rows
     */
    private function buildCsv(array $headers, array $rows): string
    {
        $fp = fopen('php://temp', 'w+');
        // BOM UTF-8 supaya Excel auto-detect encoding.
        fwrite($fp, "\xEF\xBB\xBF");
        fputcsv($fp, $headers, ',', '"', '\\');
        foreach ($rows as $row) {
            fputcsv($fp, $row, ',', '"', '\\');
        }
        rewind($fp);
        $csv = stream_get_contents($fp);
        fclose($fp);
        return (string) $csv;
    }

    private function trimUpper(mixed $v): string
    {
        return strtoupper(trim((string) $v));
    }

    private function nullIfBlank(mixed $v): ?string
    {
        $s = trim((string) ($v ?? ''));
        return $s === '' ? null : $s;
    }

    private function toDecimal(mixed $v): ?float
    {
        $s = trim((string) ($v ?? ''));
        if ($s === '') return null;
        // Toleransi koma desimal khas locale ID ("106,91" → "106.91").
        $s = str_replace(',', '.', $s);
        return is_numeric($s) ? (float) $s : null;
    }

    private function toBool(mixed $v): bool
    {
        $s = strtolower(trim((string) ($v ?? '')));
        return in_array($s, ['1', 'true', 'yes', 'y', 'aktif', 'active'], true);
    }
}
