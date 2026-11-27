<?php

namespace App\Domain\Listings\Actions;

use App\Domain\Listings\Models\PharmacyProduct;
use App\Domain\Listings\Services\PharmacyListingAccess;
use App\Models\User;

class ShowPharmacyListing
{
    public function __construct(private PharmacyListingAccess $listingAccess) {}

    public function show(User $user, ?string $selectedPharmacyId, int|string $listingId): PharmacyProduct
    {
        $pharmacy = $this->listingAccess->resolveEligible($user, $selectedPharmacyId);

        return $this->listingAccess->listing($pharmacy, $listingId);
    }
}
