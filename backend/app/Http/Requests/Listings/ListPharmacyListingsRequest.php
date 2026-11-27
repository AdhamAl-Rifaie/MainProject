<?php

namespace App\Http\Requests\Listings;

use Illuminate\Foundation\Http\FormRequest;

class ListPharmacyListingsRequest extends FormRequest
{
    public function perPage(): int
    {
        return (int) $this->validated('per_page', 15);
    }

    public function rules(): array
    {
        return [
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
