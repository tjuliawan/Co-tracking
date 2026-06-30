<?php

namespace App\Modules\DriverHub\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ScanCloseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'qr_token'    => ['nullable', 'string', 'max:64'],
            'manual_code' => ['nullable', 'string', 'max:20'],
            'lat'         => ['required', 'numeric', 'between:-90,90'],
            'lng'         => ['required', 'numeric', 'between:-180,180'],
        ];
    }
}
