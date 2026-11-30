<?php

namespace App\Domain\Listings\Actions;

use App\Domain\Catalog\Models\CatalogProduct;
use App\Domain\Listings\Models\PharmacyProduct;
use App\Domain\Listings\Services\PharmacyListingAccess;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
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
        if (isset($attributes['medicine'])) {
            return $this->createDraftListing($pharmacy, $attributes['medicine'], Arr::except($attributes, 'medicine'));
        }

        $catalogProduct = CatalogProduct::query()
            ->whereKey($attributes['catalog_product_id'])
            ->published()
            ->first();

        abort_if($catalogProduct === null, 422, 'The catalog variant must be published before it can be listed.');

        try {
            return DB::transaction(
                fn () => $this->saveListing($pharmacy, $catalogProduct, $attributes, PharmacyProduct::ACTIVE),
            );
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'catalog_product_id' => 'This catalog variant is already listed by the selected pharmacy.',
            ]);
        }
    }

    private function createDraftListing(Pharmacy $pharmacy, array $medicine, array $attributes): PharmacyProduct
    {
        return DB::transaction(function () use ($pharmacy, $medicine, $attributes) {
            // Serialize draft creation for the same pharmacy, including retries.
            $lockedPharmacy = Pharmacy::query()->lockForUpdate()->findOrFail($pharmacy->id);
            $identity = [
                'name' => $medicine['name'],
                'category_id' => $medicine['category_id'],
                'manufacturer' => $medicine['manufacturer'] ?? null,
                'product_type' => CatalogProduct::MEDICINE,
            ];
            $alreadyListed = $lockedPharmacy->pharmacyProducts()->whereHas(
                'catalogProduct',
                fn ($query) => $query->where($identity)->whereNull('first_published_at'),
            )->exists();

            if ($alreadyListed) {
                throw ValidationException::withMessages([
                    'medicine.name' => 'هذا الدواء محفوظ بالفعل في صيدليتك. يمكنك تعديل عرضه من القائمة.',
                ]);
            }

            $draft = CatalogProduct::create($identity);

            return $this->saveListing($lockedPharmacy, $draft, $attributes, PharmacyProduct::INACTIVE);
        }, 3);
    }

    private function saveListing(
        Pharmacy $pharmacy,
        CatalogProduct $product,
        array $attributes,
        string $status,
    ): PharmacyProduct {
        $listing = new PharmacyProduct($attributes);
        $listing->pharmacy()->associate($pharmacy);
        $listing->catalogProduct()->associate($product);
        $listing->listing_status = $status;
        $listing->save();

        return $listing;
    }
}
