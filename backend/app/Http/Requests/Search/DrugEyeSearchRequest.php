<?php

namespace App\Http\Requests\Search;

use Illuminate\Foundation\Http\FormRequest;

class DrugEyeSearchRequest extends FormRequest
{
    public function rules(): array
    {
        return ['q' => ['required', 'string', 'min:2', 'max:100']];
    }
}
