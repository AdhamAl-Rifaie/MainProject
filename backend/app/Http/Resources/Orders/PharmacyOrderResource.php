<?php

namespace App\Http\Resources\Orders;

use App\Domain\Orders\Models\Order;
use Illuminate\Http\Request;

class PharmacyOrderResource extends PickupOrderResource
{
    public function __construct(Order $order, private readonly bool $canAdvance)
    {
        parent::__construct($order);
    }

    public function toArray(Request $request): array
    {
        return parent::toArray($request) + [
            'customer' => $this->whenLoaded('customer', fn ($customer) => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'phone' => $customer->verified_phone,
            ]),
            'next_statuses' => $this->canAdvance && app()->environment('local', 'testing')
                ? (Order::TRANSITIONS[$this->currentStatus()] ?? [])
                : [],
        ];
    }
}
