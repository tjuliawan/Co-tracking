<?php

namespace Database\Seeders;

use App\Modules\DriverHub\Database\Seeders\DriverHubDemoSeeder;
use App\Modules\DriverHub\Database\Seeders\DriverHubMasterSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Note: tabel `users` bawaan Laravel TIDAK dipakai — auth aplikasi memakai
     * `drv_users` (lihat App\Modules\DriverHub\Models\User). Hanya seeder
     * DriverHub yang dijalankan.
     */
    public function run(): void
    {
        $this->call([
            DriverHubMasterSeeder::class,
            DriverHubDemoSeeder::class,
        ]);
    }
}
