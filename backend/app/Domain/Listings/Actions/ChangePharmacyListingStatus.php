<?php

namespace App\Domain\Listings\Actions;

use App\Domain\Listings\Models\PharmacyProduct;
use App\Domain\Listings\Services\PharmacyListingAccess;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ChangePharmacyListingStatus
{
    public function __construct(private PharmacyListingAccess $listingAccess) {}

    public function change(User $user, ?string $selectedPharmacyId, int|string $listingId, string $status): PharmacyProduct
    {
        $pharmacy = $this->listingAccess->resolveEligible($user, $selectedPharmacyId);
        $listing = $this->listingAccess->listing($pharmacy, $listingId);

        return DB::transaction(function () use ($listing, $status) {
            $locked = PharmacyProduct::query()->lockForUpdate()->findOrFail($listing->id);
            $locked->listing_status = $status;
            $locked->save();

            return $locked->load('catalogProduct');
        });
    }
}
