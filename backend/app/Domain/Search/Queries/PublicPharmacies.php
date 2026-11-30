<?php

namespace App\Domain\Search\Queries;

use App\Domain\Listings\Models\PharmacyProduct;
use App\Models\Pharmacy;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class PublicPharmacies
{
    public function __construct(private PharmacyDistance $distance) {}

    public function nearby(float $latitude, float $longitude): Collection
    {
        $activeOffers = fn ($listings) => $listings->where('listing_status', PharmacyProduct::ACTIVE)
            ->whereHas('catalogProduct', fn ($products) => $products->published());

        $pharmacies = Pharmacy::query()->publiclyDiscoverable()
            ->select(['id', 'name', 'address', 'city', 'photo_path'])
            ->whereNotNull('latitude')->whereNotNull('longitude')
            ->whereHas('pharmacyProducts', $activeOffers)
            ->withCount(['pharmacyProducts as active_offers_count' => $activeOffers]);
        $this->distance->select($pharmacies, 'pharmacies', $latitude, $longitude);

        return $pharmacies->orderBy('distance_km')->orderBy('id')->limit(6)->get();
    }

    public function search(?string $search, int $perPage): LengthAwarePaginator
    {
        return Pharmacy::query()->publiclyDiscoverable()
            ->when($search, fn ($query) => $query->where(fn ($matches) => $matches
                ->whereLike('name', '%'.$search.'%')
                ->orWhereLike('address', '%'.$search.'%')
                ->orWhereLike('city', '%'.$search.'%')))
            ->orderBy('name')->orderBy('id')->paginate($perPage);
    }

    public function profile(int $pharmacyId): Pharmacy
    {
        return Pharmacy::query()->publiclyDiscoverable()->findOrFail($pharmacyId);
    }

    public function products(int $pharmacyId, int $perPage): LengthAwarePaginator
    {
        return $this->profile($pharmacyId)->pharmacyProducts()
            ->where('listing_status', PharmacyProduct::ACTIVE)
            ->whereHas('catalogProduct', fn ($products) => $products->published())
            ->whereHas('pharmacy', fn ($pharmacies) => $pharmacies->publiclyDiscoverable())
            ->with('catalogProduct')
            ->orderBy('id')->paginate($perPage);
    }
}
