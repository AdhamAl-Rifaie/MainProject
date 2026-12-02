<?php

namespace App\Http\Requests\Orders;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class StorePrescriptionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'pharmacy_id' => ['required', 'integer', 'min:1', 'max:'.PHP_INT_MAX],
            'submission_key' => ['required', 'string', 'alpha_dash:ascii', 'max:64'],
            'image' => ['required', 'image', File::types(['jpg', 'jpeg', 'png'])->max('2mb'), 'dimensions:max_width=6000,max_height=6000'],
        ];
    }
}
