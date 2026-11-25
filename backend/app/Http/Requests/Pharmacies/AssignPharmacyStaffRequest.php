<?php

namespace App\Http\Requests\Pharmacies;

use App\Models\Pharmacy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignPharmacyStaffRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'min:1', 'max:'.PHP_INT_MAX, 'exists:users,id'],
            'role' => ['required', Rule::in(Pharmacy::MEMBERSHIP_ROLES)],
        ];
    }
}
