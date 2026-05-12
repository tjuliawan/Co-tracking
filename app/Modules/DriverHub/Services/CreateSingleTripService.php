<?php

namespace App\Modules\DriverHub\Services;

use App\Modules\DriverHub\Models\Customer;
use App\Modules\DriverHub\Models\Delivery;
use App\Modules\DriverHub\Models\DeliveryItem;
use App\Modules\DriverHub\Models\DeliveryStatusLog;
use App\Modules\DriverHub\Models\Pool;
use App\Modules\DriverHub\Models\User;
use App\Modules\DriverHub\Models\WorkOrder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Membuat 1 "single trip":
 *   - 1 Delivery type=single_drop
 *   - 1 Work Order (SPK) status=issued, ber-QR token + manual code
 *   - 0..N Delivery Items (opsional)
 *   - 1 entry status log awal (assigned)
 *
 * Service tidak melakukan claim driver/truck — itu terjadi saat scan-open
 * di sisi driver. Suggested driver/truck hanya rekomendasi.
 */
class CreateSingleTripService
{
    /**
     * @param  array{
     *   branch_id:int,
     *   pool_id:int,
     *   issued_by_id:int,
     *   pickup:array{label?:?string,address?:?string,latitude?:?float,longitude?:?string},
     *   drop:array{customer_id?:?int,label?:?string,address?:?string,latitude?:?float,longitude?:?float},
     *   suggested_driver_id?:?int,
     *   suggested_truck_id?:?int,
     *   required_truck_type?:?string,
     *   allow_reassign?:bool,
     *   route_summary?:?string,
     *   notes?:?string,
     *   scheduled_at?:?string,
     *   expires_at?:?string,
     *   items?: array<int, array{sku?:?string,item_name:string,quantity?:int,weight_kg?:?float,notes?:?string}>
     * }  $data
     */
    public function execute(array $data): WorkOrder
    {
        $issuer = User::query()->findOrFail($data['issued_by_id']);
        $this->assertIssuerCanCreate($issuer);

        $pool = Pool::query()->findOrFail($data['pool_id']);
        $this->assertPoolMatchesBranch($pool, (int) $data['branch_id']);

        $this->assertSuggestedReferencesValid($data);

        $customerId = $this->resolveDropCustomerId($data);

        return DB::transaction(function () use ($data, $pool, $issuer, $customerId) {
            $delivery = Delivery::create([
                'code'              => $this->generateDeliveryCode(),
                'type'              => Delivery::TYPE_SINGLE_DROP,
                'branch_id'         => $data['branch_id'],
                'driver_id'         => null,
                'truck_id'          => null,
                'customer_id'       => $customerId,
                'pickup_label'      => $data['pickup']['label']     ?? null,
                'pickup_address'    => $data['pickup']['address']   ?? null,
                'pickup_latitude'   => $data['pickup']['latitude']  ?? null,
                'pickup_longitude'  => $data['pickup']['longitude'] ?? null,
                'drop_label'        => $data['drop']['label']       ?? null,
                'drop_address'      => $data['drop']['address']     ?? null,
                'drop_latitude'     => $data['drop']['latitude']    ?? null,
                'drop_longitude'    => $data['drop']['longitude']   ?? null,
                'status'            => Delivery::STATUS_ASSIGNED,
                'notes'             => $data['notes'] ?? null,
                'scheduled_at'      => $data['scheduled_at'] ?? null,
            ]);

            foreach ($data['items'] ?? [] as $row) {
                DeliveryItem::create([
                    'delivery_id' => $delivery->id,
                    'sku'         => $row['sku']       ?? null,
                    'item_name'   => $row['item_name'],
                    'quantity'    => $row['quantity']  ?? 1,
                    'weight_kg'   => $row['weight_kg'] ?? null,
                    'notes'       => $row['notes']     ?? null,
                ]);
            }

            DeliveryStatusLog::create([
                'delivery_id' => $delivery->id,
                'changed_by'  => $issuer->id,
                'from_status' => null,
                'to_status'   => Delivery::STATUS_ASSIGNED,
                'reason'      => 'SPK diterbitkan dispatcher',
                'changed_at'  => now(),
            ]);

            $issuedAt  = now();
            $expiresAt = isset($data['expires_at'])
                ? Carbon::parse($data['expires_at'])
                : $issuedAt->copy()->addSeconds((int) config('driver_hub.work_order.expires_in_seconds', 8 * 3600));

            $workOrder = WorkOrder::create([
                'code'                => $this->generateWorkOrderCode(),
                'qr_token'            => (string) Str::ulid(),
                'manual_code'         => $this->generateManualCode(),
                'pool_id'             => $pool->id,
                'delivery_id'         => $delivery->id,
                'shuttle_trip_id'     => null,
                'route_summary'       => $data['route_summary'] ?? $this->buildDefaultRouteSummary($pool, $delivery),
                'required_truck_type' => $data['required_truck_type'] ?? null,
                'suggested_driver_id' => $data['suggested_driver_id'] ?? null,
                'suggested_truck_id'  => $data['suggested_truck_id']  ?? null,
                'allow_reassign'      => (bool) ($data['allow_reassign'] ?? false),
                'claimed_driver_id'   => null,
                'claimed_truck_id'    => null,
                'status'              => WorkOrder::STATUS_ISSUED,
                'issued_at'           => $issuedAt,
                'expires_at'          => $expiresAt,
                'issued_by'           => $issuer->id,
            ]);

            return $workOrder->load([
                'pool',
                'delivery.items',
                'suggestedDriver',
                'suggestedTruck',
                'issuer',
            ]);
        });
    }

