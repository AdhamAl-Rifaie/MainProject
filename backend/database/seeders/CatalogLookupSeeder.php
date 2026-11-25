<?php

namespace Database\Seeders;

use App\Domain\Catalog\Models\CatalogProduct;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\DosageForm;
use Illuminate\Database\Seeder;

class CatalogLookupSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            CatalogProduct::MEDICINE => ['General medicines'],
            CatalogProduct::COSMETIC => ['Hair Care', 'Skin Care'],
            CatalogProduct::SUPPLEMENT => ['General supplements'],
        ];

        foreach ($categories as $productType => $names) {
            foreach ($names as $name) {
                Category::firstOrCreate(['name' => $name, 'product_type' => $productType]);
            }
        }

        foreach (['Tablet', 'Capsule', 'Syrup', 'Suspension'] as $name) {
            DosageForm::firstOrCreate(['name' => $name]);
        }
    }
}
