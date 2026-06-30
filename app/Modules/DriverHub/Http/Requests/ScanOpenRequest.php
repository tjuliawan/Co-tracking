<?php

namespace App\Modules\DriverHub\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ScanOpenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'qr_token'         => ['nullable', 'string', 'max:64', 'required_without:manual_code'],
            'manual_code'      => ['nullable', 'string', 'max:20', 'required_without:qr_token'],
            'lat'              => ['required', 'numeric', 'between:-90,90'],
            'lng'              => ['required', 'numeric', 'between:-180,180'],
            'claimed_truck_id' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
