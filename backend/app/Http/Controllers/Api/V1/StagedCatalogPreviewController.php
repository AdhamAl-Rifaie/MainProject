<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Imports\Queries\StagedMedicines;
use App\Http\Requests\Catalog\ListCatalogRequest;
use App\Http\Resources\Catalog\StagedMedicineResource;
use Illuminate\Http\JsonResponse;

class StagedCatalogPreviewController
{
    public function __invoke(ListCatalogRequest $request, StagedMedicines $medicines): JsonResponse
    {
        abort_unless(app()->isLocal(), 404);

        $page = $medicines->matchingNames($request->validated('q'))
            ->orderBy('source_id')->paginate(24, ['source_id as id', 'name', 'arabic_name', 'company', 'preview_image'])
            ->withQueryString();

        return response()->json([
            'data' => StagedMedicineResource::collection($page->getCollection()),
            'links' => ['next' => $page->nextPageUrl()],
        ]);
    }
}
