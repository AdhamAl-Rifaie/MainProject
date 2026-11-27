<?php

namespace App\Domain\Listings\Actions;

use App\Domain\Listings\Models\PharmacyProduct;
use App\Domain\Listings\Services\PharmacyListingAccess;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdatePharmacyListing
{
    public function __construct(private PharmacyListingAccess $listingAccess) {}

    /**
     * @param  array<string, mixed>  $changes
     */
    public function update(User $user, ?string $selectedPharmacyId, int|string $listingId, array $changes): PharmacyProduct
    {
        $pharmacy = $this->listingAccess->resolveEligible($user, $selectedPharmacyId);
        $listing = $this->listingAccess->listing($pharmacy, $listingId);

        return DB::transaction(function () use ($listing, $changes) {
            $locked = PharmacyProduct::query()->lockForUpdate()->findOrFail($listing->id);
            $locked->update($changes);

            return $locked->load('catalogProduct');
        });
    }
}
