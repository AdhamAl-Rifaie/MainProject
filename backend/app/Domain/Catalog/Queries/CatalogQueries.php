<?php

namespace App\Domain\Catalog\Queries;

use App\Domain\Catalog\Models\CatalogProduct;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\DosageForm;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class CatalogQueries
{
    public function categories(?string $productType, int $perPage): LengthAwarePaginator
    {
        return Category::query()
            ->when($productType, fn ($query) => $query->where('product_type', $productType))
            ->orderBy('name')->orderBy('id')->paginate($perPage);
    }

    public function dosageForms(int $perPage): LengthAwarePaginator
    {
        return DosageForm::orderBy('name')->orderBy('id')->paginate($perPage);
    }

    public function products(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->publishedProducts()
            ->when(isset($filters['product_type']), fn ($query) => $query->where('product_type', $filters['product_type']))
            ->when(isset($filters['category_id']), fn ($query) => $query->where('category_id', $filters['category_id']))
            ->when(isset($filters['q']), fn ($query) => $query->where(fn ($variants) => $variants
                ->whereLike('name', '%'.$filters['q'].'%')
                ->orWhereLike('manufacturer', '%'.$filters['q'].'%')))
            ->orderBy('id')->paginate($perPage);
    }

    public function product(int $productId): CatalogProduct
    {
        $product = $this->publishedProducts()->find($productId);
        abort_if($product === null, 404, 'Catalog product not found.');

        return $product;
    }

    /** @return Builder<CatalogProduct> */
    private function publishedProducts(): Builder
    {
        return CatalogProduct::where('status', CatalogProduct::PUBLISHED)->whereNotNull('first_published_at')
            ->with(['barcodes' => fn ($query) => $query->select(['id', 'product_id', 'barcode'])->orderBy('id')]);
    }
}
