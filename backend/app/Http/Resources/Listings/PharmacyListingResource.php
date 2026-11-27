<?php

namespace App\Http\Resources\Listings;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PharmacyListingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pharmacy_id' => $this->pharmacy_id,
            'catalog_product_id' => $this->catalog_product_id,
            'price' => $this->price,
            'local_name' => $this->local_name,
            'local_sku' => $this->local_sku,
            'listing_status' => $this->listing_status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'catalog_product' => $this->whenLoaded('catalogProduct', fn () => [
                'id' => $this->catalogProduct->id,
                'name' => $this->catalogProduct->name,
                'product_type' => $this->catalogProduct->product_type,
                'status' => $this->catalogProduct->status,
            ]),
        ];
    }
}
