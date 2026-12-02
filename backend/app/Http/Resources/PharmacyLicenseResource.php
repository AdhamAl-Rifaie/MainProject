<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PharmacyLicenseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'status' => $this->status,
            'review_note' => $this->review_note,
            'submitted_at' => $this->created_at,
            'reviewed_at' => $this->reviewed_at,
        ];
    }
}
