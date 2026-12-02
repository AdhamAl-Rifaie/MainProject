<?php

namespace App\Http\Requests\Pharmacies;

use Illuminate\Foundation\Http\FormRequest;

class SubmitPharmacyLicenseRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'document' => ['required', 'file', 'mimetypes:application/pdf,image/jpeg,image/png', 'max:2048'],
            'reference' => ['nullable', 'string', 'max:120'],
        ];
    }
}
