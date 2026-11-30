<?php

namespace App\Http\Resources\Catalog;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LocalCatalogResultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        if ($this->is_imported) {
            return [
                'source' => 'imported',
                'product' => StagedMedicineResource::make($this->resource),
            ];
        }

        return [
            'source' => 'published',
            'product' => [
                'id' => $this->id,
                'name' => $this->name,
                'manufacturer' => $this->company,
                'product_type' => $this->product_type,
                'package_quantity' => $this->package_quantity,
                'package_unit' => $this->package_unit,
                'description' => $this->description,
            ],
        ];
    }
}
