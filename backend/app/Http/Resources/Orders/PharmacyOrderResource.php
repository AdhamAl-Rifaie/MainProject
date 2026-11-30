<?php

namespace App\Http\Resources\Orders;

use App\Domain\Orders\Models\Order;
use Illuminate\Http\Request;

class PharmacyOrderResource extends PickupOrderResource
{
    public function toArray(Request $request): array
    {
        return parent::toArray($request) + [
            'next_statuses' => app()->environment('local', 'testing')
                ? (Order::TRANSITIONS[$this->currentStatus()] ?? [])
                : [],
        ];
    }
}
