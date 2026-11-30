<?php

namespace App\Http\Resources\Search;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicPharmacyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'city' => $this->city,
            'image_url' => $this->photo_path ? route('api.v1.pharmacies.photo', $this->id) : null,
            'distance_km' => $this->whenHas('distance_km', fn ($distance) => round((float) $distance, 3)),
            'active_offers_count' => $this->whenHas('active_offers_count', fn ($count) => (int) $count),
        ];
    }
}
