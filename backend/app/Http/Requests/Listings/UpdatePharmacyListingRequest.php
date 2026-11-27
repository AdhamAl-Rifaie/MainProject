<?php

namespace App\Http\Requests\Listings;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePharmacyListingRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'price' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'local_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'local_sku' => ['sometimes', 'nullable', 'string', 'max:255'],
            'catalog_product_id' => ['missing'],
            'listing_status' => ['missing'],
            'pharmacy_id' => ['missing'],
        ];
    }
}
