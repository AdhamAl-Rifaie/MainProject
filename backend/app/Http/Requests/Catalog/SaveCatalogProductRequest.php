<?php

namespace App\Http\Requests\Catalog;

use App\Domain\Catalog\Models\CatalogProduct;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCatalogProductRequest extends FormRequest
{
    public function rules(): array
    {
        $product = $this->route('catalogProduct');
        $required = $product === null ? ['required'] : ['sometimes', 'required'];
        $productType = $this->input('product_type', $product?->product_type);
        $barcodeRules = StoreProductBarcodeRequest::identifierRules();

        return [
            'name' => [...$required, 'string', 'max:255'],
            'product_type' => [...$required, Rule::in(CatalogProduct::TYPES)],
            'category_id' => [
                ...$required, 'bail', 'integer', 'min:1', 'max:'.PHP_INT_MAX,
                Rule::exists('categories', 'id')->where('product_type', is_string($productType) ? $productType : null),
            ],
            'dosage_form_id' => ['nullable', 'bail', 'integer', 'min:1', 'max:'.PHP_INT_MAX, 'exists:dosage_forms,id'],
            'brand' => ['nullable', 'string', 'max:255'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'strengths' => ['nullable', 'array', 'list', 'max:50'],
            'strengths.*' => ['required', 'array:ingredient,value,unit,denominator_value,denominator_unit'],
            'strengths.*.ingredient' => ['required', 'string', 'max:255'],
            'strengths.*.value' => ['required', 'numeric', 'gt:0', 'decimal:0,9'],
            'strengths.*.unit' => ['required', 'string', 'max:32'],
            'strengths.*.denominator_value' => ['nullable', 'required_with:strengths.*.denominator_unit', 'numeric', 'gt:0', 'decimal:0,9'],
            'strengths.*.denominator_unit' => ['nullable', 'required_with:strengths.*.denominator_value', 'string', 'max:32'],
            'administration_route' => ['nullable', 'string', 'max:255'],
            'release_type' => ['nullable', 'string', 'max:255'],
            'package_quantity' => ['nullable', 'numeric', 'gt:0', 'decimal:0,6', 'max:99999999.999999'],
            'package_unit' => ['nullable', 'string', 'max:64'],
            'shade' => ['nullable', 'string', 'max:255'],
            'spf' => ['nullable', 'integer', 'min:0', 'max:32767'],
            'description' => ['nullable', 'string', 'max:10000'],
            'status' => ['sometimes', 'required', Rule::in([CatalogProduct::DRAFT, CatalogProduct::PUBLISHED])],
            'barcodes' => $product === null ? ['sometimes', 'array', 'list', 'max:20'] : ['prohibited'],
            'barcodes.*' => ['required', 'array:barcode,verification_source'],
            'barcodes.*.barcode' => [...$barcodeRules['barcode'], 'distinct:strict'],
            'barcodes.*.verification_source' => $barcodeRules['verification_source'],
        ];
    }
}
