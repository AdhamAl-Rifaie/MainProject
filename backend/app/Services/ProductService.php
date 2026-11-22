<?php

namespace App\Services;

use App\Models\Pharmacy;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ProductService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data, User $user): ?Product
    {
        if ($user->isDeveloper()) {
            $pharmacy = Pharmacy::query()->findOrFail($data['pharmacy_id']);
            unset($data['pharmacy_id']);

            return $pharmacy->products()->create($data);
        }

        $pharmacy = $user->pharmacy;

        if (! $pharmacy) {
            return null;
        }

        return $pharmacy->products()->create($data);
    }

    /**
     * @return Collection<int, Product>
     */
    public function index(User $user): Collection
    {
        return $this->productsFor($user)->get();
    }

    public function show(int|string $id, User $user): ?Product
    {
        return $this->productsFor($user)->whereKey($id)->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(array $data, int|string $id, User $user): ?Product
    {
        $product = $this->show($id, $user);

        if (! $product) {
            return null;
        }

        $product->update($data);

        return $product;
    }

    public function destroy(int|string $id, User $user): bool
    {
        $product = $this->show($id, $user);

        if (! $product) {
            return false;
        }

        $product->delete();

        return true;
    }

    /**
     * @return Builder<Product>
     */
    private function productsFor(User $user): Builder
    {
        $products = Product::query();

        if (! $user->isDeveloper()) {
            $products->where('pharmacy_id', $user->pharmacy_id);
        }

        return $products;
    }
}
