<?php

namespace App\Http\Resources\Search;

use App\Http\Resources\Catalog\CatalogProductResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PharmacyProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'price' => $this->price,
            'product' => CatalogProductResource::make($this->catalogProduct),
        ];
    }
}
