<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Catalog\Queries\CatalogQueries;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\ListCatalogRequest;
use App\Http\Resources\Catalog\CatalogLookupResource;
use App\Http\Resources\Catalog\CatalogProductResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CatalogController extends Controller
{
    public function __construct(private CatalogQueries $catalog) {}

    public function categories(ListCatalogRequest $request): AnonymousResourceCollection
    {
        $categories = $this->catalog->categories($request->validated('product_type'), $request->perPage());

        return CatalogLookupResource::collection($categories)->preserveQuery();
    }

    public function dosageForms(ListCatalogRequest $request): AnonymousResourceCollection
    {
        return CatalogLookupResource::collection($this->catalog->dosageForms($request->perPage()))->preserveQuery();
    }

    public function index(ListCatalogRequest $request): AnonymousResourceCollection
    {
        $products = $this->catalog->products($request->safe()->only(['category_id', 'product_type', 'q']), $request->perPage());

        return CatalogProductResource::collection($products)->preserveQuery();
    }

    public function show(int $catalogProductId): CatalogProductResource
    {
        return CatalogProductResource::make($this->catalog->product($catalogProductId));
    }
}
