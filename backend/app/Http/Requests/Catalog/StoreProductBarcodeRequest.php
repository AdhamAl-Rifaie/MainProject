<?php

namespace App\Http\Requests\Catalog;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductBarcodeRequest extends FormRequest
{
    public function rules(): array
    {
        return self::identifierRules();
    }

    public static function identifierRules(): array
    {
        return [
            'barcode' => ['bail', 'required', 'string', 'regex:/\A[0-9]{1,64}\z/'],
            'verification_source' => ['required', 'string', 'max:255'],
        ];
    }
}
