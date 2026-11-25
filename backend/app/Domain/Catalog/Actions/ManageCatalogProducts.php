<?php

namespace App\Domain\Catalog\Actions;

use App\Domain\Catalog\Models\CatalogProduct;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\ProductBarcode;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ManageCatalogProducts
{
    public function create(User $actor, array $attributes, array $barcodes): CatalogProduct
    {
        Gate::forUser($actor)->authorize('write-catalog');

        try {
            return DB::transaction(function () use ($actor, $attributes, $barcodes) {
                $product = new CatalogProduct($attributes);
                $this->saveVariant($product);

                $product->barcodes()->createMany(array_map(
                    fn (array $identifier) => $this->barcodeAttributes($actor, $identifier),
                    $barcodes,
                ));

                return $product->load('barcodes');
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['barcodes' => 'A barcode is already registered to a catalog variant.']);
        }
    }

    public function update(User $actor, CatalogProduct $product, array $changes): CatalogProduct
    {
        Gate::forUser($actor)->authorize('write-catalog');

        return DB::transaction(function () use ($product, $changes) {
            $variant = CatalogProduct::lockForUpdate()->findOrFail($product->id);
            $variant->fill($changes);

            if ($variant->first_published_at !== null && $variant->isDirty(CatalogProduct::IDENTITY_FIELDS)) {
                throw ValidationException::withMessages(['identity' => 'Create a new variant to change a previously published identity.']);
            }

            $this->saveVariant($variant);

            return $variant->load('barcodes');
        });
    }

    public function addBarcode(User $actor, CatalogProduct $product, array $identifier): ProductBarcode
    {
        Gate::forUser($actor)->authorize('write-catalog');

        try {
            return DB::transaction(
                fn () => $product->barcodes()->create($this->barcodeAttributes($actor, $identifier)),
            );
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['barcode' => 'This barcode is already registered to a catalog variant.']);
        }
    }

    private function saveVariant(CatalogProduct $product): void
    {
        if (! Category::whereKey($product->category_id)->where('product_type', $product->product_type)->exists()) {
            throw ValidationException::withMessages(['category_id' => 'Select a category of the same product type.']);
        }

        if ($product->status === CatalogProduct::PUBLISHED) {
            $this->validatePublication($product);
            $product->first_published_at ??= now();
        }

        $product->save();
    }

    private function validatePublication(CatalogProduct $product): void
    {
        $errors = [];
        $isMedicine = $product->product_type === CatalogProduct::MEDICINE;

        if ($product->package_quantity === null || $product->package_unit === null) {
            $errors['package_quantity'] = 'Specify the package quantity and unit before publishing.';
        }

        if ($isMedicine && $product->dosage_form_id === null) {
            $errors['dosage_form_id'] = 'Specify the dosage form before publishing a medicine.';
        }

        if ($isMedicine && empty($product->strengths)) {
            $errors['strengths'] = 'Specify the ingredient strengths before publishing a medicine.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function barcodeAttributes(User $actor, array $identifier): array
    {
        return [
            'barcode' => $identifier['barcode'],
            'verification_source' => $identifier['verification_source'],
            'verified_by' => $actor->id,
        ];
    }
}
