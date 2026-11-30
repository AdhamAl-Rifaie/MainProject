<?php

namespace App\Domain\Search\Queries;

use App\Domain\Catalog\Models\CatalogProduct;
use App\Domain\Imports\Queries\StagedMedicines;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

class LocalCatalogSearch
{
    public function __construct(private StagedMedicines $staged) {}

    public function search(?string $search, int $perPage, int $page): LengthAwarePaginator
    {
        $published = CatalogProduct::query()->published()
            ->when($search !== null, fn ($products) => $products->matchesSearch($search))
            ->toBase();
        $imported = $this->staged->matchingNames($search);
        $publishedCount = $published->count();
        $total = $publishedCount + $imported->count();
        $offset = ($page - 1) * $perPage;
        $results = collect();

        // Page the sources in order without sorting or materializing a combined catalog.
        if ($offset < $publishedCount) {
            $results = $published
                ->select(['id', 'name', 'manufacturer as company', 'product_type', 'package_quantity', 'package_unit', 'description'])
                ->selectRaw('0 as is_imported')
                ->orderBy('id')->offset($offset)->limit($perPage)->get();
        }

        $remaining = $perPage - $results->count();
        if ($remaining > 0 && $offset < $total) {
            $results = $results->concat($imported
                ->select(['source_id as id', 'name', 'arabic_name', 'company', 'preview_image'])
                ->selectRaw('1 as is_imported')
                ->orderBy('source_id')->offset(max(0, $offset - $publishedCount))->limit($remaining)->get());
        }

        return new LengthAwarePaginator($results, $total, $perPage, $page, ['path' => Paginator::resolveCurrentPath()]);
    }
}
