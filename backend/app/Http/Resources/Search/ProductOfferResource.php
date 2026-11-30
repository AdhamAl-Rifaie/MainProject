<?php

namespace App\Http\Resources\Search;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductOfferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'catalog_product_id' => $this->catalog_product_id,
            'price' => $this->price,
            'currency' => 'EGP',
            'distance_km' => $this->distance_km === null ? null : round((float) $this->distance_km, 3),
            'pharmacy' => [
                'id' => $this->pharmacy_id,
                'name' => $this->pharmacy_name,
                'address' => $this->pharmacy_address,
                'city' => $this->pharmacy_city,
                'image_url' => $this->pharmacy_photo_path
                    ? route('api.v1.pharmacies.photo', $this->pharmacy_id)
                    : null,
            ],
        ];
    }
}
