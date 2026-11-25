<?php

namespace App\Http\Resources;

use App\Domain\Pharmacies\Services\PharmacyEligibility;
use App\Domain\Pharmacies\Services\WeeklyPharmacyHours;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PharmacyOperationsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $eligibility = app(PharmacyEligibility::class);

        return [
            'pharmacy_id' => $this->id,
            'timezone' => WeeklyPharmacyHours::TIMEZONE,
            'operating_hours' => $this->operating_hours ?? [],
            'accepting_requests' => (bool) $this->accepting_requests,
            'delivery_enabled' => (bool) $this->delivery_enabled,
            'can_receive_new_requests' => $eligibility->canReceiveNewRequests($this->resource, now()),
        ];
    }
}
