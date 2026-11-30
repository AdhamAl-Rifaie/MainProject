<?php

namespace App\Domain\Search\Queries;

use App\Domain\Catalog\Models\CatalogProduct;
use App\Domain\Listings\Models\PharmacyProduct;
use App\Models\Pharmacy;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ProductOffers
{
    public function __construct(private PharmacyDistance $distance) {}

    public function forProduct(int $productId, array $filters): LengthAwarePaginator
    {
        abort_unless(
            CatalogProduct::query()->published()->whereKey($productId)->exists(),
            404,
            'Catalog product not found.',
        );

        $pharmacies = Pharmacy::query()->publiclyDiscoverable()
            ->select(['id', 'name', 'address', 'city', 'photo_path', 'latitude', 'longitude']);

        $offers = PharmacyProduct::query()
            ->joinSub($pharmacies, 'public_pharmacies', 'public_pharmacies.id', '=', 'pharmacy_products.pharmacy_id')
            ->where('pharmacy_products.catalog_product_id', $productId)
            ->where('pharmacy_products.listing_status', PharmacyProduct::ACTIVE)
            ->whereHas('catalogProduct', fn (Builder $products) => $products->published())
            ->select([
                'pharmacy_products.id',
                'pharmacy_products.catalog_product_id',
                'pharmacy_products.pharmacy_id',
                'pharmacy_products.price',
                'public_pharmacies.name as pharmacy_name',
                'public_pharmacies.address as pharmacy_address',
                'public_pharmacies.city as pharmacy_city',
                'public_pharmacies.photo_path as pharmacy_photo_path',
            ]);

        if (isset($filters['latitude'], $filters['longitude'])) {
            $this->distance->select($offers, 'public_pharmacies', (float) $filters['latitude'], (float) $filters['longitude']);
        } else {
            $offers->selectRaw('NULL as distance_km');
        }

        if (($filters['sort'] ?? 'price') === 'distance') {
            $offers->orderByRaw('CASE WHEN public_pharmacies.latitude IS NULL OR public_pharmacies.longitude IS NULL THEN 1 ELSE 0 END')
                ->orderBy('distance_km');
        }

        return $offers->orderBy('pharmacy_products.price')
            ->orderBy('pharmacy_products.id')
            ->paginate((int) ($filters['per_page'] ?? 20));
    }
}
