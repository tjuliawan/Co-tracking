<?php

namespace App\Modules\DriverHub\Database\Seeders;

use App\Modules\DriverHub\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo seeder: hanya akun aplikasi (admin/dispatcher/driver).
 *
 * Master company & cabang TIDAK di-seed di sini — sumber kebenaran ada di
 * RCM_HGS_DUMMY.ms_company / ms_cabang (read-only). Field rec_areacode &
 * rec_comcode pada drv_users di-snapshot dari ms_cabang.cab_code / cab_desc.
 *
 * Driver demo di sini belum punya rcm_drv_id; provision/link via
 * DriverProvisioningService saat dispatcher import SPK dari RCM.
 */
class DriverHubDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedAdmins();
        $this->seedDrivers();

        $this->command?->info('========================================');
        $this->command?->info(' Driver_Hub demo data ready.');
        $this->command?->info('----------------------------------------');
        $this->command?->info(' Web Dispatcher  : http://localhost:8000/driver-hub/login');
        $this->command?->info(' Login dispatcher: dispatcher1 / password (rec_areacode 0000 / HGS PUSAT)');
        $this->command?->info(' Login driver    : driver1     / password (rec_areacode 0000 / HGS PUSAT)');
        $this->command?->info('                   driver2     / password (rec_areacode 0000 / HGS PUSAT)');
        $this->command?->info('                   driver3     / password (rec_areacode 0002 / HGS-Ciherang)');
        $this->command?->info('========================================');
    }

    /**
     * Mapping cabang demo → cab_code / cab_desc (mirror ms_cabang RCM).
     */
    private function branchMap(): array
    {
        return [
            'JKT01' => ['cab_code' => '0000', 'cab_desc' => 'HGS PUSAT'],
            'BDG01' => ['cab_code' => '0002', 'cab_desc' => 'HGS-Ciherang'],
            'SBY01' => ['cab_code' => '0001', 'cab_desc' => 'HGS'],
        ];
    }

    private function seedAdmins(): void
    {
        $map = $this->branchMap();
        $rows = [
            ['dispatcher1', 'JKT01', 'dispatcher',  'dispatcher1@hgs.co.id', 'Dispatcher Satu'],
            ['dispatcher2', 'BDG01', 'dispatcher',  'dispatcher2@hgs.co.id', 'Dispatcher Dua'],
            ['admin1',      'JKT01', 'admin',       'admin1@hgs.co.id',      'Admin Satu'],
            ['superadmin',  'JKT01', 'super_admin', 'super@hgs.co.id',       'Super Admin'],
        ];
        foreach ($rows as [$loginname, $branchCode, $role, $email, $fullname]) {
            $b = $map[$branchCode];
            User::firstOrCreate(
                ['usr_loginname' => $loginname],
                [
                    'rec_areacode'   => $b['cab_code'],
                    'rec_comcode'    => $b['cab_desc'],
                    'usr_fullname'   => $fullname,
                    'usr_loginemail' => $email,
                    'password_hash'  => Hash::make('password'),
                    'usr_rolecode'   => $role,
                    'rec_status'     => 1,
                ]
            );
        }
    }

    private function seedDrivers(): void
    {
        $map = $this->branchMap();
        $rows = [
            ['driver1', 'JKT01', 'budi@hgs.co.id',   'Budi Santoso',   1],
            ['driver2', 'JKT01', 'agus@hgs.co.id',   'Agus Pratama',   1],
            ['driver3', 'BDG01', 'hendra@hgs.co.id', 'Hendra Wijaya',  1],
            ['driver4', 'JKT01', 'joko@hgs.co.id',   'Joko Susilo',    0],
        ];
        foreach ($rows as [$loginname, $branchCode, $email, $fullname, $status]) {
            $b = $map[$branchCode];
            User::firstOrCreate(
                ['usr_loginname' => $loginname],
                [
                    'rec_areacode'   => $b['cab_code'],
                    'rec_comcode'    => $b['cab_desc'],
                    'usr_fullname'   => $fullname,
                    'usr_loginemail' => $email,
                    'password_hash'  => Hash::make('password'),
                    'usr_rolecode'   => 'driver',
                    'rec_status'     => $status,
                ]
            );
        }
    }
}
