<?php

namespace Database\Factories;

use App\Domain\Catalog\Models\CatalogProduct;
use App\Domain\Catalog\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CatalogProduct> */
class CatalogProductFactory extends Factory
{
    protected $model = CatalogProduct::class;

    public function definition(): array
    {
        return [
            'name' => 'Synthetic catalog fixture '.fake()->unique()->numerify('######'),
            'product_type' => CatalogProduct::COSMETIC,
            'category_id' => fn () => Category::firstOrCreate([
                'name' => 'Synthetic cosmetics',
                'product_type' => CatalogProduct::COSMETIC,
            ])->id,
            'package_quantity' => 1,
            'package_unit' => 'unit',
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => [
            'status' => CatalogProduct::PUBLISHED,
            'first_published_at' => now(),
        ]);
    }
}
