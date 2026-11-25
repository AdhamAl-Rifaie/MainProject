<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return Arr::only($this->resource->toArray(), [
            'id',
            'pharmacy_id',
            'name',
            'description',
            'price',
            'quantity',
            'image',
            'created_at',
            'updated_at',
        ]);
    }
}
