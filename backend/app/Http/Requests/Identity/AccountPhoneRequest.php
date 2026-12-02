<?php

namespace App\Http\Requests\Identity;

use Illuminate\Foundation\Http\FormRequest;

class AccountPhoneRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $phone = $this->input('phone');
        if (is_string($phone)) {
            $phone = trim(strtr($phone, array_combine(
                preg_split('//u', '٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY),
                range(0, 9),
            )));
            $this->merge(['phone' => str_starts_with($phone, '0') ? '+2'.$phone : $phone]);
        }
    }

    public function rules(): array
    {
        return ['phone' => ['required', 'string', 'regex:/\A\+201[0125][0-9]{8}\z/'], 'password' => ['required', 'string']];
    }
}
