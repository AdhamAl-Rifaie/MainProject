<?php

namespace App\Domain\Listings\Actions;

use App\Domain\Catalog\Models\CatalogProduct;
use App\Domain\Listings\Models\PharmacyProduct;
use App\Domain\Listings\Services\PharmacyListingAccess;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChangePharmacyListingStatus
{
    public function __construct(private PharmacyListingAccess $listingAccess) {}

    public function change(User $user, ?string $selectedPharmacyId, int|string $listingId, string $status): PharmacyProduct
    {
        $pharmacy = $this->listingAccess->resolveEligible($user, $selectedPharmacyId);
        $listing = $this->listingAccess->listing($pharmacy, $listingId);

        return DB::transaction(function () use ($listing, $status) {
            $locked = PharmacyProduct::query()->with('catalogProduct')->lockForUpdate()->findOrFail($listing->id);
            $product = $locked->catalogProduct;
            if ($status === PharmacyProduct::ACTIVE
                && ($product->status !== CatalogProduct::PUBLISHED || $product->first_published_at === null)) {
                throw ValidationException::withMessages([
                    'listing_status' => 'The medicine must be published before the listing can be activated.',
                ]);
            }

            $locked->listing_status = $status;
            $locked->save();

            return $locked;
        });
    }
}
