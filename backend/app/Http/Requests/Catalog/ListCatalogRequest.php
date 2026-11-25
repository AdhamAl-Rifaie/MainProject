<?php

namespace App\Http\Requests\Catalog;

use App\Domain\Catalog\Models\CatalogProduct;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListCatalogRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'required', 'integer', 'min:1', 'max:2147483647'],
            'per_page' => ['sometimes', 'required', 'integer', 'min:1', 'max:100'],
            'product_type' => ['sometimes', 'required', Rule::in(CatalogProduct::TYPES)],
            'category_id' => ['sometimes', 'required', 'integer', 'min:1', 'max:'.PHP_INT_MAX],
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }

    public function perPage(): int
    {
        return (int) $this->validated('per_page', 20);
    }
}
