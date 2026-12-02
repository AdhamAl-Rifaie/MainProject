<?php

namespace App\Http\Requests\Pharmacies;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SavePharmacyDetailsRequest extends StorePharmacyRequest
{
    public function authorize(): bool
    {
        $pharmacy = $this->route('pharmacy');

        return $pharmacy
            ? $this->user()->can('editIdentity', $pharmacy)
            : $this->user()->can('register-owned-pharmacy');
    }

    public function rules(): array
    {
        $rules = parent::rules();
        if ($pharmacy = $this->route('pharmacy')) {
            array_unshift($rules['name'], 'sometimes');
            array_unshift($rules['address'], 'sometimes');
            $rules['email'] = ['nullable', 'email', 'max:255', Rule::unique('pharmacies')->ignore($pharmacy)];
        }

        return $rules + [
            'city' => ['nullable', 'string', 'max:255'],
            'governorate' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'decimal:0,6'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'decimal:0,6'],
            'status' => ['missing'],
            'confirmed_by' => ['missing'],
            'confirmed_at' => ['missing'],
            'platform_verified_at' => ['missing'],
            'pharmacy_id' => ['missing'],
            'owner_id' => ['missing'],
            'requires_license' => ['missing'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $coordinates = $this->only(['latitude', 'longitude']);
            if ($coordinates !== [] && (count($coordinates) !== 2
                || ($coordinates['latitude'] === null) !== ($coordinates['longitude'] === null))) {
                $validator->errors()->add('latitude', 'Set or clear latitude and longitude together.');
            }
        }];
    }
}
