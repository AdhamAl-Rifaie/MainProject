<?php

namespace App\Http\Requests\Identity;

class ResetAccountPasswordRequest extends AccountEmailRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'token' => ['required', 'string', 'max:128'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ];
    }
}
