<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Search\Queries\LocalCatalogSearch;
use App\Http\Requests\Catalog\ListCatalogRequest;
use App\Http\Resources\Catalog\LocalCatalogResultResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LocalCatalogSearchController
{
    public function __invoke(ListCatalogRequest $request, LocalCatalogSearch $catalog): AnonymousResourceCollection
    {
        abort_unless(app()->isLocal(), 404);

        return LocalCatalogResultResource::collection(
            $catalog->search($request->validated('q'), $request->perPage(), (int) $request->validated('page', 1)),
        )->preserveQuery();
    }
}
