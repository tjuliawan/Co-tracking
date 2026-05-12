<?php

namespace App\Modules\DriverHub\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkOrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'code'                => $this->code,
            'qr_token'            => $this->qr_token,
            'manual_code'         => $this->manual_code,
            'status'              => $this->status,
            'route_summary'       => $this->route_summary,
            'required_truck_type' => $this->required_truck_type,
            'allow_reassign'      => (bool) $this->allow_reassign,
            'issued_at'           => optional($this->issued_at)->toIso8601String(),
            'expires_at'          => optional($this->expires_at)->toIso8601String(),
            'pool' => [
                'id'        => $this->pool?->id,
                'code'      => $this->pool?->code,
                'name'      => $this->pool?->name,
                'latitude'  => $this->pool?->latitude,
                'longitude' => $this->pool?->longitude,
                'radius_m'  => $this->pool?->radius_m,
            ],
            'suggested_driver' => $this->suggestedDriver ? [
                'id'        => $this->suggestedDriver->id,
                'username'  => $this->suggestedDriver->username,
                'full_name' => $this->suggestedDriver->full_name,
            ] : null,
            'suggested_truck' => $this->suggestedTruck ? [
                'id'           => $this->suggestedTruck->id,
                'plate_number' => $this->suggestedTruck->plate_number,
                'truck_type'   => $this->suggestedTruck->truck_type,
            ] : null,
            'delivery' => $this->delivery ? [
                'id'             => $this->delivery->id,
                'code'           => $this->delivery->code,
                'type'           => $this->delivery->type,
                'status'         => $this->delivery->status,
                'scheduled_at'   => optional($this->delivery->scheduled_at)->toIso8601String(),
                'pickup' => [
                    'label'     => $this->delivery->pickup_label,
                    'address'   => $this->delivery->pickup_address,
                    'latitude'  => $this->delivery->pickup_latitude,
                    'longitude' => $this->delivery->pickup_longitude,
                ],
                'drop' => [
                    'customer_id' => $this->delivery->customer_id,
                    'label'       => $this->delivery->drop_label,
                    'address'     => $this->delivery->drop_address,
                    'latitude'    => $this->delivery->drop_latitude,
                    'longitude'   => $this->delivery->drop_longitude,
                ],
                'items' => $this->delivery->relationLoaded('items')
                    ? $this->delivery->items->map(fn ($it) => [
                        'id'        => $it->id,
                        'sku'       => $it->sku,
                        'item_name' => $it->item_name,
                        'quantity'  => $it->quantity,
                        'weight_kg' => $it->weight_kg,
                        'notes'     => $it->notes,
                    ])
                    : [],
            ] : null,
            'issuer' => $this->issuer ? [
                'id'        => $this->issuer->id,
                'username'  => $this->issuer->username,
                'full_name' => $this->issuer->full_name,
            ] : null,
        ];
    }
}
