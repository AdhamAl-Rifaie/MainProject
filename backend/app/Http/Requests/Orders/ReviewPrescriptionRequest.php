<?php

namespace App\Http\Requests\Orders;

use Illuminate\Foundation\Http\FormRequest;

class ReviewPrescriptionRequest extends FormRequest
{
    public function rules(): array
    {
        return ['review' => ['required', 'string', 'max:2000']];
    }
}
