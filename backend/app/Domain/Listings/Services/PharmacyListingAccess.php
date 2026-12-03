<?php

namespace App\Domain\Listings\Services;

use App\Domain\Listings\Models\PharmacyProduct;
use App\Domain\Pharmacies\Services\PharmacyAccess;
use App\Domain\Pharmacies\Services\PharmacyEligibility;
use App\Models\Pharmacy;
use App\Models\User;

class PharmacyListingAccess
{
    public function __construct(
        private PharmacyAccess $access,
        private PharmacyEligibility $eligibility,
    ) {}

    public function resolveEligible(User $user, ?string $selectedPharmacyId): Pharmacy
    {
        $pharmacy = $this->access->resolveForOperations($user, $selectedPharmacyId);

        abort_if(
            ! $this->eligibility->isPubliclyDiscoverable($pharmacy),
            403,
            'This pharmacy is not eligible for listings.',
        );

        return $pharmacy;
    }

    public function resolveForRead(User $user, ?string $selectedPharmacyId): Pharmacy
    {
        return $user->isDeveloper()
            ? $this->access->resolveForOperations($user, $selectedPharmacyId, activeOnly: false)
            : $this->resolveEligible($user, $selectedPharmacyId);
    }

    public function listing(Pharmacy $pharmacy, int|string $listingId): PharmacyProduct
    {
        $listingId = filter_var($listingId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($listingId === false, 404, 'Listing not found.');

        $listing = $pharmacy->pharmacyProducts()
            ->with('catalogProduct')
            ->find($listingId);

        abort_if($listing === null, 404, 'Listing not found.');

        return $listing;
    }
}
