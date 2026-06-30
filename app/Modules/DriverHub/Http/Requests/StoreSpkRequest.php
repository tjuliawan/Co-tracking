<?php

namespace App\Modules\DriverHub\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation untuk pembuatan SPK modern (drv_tr_spk).
 */
class StoreSpkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'driver_id'      => ['required', 'integer', 'exists:drv_users,id'],
            'pool_dest_code' => ['required', 'string', 'exists:drv_tr_longlat,drv_code_longlat'],
            'from_dest_code' => ['required', 'string', 'different:pool_dest_code', 'exists:drv_tr_longlat,drv_code_longlat'],
            'dest_code'      => ['required', 'string', 'different:from_dest_code', 'exists:drv_tr_longlat,drv_code_longlat'],
            'vehicle_code'   => ['nullable', 'string', 'max:30'],
            'allow_reassign' => ['nullable', 'boolean'],
            'expires_at'     => ['nullable', 'date', 'after:now'],
            'spk_date'       => ['nullable', 'date'],
            'dn_code'        => ['nullable', 'string', 'max:30'],
            'note'           => ['nullable', 'string', 'max:1000'],

            'items'                    => ['nullable', 'array'],
            'items.*.product_code'     => ['required_with:items', 'string', 'max:30'],
            'items.*.product_desc'     => ['nullable', 'string', 'max:100'],
            'items.*.qty_plan'         => ['nullable', 'numeric', 'min:0'],
            'items.*.dntype_code'      => ['nullable', 'string', 'max:20'],
            'items.*.note'             => ['nullable', 'string', 'max:500'],
        ];
    }
}
