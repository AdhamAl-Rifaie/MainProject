<?php

namespace App\Domain\Listings\Actions;

use App\Domain\Listings\Services\PharmacyListingAccess;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListPharmacyListings
{
    public function __construct(private PharmacyListingAccess $listingAccess) {}

    public function list(User $user, ?string $selectedPharmacyId, int $perPage): LengthAwarePaginator
    {
        $pharmacy = $this->listingAccess->resolveEligible($user, $selectedPharmacyId);

        return $pharmacy->pharmacyProducts()
            ->with('catalogProduct')
            ->orderByDesc('id')
            ->paginate($perPage);
    }
}
