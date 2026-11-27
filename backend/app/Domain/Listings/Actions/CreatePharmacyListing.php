<?php

namespace App\Domain\Listings\Actions;

use App\Domain\Catalog\Models\CatalogProduct;
use App\Domain\Listings\Models\PharmacyProduct;
use App\Domain\Listings\Services\PharmacyListingAccess;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreatePharmacyListing
{
    public function __construct(private PharmacyListingAccess $listingAccess) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(User $user, ?string $selectedPharmacyId, array $attributes): PharmacyProduct
    {
        $pharmacy = $this->listingAccess->resolveEligible($user, $selectedPharmacyId);
        $catalogProduct = CatalogProduct::query()
            ->whereKey($attributes['catalog_product_id'])
            ->where('status', CatalogProduct::PUBLISHED)
            ->whereNotNull('first_published_at')
            ->first();

        abort_if($catalogProduct === null, 422, 'The catalog variant must be published before it can be listed.');

        try {
            return DB::transaction(function () use ($pharmacy, $attributes) {
                $listing = new PharmacyProduct($attributes);
                $listing->pharmacy()->associate($pharmacy);
                $listing->listing_status = PharmacyProduct::ACTIVE;
                $listing->save();

                return $listing->load('catalogProduct');
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'catalog_product_id' => 'This catalog variant is already listed by the selected pharmacy.',
            ]);
        }
    }
}
