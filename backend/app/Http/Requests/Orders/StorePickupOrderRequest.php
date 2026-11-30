<?php

namespace App\Http\Requests\Orders;

use Illuminate\Foundation\Http\FormRequest;

class StorePickupOrderRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'pharmacy_id' => ['required', 'integer', 'min:1'],
            'checkout_key' => ['required', 'uuid'],
            'items' => ['required', 'array', 'list', 'min:1', 'max:30'],
            'items.*' => ['required', 'array:listing_id,quantity,unit_price_minor'],
            'items.*.listing_id' => ['required', 'integer', 'min:1', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'between:1,99'],
            'items.*.unit_price_minor' => ['required', 'integer', 'between:0,9999999999'],
        ];
    }
}
