<?php

namespace App\Http\Requests\Identity;

use Illuminate\Foundation\Http\FormRequest;

class VerifyPhoneCodeRequest extends FormRequest
{
    public function rules(): array
    {
        return ['code' => ['required', 'string', 'regex:/\A[0-9]{4,10}\z/']];
    }
}
