<?php

namespace App\Http\Requests\Pharmacies;

use App\Models\Pharmacy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListAdminPharmaciesRequest extends FormRequest
{
    public function rules(): array
    {
        return ['status' => ['sometimes', 'required', Rule::in([Pharmacy::PENDING, Pharmacy::ACTIVE, Pharmacy::SUSPENDED])]];
    }
}
