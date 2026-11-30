<?php

namespace App\Http\Resources\Orders;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PickupOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pharmacy_name' => $this->pharmacy_name,
            'status' => $this->currentStatus(),
            'total_minor' => $this->total_minor,
            'currency' => 'EGP',
            'created_at' => $this->created_at->toISOString(),
            'history' => $this->statusHistory(),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => $item->only([
                'catalog_product_id', 'product_name', 'package_label', 'unit_price_minor', 'quantity',
            ]))),
        ];
    }
}
