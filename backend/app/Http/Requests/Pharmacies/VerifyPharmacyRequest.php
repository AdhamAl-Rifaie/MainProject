<?php

namespace App\Http\Requests\Pharmacies;

class VerifyPharmacyRequest extends ReviewPharmacyRequest
{
    public function rules(): array
    {
        return parent::rules() + ['license_id' => ['sometimes', 'required', 'integer', 'min:1', 'max:'.PHP_INT_MAX]];
    }
}
