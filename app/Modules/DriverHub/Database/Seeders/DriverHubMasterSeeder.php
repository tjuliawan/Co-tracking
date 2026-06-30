<?php

namespace App\Modules\DriverHub\Database\Seeders;

use App\Modules\DriverHub\Models\Longlat;
use App\Modules\DriverHub\Models\Route;
use Illuminate\Database\Seeder;

/**
 * Seeder master titik geografis (drv_tr_longlat) + master rute (drv_ms_route).
 *
 * drv_codedesc valid: POOL | PABRIK | DEPO | SPBU
 *   - SPBU bersifat opsional di rute — dispatcher cukup memilih/tidak memilih
 *     titik SPBU saat membuat master rute.
 *   - Handheld membaca drv_codedesc tiap titik dari respons API route dan
 *     otomatis menampilkan/menyembunyikan step konfirmasi BBM.
 *
 * Idempotent (updateOrCreate by drv_code_longlat / route_vhcl_code).
 */
class DriverHubMasterSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedLonglat();
        $this->seedRoutes();
    }

    private function seedLonglat(): void
    {
        $rows = [
            // code,     codedesc, name,                          lat,         lng,         address
            ['LL0001', 'POOL',   'POOL CAKUNG',                  -6.183333,   106.945000,  'Pool Cakung — Jl. Cakung Cilincing Raya 1'],
            ['LL0002', 'PABRIK', 'PABRIK AIR BEKASI',            -6.232000,   107.012000,  'Pabrik Air Bekasi — Jl. Industri Raya 12'],
            ['LL0003', 'DEPO',   'DEPO CIBITUNG',                -6.275000,   107.090000,  'Depo Cibitung — Jl. Cibitung Raya 5'],
            ['LL0004', 'DEPO',   'GUDANG DC CIKARANG',           -6.310000,   107.155000,  'Gudang DC Cikarang — Jl. Raya Cikarang No.10'],
            ['LL0005', 'POOL',   'POOL SOEKARNO-HATTA BDG',      -6.945000,   107.640000,  'Pool Soekarno-Hatta Bandung'],
            ['LL0006', 'DEPO',   'AREA CIHERANG',                -6.945000,   107.650000,  'Gudang DC Bandung — Soekarno-Hatta No.700'],
            ['LL0007', 'POOL',   'POOL TANJUNG PERAK',           -7.205000,   112.736000,  'Pool Tanjung Perak — Surabaya'],
            ['LL0008', 'PABRIK', 'PABRIK SURABAYA',              -7.330000,   112.770000,  'Pabrik Surabaya — Rungkut Industri No.10'],
            // SPBU — opsional, hanya dipakai di rute yang memerlukannya
            ['LL0009', 'SPBU',  'SPBU PERTAMINA BEKASI KM12',   -6.213000,   107.038000,  'SPBU Pertamina — Jl. Raya Bekasi KM12'],
            ['LL0010', 'SPBU',  'SPBU SHELL CIKARANG',           -6.291000,   107.131000,  'SPBU Shell — Jl. Raya Cikarang No.5'],
            ['LL0011', 'SPBU',  'SPBU PERTAMINA RUNGKUT SBY',   -7.318000,   112.764000,  'SPBU Pertamina — Jl. Rungkut Industri, Surabaya'],
        ];

        foreach ($rows as [$code, $codedesc, $name, $lat, $lng, $addr]) {
            Longlat::updateOrCreate(
                ['drv_code_longlat' => $code],
                [
                    'drv_codedesc'    => $codedesc,
                    'drv_name'        => $name,
                    'drv_latitude'    => $lat,
                    'drv_longitude'   => $lng,
                    'drv_address'     => $addr,
                    'rec_status'      => 1,
                    'rec_usercreated' => 'system',
                    'rec_userupdated' => 'system',
                ]
            );
        }

        $this->command?->info('drv_tr_longlat seeded (' . count($rows) . ' titik, termasuk ' .
            count(array_filter($rows, fn($r) => $r[1] === 'SPBU')) . ' SPBU).');
    }

    /**
     * Seed master rute demo:
     *   RT-JKT-A  : Pool → Pabrik → Depo              (tanpa SPBU)
     *   RT-JKT-B  : Pool → Pabrik → SPBU → Depo       (dengan SPBU — jarak jauh)
     *   RT-BDG-A  : Pool BDG → Pabrik → SPBU → Depo   (Bandung, dengan SPBU)
     *
     * Handheld membaca drv_codedesc tiap titik:
     *   - RT-JKT-A : tidak ada SPBU → step BBM tidak muncul sama sekali
     *   - RT-JKT-B : ada SPBU di ms_point_3 → arrived_spbu / left_spbu aktif
     */
    private function seedRoutes(): void
    {
        $routes = [
            // Tanpa SPBU — jarak dekat, tidak perlu isi BBM
            [
                'route_vhcl_code' => 'RT-JKT-A',
                'drv_route_desc'  => 'Cakung → Pabrik Bekasi → Depo Cibitung',
                'ms_point_1'      => 'LL0001', // POOL CAKUNG
                'ms_point_2'      => 'LL0002', // PABRIK BEKASI
                'ms_point_3'      => 'LL0003', // DEPO CIBITUNG
                'ms_point_4'      => null,
                'ms_point_5'      => null,
                'ms_point_6'      => null,
            ],
            // Dengan SPBU — rute lebih jauh, isi BBM di tengah
            [
                'route_vhcl_code' => 'RT-JKT-B',
                'drv_route_desc'  => 'Cakung → Pabrik Bekasi → SPBU KM12 → Gudang Cikarang',
                'ms_point_1'      => 'LL0001', // POOL CAKUNG
                'ms_point_2'      => 'LL0002', // PABRIK BEKASI
                'ms_point_3'      => 'LL0009', // SPBU PERTAMINA KM12  ← codedesc=SPBU
                'ms_point_4'      => 'LL0004', // GUDANG DC CIKARANG
                'ms_point_5'      => null,
                'ms_point_6'      => null,
            ],
            // Bandung — dengan SPBU
            [
                'route_vhcl_code' => 'RT-BDG-A',
                'drv_route_desc'  => 'Pool BDG → Pabrik → SPBU Shell → Area Ciherang',
                'ms_point_1'      => 'LL0005', // POOL SOEKARNO-HATTA BDG
                'ms_point_2'      => 'LL0002', // PABRIK BEKASI (cross-region demo)
                'ms_point_3'      => 'LL0010', // SPBU SHELL CIKARANG      ← codedesc=SPBU
                'ms_point_4'      => 'LL0006', // AREA CIHERANG
                'ms_point_5'      => null,
                'ms_point_6'      => null,
            ],
        ];

        foreach ($routes as $data) {
            Route::updateOrCreate(
                ['route_vhcl_code' => $data['route_vhcl_code']],
                array_merge($data, [
                    'rec_status'      => 1,
                    'rec_usercreated' => 'system',
                    'rec_userupdated' => 'system',
                ])
            );
        }

        $this->command?->info('drv_ms_route seeded (' . count($routes) . ' rute: ' .
            count(array_filter($routes, fn($r) => in_array('LL0009', $r) || in_array('LL0010', $r) || in_array('LL0011', $r))) .
            ' dengan SPBU, ' .
            count(array_filter($routes, fn($r) => !in_array('LL0009', $r) && !in_array('LL0010', $r) && !in_array('LL0011', $r))) .
            ' tanpa SPBU).');
    }
}