    private function assertIssuerCanCreate(User $issuer): void
    {
        if (! $issuer->isAdmin()) {
            throw ValidationException::withMessages([
                'issued_by_id' => 'Hanya admin atau super admin yang boleh menerbitkan SPK.',
            ]);
        }

        if ($issuer->status !== 'active') {
            throw ValidationException::withMessages([
                'issued_by_id' => 'User penerbit SPK tidak aktif.',
            ]);
        }
    }

    private function assertPoolMatchesBranch(Pool $pool, int $branchId): void
    {
        if ((int) $pool->branch_id !== $branchId) {
            throw ValidationException::withMessages([
                'pool_id' => 'Pool tidak berada di branch yang sama dengan trip.',
            ]);
        }

        if (! $pool->is_active) {
            throw ValidationException::withMessages([
                'pool_id' => 'Pool sudah tidak aktif.',
            ]);
        }
    }

    private function assertSuggestedReferencesValid(array $data): void
    {
        if (! empty($data['suggested_driver_id'])) {
            $driver = User::query()->find($data['suggested_driver_id']);
            if (! $driver || $driver->role !== 'driver' || $driver->status !== 'active') {
                throw ValidationException::withMessages([
                    'suggested_driver_id' => 'Driver yang disarankan tidak valid / tidak aktif.',
                ]);
            }
            if ((int) $driver->branch_id !== (int) $data['branch_id']) {
                throw ValidationException::withMessages([
                    'suggested_driver_id' => 'Driver tidak berada di branch yang sama.',
                ]);
            }
        }

        if (! empty($data['suggested_truck_id'])) {
            $truck = \App\Modules\DriverHub\Models\Truck::query()->find($data['suggested_truck_id']);
            if (! $truck || ! $truck->is_active) {
                throw ValidationException::withMessages([
                    'suggested_truck_id' => 'Truck yang disarankan tidak valid / tidak aktif.',
                ]);
            }
            if ((int) $truck->branch_id !== (int) $data['branch_id']) {
                throw ValidationException::withMessages([
                    'suggested_truck_id' => 'Truck tidak berada di branch yang sama.',
                ]);
            }
        }
    }

    private function resolveDropCustomerId(array $data): ?int
    {
        $customerId = $data['drop']['customer_id'] ?? null;
        if ($customerId === null) {
            return null;
        }

        $customer = Customer::query()->find($customerId);
        if (! $customer || (int) $customer->branch_id !== (int) $data['branch_id']) {
            throw ValidationException::withMessages([
                'drop.customer_id' => 'Customer tidak ditemukan / bukan milik branch ini.',
            ]);
        }

        return (int) $customer->id;
    }

    private function buildDefaultRouteSummary(Pool $pool, Delivery $delivery): string
    {
        $pickup = $delivery->pickup_label ?: ($delivery->pickup_address ?: 'Pickup');
        $drop   = $delivery->drop_label   ?: ($delivery->drop_address   ?: 'Drop');

        return sprintf('%s → %s → %s → %s', $pool->name, $pickup, $drop, $pool->name);
    }

    private function generateDeliveryCode(): string
    {
        // DO-YYMMDD-<6char>
        return 'DO-' . now()->format('ymd') . '-' . strtoupper(Str::random(6));
    }

    private function generateWorkOrderCode(): string
    {
        // SPK-YYMMDD-<6char>
        return 'SPK-' . now()->format('ymd') . '-' . strtoupper(Str::random(6));
    }

    private function generateManualCode(): string
    {
        $length = (int) config('driver_hub.work_order.manual_code_length', 8);
        $max    = (10 ** $length) - 1;

        return str_pad((string) random_int(0, $max), $length, '0', STR_PAD_LEFT);
    }
}
