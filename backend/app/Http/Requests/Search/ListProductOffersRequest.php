<?php

namespace App\Http\Requests\Search;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListProductOffersRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'required', 'integer', 'min:1', 'max:2147483647'],
            'per_page' => ['sometimes', 'required', 'integer', 'min:1', 'max:50'],
            'sort' => ['sometimes', 'required', Rule::in(['price', 'distance'])],
            'latitude' => ['required_with:longitude', 'required_if:sort,distance', 'numeric', 'between:-90,90'],
            'longitude' => ['required_with:latitude', 'required_if:sort,distance', 'numeric', 'between:-180,180'],
        ];
    }
}
