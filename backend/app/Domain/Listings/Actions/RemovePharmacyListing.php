<?php

namespace App\Domain\Listings\Actions;

use App\Domain\Listings\Services\PharmacyListingAccess;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RemovePharmacyListing
{
    public function __construct(private PharmacyListingAccess $listingAccess) {}

    public function remove(User $user, ?string $selectedPharmacyId, int|string $listingId): bool
    {
        $pharmacy = $this->listingAccess->resolveEligible($user, $selectedPharmacyId);
        $listing = $this->listingAccess->listing($pharmacy, $listingId);

        return DB::transaction(fn () => $listing->delete());
    }
}
