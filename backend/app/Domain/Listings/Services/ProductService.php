<?php

namespace App\Domain\Listings\Services;

use App\Domain\Pharmacies\Services\PharmacyAccess;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ProductService
{
    private const ROLES = [User::ROLE_OWNER, User::ROLE_STAFF];

    public function __construct(private PharmacyAccess $access) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data, User $user, ?string $selectedId = null): Product
    {
        return $this->access->resolve($user, $selectedId, self::ROLES)->products()->create($data);
    }

    /**
     * @return Collection<int, Product>
     */
    public function index(User $user, ?string $selectedId = null): Collection
    {
        return $this->productsFor($user, $selectedId)->get();
    }

    public function show(int|string $id, User $user, ?string $selectedId = null): ?Product
    {
        $products = $this->productsFor($user, $selectedId);
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $id === false ? null : $products->whereKey($id)->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(array $data, int|string $id, User $user, ?string $selectedId = null): ?Product
    {
        $product = $this->show($id, $user, $selectedId);

        if (! $product) {
            return null;
        }

        $product->update($data);

        return $product;
    }

    public function destroy(int|string $id, User $user, ?string $selectedId = null): bool
    {
        $product = $this->show($id, $user, $selectedId);

        if (! $product) {
            return false;
        }

        $product->delete();

        return true;
    }

    /**
     * @return Builder<Product>
     */
    private function productsFor(User $user, ?string $selectedId): Builder
    {
        $pharmacy = $this->access->resolve($user, $selectedId, self::ROLES);

        return Product::query()->where('pharmacy_id', $pharmacy->getKey());
    }
}
