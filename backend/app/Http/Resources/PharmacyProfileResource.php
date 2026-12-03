<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PharmacyProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'city' => $this->city,
            'governorate' => $this->governorate,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'phone' => $this->phone,
            'email' => $this->email,
            'status' => $this->status,
            'confirmed_at' => $this->confirmed_at,
            'platform_verified_at' => $this->platform_verified_at,
            'requires_license' => $this->requires_license,
            'license_status' => $this->whenLoaded('license', fn ($license) => $license->status),
        ];
    }
}
