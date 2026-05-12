<?php

namespace App\Modules\DriverHub\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSingleTripRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Otorisasi role di-handle di Service (assertIssuerCanCreate).
        // Di sini hanya pastikan request lewat auth guard.
        return true;
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', 'exists:drvhub_branches,id'],
            'pool_id'   => ['required', 'integer', 'exists:drvhub_pools,id'],

            // Hanya dipakai oleh form web (dispatcher). Di API diabaikan dan
            // diisi otomatis dari $request->user(). Tidak masalah ada/tidak.
            'issued_by_id' => ['sometimes', 'nullable', 'integer', 'exists:drvhub_users,id'],

            'pickup'                  => ['required', 'array'],
            'pickup.label'            => ['nullable', 'string', 'max:200'],
            'pickup.address'          => ['nullable', 'string', 'max:500'],
            'pickup.latitude'         => ['nullable', 'numeric', 'between:-90,90'],
            'pickup.longitude'        => ['nullable', 'numeric', 'between:-180,180'],

            'drop'                    => ['required', 'array'],
            'drop.customer_id'        => ['nullable', 'integer', 'exists:drvhub_customers,id'],
            'drop.label'              => ['nullable', 'string', 'max:200'],
            'drop.address'            => ['nullable', 'string', 'max:500'],
            'drop.latitude'           => ['nullable', 'numeric', 'between:-90,90'],
            'drop.longitude'          => ['nullable', 'numeric', 'between:-180,180'],

            'suggested_driver_id'     => ['nullable', 'integer', 'exists:drvhub_users,id'],
            'suggested_truck_id'      => ['nullable', 'integer', 'exists:drvhub_trucks,id'],
            'required_truck_type'     => ['nullable', 'string', 'max:50'],
            'allow_reassign'          => ['nullable', 'boolean'],
            'route_summary'           => ['nullable', 'string', 'max:500'],
            'notes'                   => ['nullable', 'string', 'max:1000'],
            'scheduled_at'            => ['nullable', 'date'],
            'expires_at'              => ['nullable', 'date', 'after:now'],

            'items'                   => ['nullable', 'array'],
            'items.*.sku'             => ['nullable', 'string', 'max:50'],
            'items.*.item_name'       => ['required_with:items', 'string', 'max:200'],
            'items.*.quantity'        => ['nullable', 'integer', 'min:1'],
            'items.*.weight_kg'       => ['nullable', 'numeric', 'min:0'],
            'items.*.notes'           => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            $drop = $this->input('drop', []);
            $hasCustomer = ! empty($drop['customer_id']);
            $hasManualDrop = ! empty($drop['address']) || ! empty($drop['label']);

            if (! $hasCustomer && ! $hasManualDrop) {
                $v->errors()->add(
                    'drop',
                    'Drop point harus diisi: kirim drop.customer_id ATAU drop.label/drop.address.'
                );
            }
        });
    }
}
