<?php

namespace App\Http\Requests\Orders;

use App\Domain\Orders\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdvancePickupOrderRequest extends FormRequest
{
    public function rules(): array
    {
        return ['status' => ['required', Rule::in(array_merge(...array_values(Order::TRANSITIONS)))]];
    }
}
