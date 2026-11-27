<?php

namespace App\Http\Requests\Listings;

use App\Domain\Listings\Models\PharmacyProduct;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangePharmacyListingStatusRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'listing_status' => ['required', 'string', Rule::in(PharmacyProduct::STATUSES)],
        ];
    }
}
