<?php

namespace App\Http\Requests\Listings;

use App\Domain\Catalog\Models\CatalogProduct;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePharmacyListingRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'catalog_product_id' => ['required_without:medicine', 'prohibits:medicine', 'integer', 'min:1', 'exists:catalog_products,id'],
            'medicine' => ['required_without:catalog_product_id', 'array:name,category_id,manufacturer'],
            'medicine.name' => ['required_with:medicine', 'string', 'max:255'],
            'medicine.category_id' => [
                'required_with:medicine', 'bail', 'integer', 'min:1', 'max:'.PHP_INT_MAX,
                Rule::exists('categories', 'id')->where('product_type', CatalogProduct::MEDICINE),
            ],
            'medicine.manufacturer' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'local_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'local_sku' => ['sometimes', 'nullable', 'string', 'max:255'],
            'listing_status' => ['missing'],
        ];
    }
}
