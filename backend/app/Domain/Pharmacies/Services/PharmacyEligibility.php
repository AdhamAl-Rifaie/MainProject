<?php

namespace App\Domain\Pharmacies\Services;

use App\Models\Pharmacy;
use DateTimeInterface;

class PharmacyEligibility
{
    public function __construct(private WeeklyPharmacyHours $hours) {}

    public function isVerified(Pharmacy $pharmacy): bool
    {
        return $pharmacy->platform_verified_at !== null;
    }

    public function isPubliclyDiscoverable(Pharmacy $pharmacy): bool
    {
        return ! $pharmacy->trashed() && $pharmacy->status === Pharmacy::ACTIVE && $this->isVerified($pharmacy);
    }

    public function canReceiveNewRequests(Pharmacy $pharmacy, DateTimeInterface $instant): bool
    {
        return $this->isPubliclyDiscoverable($pharmacy)
            && $pharmacy->accepting_requests
            && $this->hours->isOpen($pharmacy->operating_hours ?? [], $instant);
    }
}
