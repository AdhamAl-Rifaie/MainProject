<?php

namespace App\Http\Requests\Pharmacies;

use App\Models\Pharmacy;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePharmacyContactRequest extends FormRequest
{
    public function rules(): array
    {
        return ['phone' => ['present', 'nullable', 'string', 'max:255']] + array_fill_keys([
            ...Pharmacy::IDENTITY_FIELDS, 'id', 'pharmacy_id', 'email', 'status', 'verification_status',
            'confirmed_at', 'confirmed_by', 'platform_verified_at', 'platform_verified_by', 'reason',
        ], ['missing']);
    }
}
