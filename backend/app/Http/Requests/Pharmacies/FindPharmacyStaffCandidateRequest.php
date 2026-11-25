<?php

namespace App\Http\Requests\Pharmacies;

use Illuminate\Foundation\Http\FormRequest;

class FindPharmacyStaffCandidateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['nullable', 'email', 'max:255'],
        ];
    }
}
