<?php

namespace App\Http\Resources\Catalog;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CatalogProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'product_type' => $this->product_type,
            'category_id' => $this->category_id,
            'dosage_form_id' => $this->dosage_form_id,
            'brand' => $this->brand,
            'manufacturer' => $this->manufacturer,
            'strengths' => $this->strengths,
            'administration_route' => $this->administration_route,
            'release_type' => $this->release_type,
            'package_quantity' => $this->package_quantity,
            'package_unit' => $this->package_unit,
            'shade' => $this->shade,
            'spf' => $this->spf,
            'description' => $this->description,
            'status' => $this->status,
            'barcodes' => $this->whenLoaded('barcodes', fn () => $this->barcodes->pluck('barcode')->values()),
        ];
    }
}
