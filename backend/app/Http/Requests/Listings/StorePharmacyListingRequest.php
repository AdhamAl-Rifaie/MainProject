<?php

namespace App\Http\Requests\Listings;

use Illuminate\Foundation\Http\FormRequest;

class StorePharmacyListingRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'catalog_product_id' => ['required', 'integer', 'min:1', 'exists:catalog_products,id'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'local_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'local_sku' => ['sometimes', 'nullable', 'string', 'max:255'],
            'listing_status' => ['missing'],
        ];
    }
}
