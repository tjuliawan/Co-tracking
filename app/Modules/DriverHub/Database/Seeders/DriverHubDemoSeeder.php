<?php

namespace App\Modules\DriverHub\Database\Seeders;

use App\Modules\DriverHub\Models\Branch;
use App\Modules\DriverHub\Models\Company;
use App\Modules\DriverHub\Models\Customer;
use App\Modules\DriverHub\Models\Delivery;
use App\Modules\DriverHub\Models\DeliveryItem;
use App\Modules\DriverHub\Models\DeliveryStatusLog;
use App\Modules\DriverHub\Models\Pool;
use App\Modules\DriverHub\Models\Truck;
use App\Modules\DriverHub\Models\User;
use App\Modules\DriverHub\Models\WorkOrder;
use App\Modules\DriverHub\Models\WorkOrderEvent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DriverHubDemoSeeder extends Seeder
{
    public function run(): void
    {
        $companies = $this->seedCompanies();
        $branches  = $this->seedBranches($companies);
        $pools     = $this->seedPools($branches);
        $admins    = $this->seedAdmins($branches);
        $drivers   = $this->seedDrivers($branches);
        $trucks    = $this->seedTrucks($branches);
        $customers = $this->seedCustomers($branches);

        $this->seedSampleWorkOrders($branches, $pools, $admins, $drivers, $trucks, $customers);

        $this->command?->info('========================================');
        $this->command?->info(' Driver_Hub demo data ready.');
        $this->command?->info('----------------------------------------');
        $this->command?->info(' Web Dispatcher  : http://localhost:8000/driver-hub/trips/single/create');
        $this->command?->info(' Login dispatcher: dispatcher1 / password (branch JKT01)');
        $this->command?->info(' Login driver    : driver1     / password (branch JKT01)');
        $this->command?->info('                   driver2     / password (branch JKT01)');
        $this->command?->info('                   driver3     / password (branch BDG01)');
        $this->command?->info('========================================');
    }

    private function seedCompanies(): array
    {
        return [
            'HGS' => Company::firstOrCreate(
                ['code' => 'HGS'],
                ['name' => 'HGS Group', 'address' => 'Jl. HR Rasuna Said No.1, Jakarta', 'is_active' => true]
            ),
            'RCM' => Company::firstOrCreate(
                ['code' => 'RCM'],
                ['name' => 'RCM Logistics', 'address' => 'Jl. Industri Pulogadung, Jakarta', 'is_active' => true]
            ),
        ];
    }

    private function seedBranches(array $companies): array
    {
        $rows = [
            ['HGS', 'JKT01', 'Jakarta Pusat', 'Jakarta'],
            ['HGS', 'BDG01', 'Bandung',       'Bandung'],
            ['RCM', 'SBY01', 'Surabaya',      'Surabaya'],
        ];
        $out = [];
        foreach ($rows as [$companyCode, $code, $name, $city]) {
            $out[$code] = Branch::firstOrCreate(
                ['company_id' => $companies[$companyCode]->id, 'code' => $code],
                ['name' => $name, 'city' => $city, 'is_active' => true]
            );
        }
        return $out;
    }

    private function seedPools(array $branches): array
    {
        $rows = [
            ['JKT01', 'POOL01', 'Pool Cakung',         'Jl. Cakung Cilincing Raya 1, Jaktim', -6.183333, 106.945000],
            ['JKT01', 'POOL02', 'Pool Pulogadung',     'Jl. Raya Bekasi Km 18, Jaktim',       -6.180000, 106.910000],
            ['BDG01', 'POOL01', 'Pool Soekarno-Hatta', 'Jl. Soekarno-Hatta No.500, Bandung',  -6.945000, 107.640000],
            ['SBY01', 'POOL01', 'Pool Tanjung Perak',  'Jl. Tanjung Perak Timur, Surabaya',   -7.205000, 112.736000],
        ];
        $out = [];
        foreach ($rows as [$branchCode, $code, $name, $address, $lat, $lng]) {
            $key = $branchCode . '/' . $code;
            $out[$key] = Pool::firstOrCreate(
                ['branch_id' => $branches[$branchCode]->id, 'code' => $code],
                [
                    'name' => $name, 'address' => $address,
                    'latitude' => $lat, 'longitude' => $lng,
                    'radius_m' => 200, 'is_active' => true,
                ]
            );
        }
        return $out;
    }

    private function seedAdmins(array $branches): array
    {
        $rows = [
            ['dispatcher1', 'JKT01', 'Dispatcher Jakarta', 'admin',       'dispatcher1@hgs.co.id'],
            ['dispatcher2', 'BDG01', 'Dispatcher Bandung', 'admin',       'dispatcher2@hgs.co.id'],
            ['superadmin',  'JKT01', 'Super Admin HGS',    'super_admin', 'super@hgs.co.id'],
        ];
        $out = [];
        foreach ($rows as [$username, $branchCode, $name, $role, $email]) {
            $out[$username] = User::firstOrCreate(
                ['username' => $username],
                [
                    'branch_id'     => $branches[$branchCode]->id,
                    'email'         => $email,
                    'phone'         => '0811000000',
                    'password_hash' => Hash::make('password'),
                    'full_name'     => $name,
                    'role'          => $role,
                    'status'        => 'active',
                ]
            );
        }
        return $out;
    }

    private function seedDrivers(array $branches): array
    {
        $rows = [
            ['driver1', 'JKT01', 'Budi Setiawan',  'budi@hgs.co.id',   'active'],
            ['driver2', 'JKT01', 'Agus Saputra',   'agus@hgs.co.id',   'active'],
            ['driver3', 'BDG01', 'Hendra Wijaya',  'hendra@hgs.co.id', 'active'],
            ['driver4', 'JKT01', 'Joko Susilo',    'joko@hgs.co.id',   'pending'],
        ];
        $out = [];
        foreach ($rows as [$username, $branchCode, $name, $email, $status]) {
            $out[$username] = User::firstOrCreate(
                ['username' => $username],
                [
                    'branch_id'     => $branches[$branchCode]->id,
                    'email'         => $email,
                    'phone'         => '0812' . random_int(1000000, 9999999),
                    'password_hash' => Hash::make('password'),
                    'full_name'     => $name,
                    'role'          => 'driver',
                    'status'        => $status,
                ]
            );
        }
        return $out;
    }

    private function seedTrucks(array $branches): array
    {
        $rows = [
            ['B 1234 ABC', 'JKT01', 'box_4ton', 'Mitsubishi', 'Canter',       4000],
            ['B 5678 DEF', 'JKT01', 'cdd_8ton', 'Hino',       'Dutro 130HD',  8000],
            ['B 9012 GHI', 'JKT01', 'wing_box', 'Isuzu',      'Giga',         12000],
            ['D 3456 JKL', 'BDG01', 'box_4ton', 'Mitsubishi', 'Canter',       4000],
            ['L 7890 MNO', 'SBY01', 'reefer',   'Hino',       'Dutro Reefer', 6000],
        ];
        $out = [];
        foreach ($rows as [$plate, $branchCode, $type, $brand, $model, $cap]) {
            $out[$plate] = Truck::firstOrCreate(
                ['plate_number' => $plate],
                [
                    'branch_id'   => $branches[$branchCode]->id,
                    'brand'       => $brand,
                    'model'       => $model,
                    'truck_type'  => $type,
                    'capacity_kg' => $cap,
                    'is_active'   => true,
                ]
            );
        }
        return $out;
    }

    private function seedCustomers(array $branches): array
    {
        $rows = [
            ['JKT01', 'Gudang DC Cikarang',      'Jl. Raya Cikarang No.10',           -6.310, 107.155],
            ['JKT01', 'Pabrik Air Bekasi',       'Jl. Industri Raya 12, Bekasi',      -6.232, 107.012],
            ['JKT01', 'Depo Cibitung',           'Jl. Cibitung Raya 5, Bekasi',       -6.275, 107.090],
            ['JKT01', 'Toko Alfamart Cikarang',  'Jl. Cikarang Selatan No.88',        -6.310, 107.155],
            ['JKT01', 'Toko Indomaret Bekasi',   'Jl. Ahmad Yani No.5, Bekasi',       -6.245, 107.000],
            ['BDG01', 'Gudang DC Bandung',       'Jl. Soekarno-Hatta No.700, Bandung', -6.945, 107.650],
            ['SBY01', 'Pabrik Surabaya',         'Jl. Rungkut Industri No.10, SBY',   -7.330, 112.770],
        ];
        $out = [];
        foreach ($rows as $i => [$branchCode, $name, $addr, $lat, $lng]) {
            $out[$i] = Customer::firstOrCreate(
                ['branch_id' => $branches[$branchCode]->id, 'name' => $name],
                ['phone' => '021000000' . $i, 'address' => $addr, 'latitude' => $lat, 'longitude' => $lng]
            );
        }
        return $out;
    }

    /**
     * Buat 4 sampel SPK Single Drop dalam berbagai status untuk demo Android.
     */
    private function seedSampleWorkOrders(array $branches, array $pools, array $admins, array $drivers, array $trucks, array $customers): void
    {
        if (WorkOrder::query()->count() > 0) {
            $this->command?->warn('Sample work orders sudah ada, dilewati.');
            return;
        }

        $branchJkt = $branches['JKT01'];
        $pool      = $pools['JKT01/POOL01'];
        $admin     = $admins['dispatcher1'];

        // 1) ISSUED — suggested ke driver1
        $this->createSampleSingleTrip([
            'branch'           => $branchJkt,
            'pool'             => $pool,
            'issuer'           => $admin,
            'suggested_driver' => $drivers['driver1'],
            'suggested_truck'  => $trucks['B 1234 ABC'],
            'pickup_label'     => 'Pabrik Air Bekasi',
            'pickup_address'   => 'Jl. Industri Raya 12, Bekasi',
            'pickup_lat'       => -6.232, 'pickup_lng' => 107.012,
            'drop_customer'    => $customers[2],
            'items'            => [['Galon air 19L', 30, 570]],
            'status_chain'     => ['issued'],
        ]);

        // 2) ISSUED + allow_reassign — bebas
        $this->createSampleSingleTrip([
            'branch'           => $branchJkt,
            'pool'             => $pool,
            'issuer'           => $admin,
            'allow_reassign'   => true,
            'pickup_label'     => 'Gudang DC Cikarang',
            'pickup_address'   => 'Jl. Raya Cikarang No.10',
            'pickup_lat'       => -6.310, 'pickup_lng' => 107.155,
            'drop_customer'    => $customers[3],
            'items'            => [['Mie instan dus', 100, 1500], ['Air mineral 600ml dus', 50, 600]],
            'status_chain'     => ['issued'],
        ]);

        // 3) ACCEPTED — driver1 sudah scan-open
        $this->createSampleSingleTrip([
            'branch'           => $branchJkt,
            'pool'             => $pool,
            'issuer'           => $admin,
            'suggested_driver' => $drivers['driver1'],
            'suggested_truck'  => $trucks['B 5678 DEF'],
            'pickup_label'     => 'Pabrik Air Bekasi',
            'pickup_address'   => 'Jl. Industri Raya 12, Bekasi',
            'pickup_lat'       => -6.232, 'pickup_lng' => 107.012,
            'drop_customer'    => $customers[2],
            'items'            => [['Galon air 19L', 25, 475]],
            'status_chain'     => ['issued', 'accepted'],
        ]);

        // 4) CLOSED — selesai (history)
        $this->createSampleSingleTrip([
            'branch'           => $branchJkt,
            'pool'             => $pool,
            'issuer'           => $admin,
            'suggested_driver' => $drivers['driver2'],
            'suggested_truck'  => $trucks['B 1234 ABC'],
            'pickup_label'     => 'Gudang DC Cikarang',
            'pickup_address'   => 'Jl. Raya Cikarang No.10',
            'pickup_lat'       => -6.310, 'pickup_lng' => 107.155,
            'drop_customer'    => $customers[4],
            'items'            => [['Snack ringan dus', 40, 200]],
            'status_chain'     => ['issued', 'accepted', 'in_progress', 'closed'],
        ]);
    }

    private function createSampleSingleTrip(array $cfg): void
    {
        $now = Carbon::now();

        $delivery = Delivery::create([
            'code'              => 'DO-' . $now->format('ymd') . '-' . strtoupper(Str::random(6)),
            'type'              => Delivery::TYPE_SINGLE_DROP,
            'branch_id'         => $cfg['branch']->id,
            'driver_id'         => null,
            'truck_id'          => null,
            'customer_id'       => $cfg['drop_customer']->id,
            'pickup_label'      => $cfg['pickup_label'],
            'pickup_address'    => $cfg['pickup_address'],
            'pickup_latitude'   => $cfg['pickup_lat'],
            'pickup_longitude'  => $cfg['pickup_lng'],
            'drop_label'        => $cfg['drop_customer']->name,
            'drop_address'      => $cfg['drop_customer']->address,
            'drop_latitude'     => $cfg['drop_customer']->latitude,
            'drop_longitude'    => $cfg['drop_customer']->longitude,
            'status'            => Delivery::STATUS_ASSIGNED,
            'scheduled_at'      => $now->copy()->addHours(2),
        ]);

        foreach ($cfg['items'] as [$name, $qty, $weight]) {
            DeliveryItem::create([
                'delivery_id' => $delivery->id,
                'item_name'   => $name,
                'quantity'    => $qty,
                'weight_kg'   => $weight,
            ]);
        }

        DeliveryStatusLog::create([
            'delivery_id' => $delivery->id,
            'changed_by'  => $cfg['issuer']->id,
            'from_status' => null,
            'to_status'   => Delivery::STATUS_ASSIGNED,
            'reason'      => 'SPK diterbitkan dispatcher (seeder)',
            'changed_at'  => $now,
        ]);

        $wo = WorkOrder::create([
            'code'                => 'SPK-' . $now->format('ymd') . '-' . strtoupper(Str::random(6)),
            'qr_token'            => (string) Str::ulid(),
            'manual_code'         => str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT),
            'pool_id'             => $cfg['pool']->id,
            'delivery_id'         => $delivery->id,
            'route_summary'       => sprintf('%s → %s → %s → %s',
                $cfg['pool']->name, $cfg['pickup_label'],
                $cfg['drop_customer']->name, $cfg['pool']->name),
            'required_truck_type' => $cfg['suggested_truck']->truck_type ?? null,
            'suggested_driver_id' => $cfg['suggested_driver']->id ?? null,
            'suggested_truck_id'  => $cfg['suggested_truck']->id  ?? null,
            'allow_reassign'      => $cfg['allow_reassign'] ?? false,
            'status'              => WorkOrder::STATUS_ISSUED,
            'issued_at'           => $now,
            'expires_at'          => $now->copy()->addHours(8),
            'issued_by'           => $cfg['issuer']->id,
        ]);

        $this->advanceWorkOrder($wo, $delivery, $cfg);
    }

    private function advanceWorkOrder(WorkOrder $wo, Delivery $delivery, array $cfg): void
    {
        $now    = Carbon::now();
        $driver = $cfg['suggested_driver'] ?? $cfg['issuer'];

        foreach ($cfg['status_chain'] as $status) {
            switch ($status) {
                case 'issued':
                    break;

                case 'accepted':
                    $wo->update([
                        'status'            => WorkOrder::STATUS_ACCEPTED,
                        'claimed_driver_id' => $driver->id,
                        'claimed_truck_id'  => $cfg['suggested_truck']->id ?? null,
                        'accepted_at'       => $now->copy()->addMinutes(5),
                        'accept_lat'        => $cfg['pool']->latitude,
                        'accept_lng'        => $cfg['pool']->longitude,
                    ]);
                    $delivery->update([
                        'driver_id' => $driver->id,
                        'truck_id'  => $cfg['suggested_truck']->id ?? null,
                    ]);
                    WorkOrderEvent::create([
                        'work_order_id'  => $wo->id,
                        'event_type'     => 'scan_open',
                        'location_label' => $cfg['pool']->name,
                        'latitude'       => $cfg['pool']->latitude,
                        'longitude'      => $cfg['pool']->longitude,
                        'occurred_at'    => $now->copy()->addMinutes(5),
                        'created_by'     => $driver->id,
                    ]);
                    break;

                case 'in_progress':
                    $wo->update(['status' => WorkOrder::STATUS_IN_PROGRESS]);
                    $delivery->update([
                        'status'       => Delivery::STATUS_PICKED_UP,
                        'picked_up_at' => $now->copy()->addMinutes(45),
                    ]);
                    WorkOrderEvent::create([
                        'work_order_id'  => $wo->id,
                        'event_type'     => 'arrived_pabrik',
                        'location_label' => $delivery->pickup_label,
                        'latitude'       => $delivery->pickup_latitude,
                        'longitude'      => $delivery->pickup_longitude,
                        'occurred_at'    => $now->copy()->addMinutes(40),
                        'created_by'     => $driver->id,
                    ]);
                    WorkOrderEvent::create([
                        'work_order_id'  => $wo->id,
                        'event_type'     => 'loaded',
                        'location_label' => $delivery->pickup_label,
                        'surat_jalan_no' => 'SJ-' . strtoupper(Str::random(6)),
                        'qty_full'       => collect($cfg['items'])->sum(fn ($i) => $i[1]),
                        'occurred_at'    => $now->copy()->addMinutes(50),
                        'created_by'     => $driver->id,
                    ]);
                    DeliveryStatusLog::create([
                        'delivery_id' => $delivery->id,
                        'changed_by'  => $driver->id,
                        'from_status' => Delivery::STATUS_ASSIGNED,
                        'to_status'   => Delivery::STATUS_PICKED_UP,
                        'reason'      => 'Selesai muat',
                        'changed_at'  => $now->copy()->addMinutes(50),
                    ]);
                    break;

                case 'closed':
                    $wo->update([
                        'status'    => WorkOrder::STATUS_CLOSED,
                        'closed_at' => $now->copy()->addHours(3),
                        'close_lat' => $cfg['pool']->latitude,
                        'close_lng' => $cfg['pool']->longitude,
                    ]);
                    $delivery->update([
                        'status'       => Delivery::STATUS_DELIVERED,
                        'delivered_at' => $now->copy()->addHours(3),
                    ]);
                    WorkOrderEvent::create([
                        'work_order_id'  => $wo->id,
                        'event_type'     => 'arrived_depo',
                        'location_label' => $delivery->drop_label,
                        'latitude'       => $delivery->drop_latitude,
                        'longitude'      => $delivery->drop_longitude,
                        'occurred_at'    => $now->copy()->addHours(2),
                        'created_by'     => $driver->id,
                    ]);
                    WorkOrderEvent::create([
                        'work_order_id'   => $wo->id,
                        'event_type'      => 'unloaded',
                        'location_label'  => $delivery->drop_label,
                        'tanda_terima_no' => 'TT-' . strtoupper(Str::random(6)),
                        'qty_delivered'   => collect($cfg['items'])->sum(fn ($i) => $i[1]),
                        'occurred_at'     => $now->copy()->addHours(2)->addMinutes(30),
                        'created_by'      => $driver->id,
                    ]);
                    WorkOrderEvent::create([
                        'work_order_id'  => $wo->id,
                        'event_type'     => 'scan_close',
                        'location_label' => $cfg['pool']->name,
                        'latitude'       => $cfg['pool']->latitude,
                        'longitude'      => $cfg['pool']->longitude,
                        'occurred_at'    => $now->copy()->addHours(3),
                        'created_by'     => $driver->id,
                    ]);
                    DeliveryStatusLog::create([
                        'delivery_id' => $delivery->id,
                        'changed_by'  => $driver->id,
                        'from_status' => Delivery::STATUS_PICKED_UP,
                        'to_status'   => Delivery::STATUS_DELIVERED,
                        'reason'      => 'Selesai bongkar + scan close',
                        'changed_at'  => $now->copy()->addHours(3),
                    ]);
                    break;
            }
        }
    }
}

