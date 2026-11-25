<?php

namespace App\Http\Requests\Pharmacies;

use Illuminate\Foundation\Http\FormRequest;

class SavePharmacyOperationsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'accepting_requests' => ['sometimes', 'required', 'boolean'],
            'delivery_enabled' => ['sometimes', 'required', 'boolean'],
            'operating_hours' => ['sometimes', 'array', 'list', 'max:28'],
            'operating_hours.*' => ['required', 'array:weekday,opens_at,closes_at'],
            'operating_hours.*.weekday' => ['required', 'integer', 'between:1,7'],
            'operating_hours.*.opens_at' => ['required', 'date_format:H:i'],
            'operating_hours.*.closes_at' => ['required', 'date_format:H:i'],
            'pharmacy_id' => ['missing'],
            'status' => ['missing'],
            'verification_status' => ['missing'],
            'platform_verified_at' => ['missing'],
        ];
    }
}
