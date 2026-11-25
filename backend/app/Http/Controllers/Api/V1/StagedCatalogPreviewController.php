<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Catalog\ListCatalogRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class StagedCatalogPreviewController
{
    public function __invoke(ListCatalogRequest $request): JsonResponse
    {
        abort_unless(app()->isLocal(), 404);

        $search = $request->validated('q');
        $page = DB::table('eg_drug_candidates')
            ->when($search !== null, function ($query) use ($search) {
                $pattern = '%'.$search.'%';
                $query->where(fn ($entries) => $entries->whereLike('name', $pattern)
                    ->orWhereLike('arabic_name', $pattern)->orWhereLike('company', $pattern));
            })
            ->orderBy('source_id')->paginate(24, ['source_id', 'name', 'arabic_name', 'company', 'preview_image'])
            ->withQueryString();

        return response()->json([
            'data' => $page->getCollection()->map(fn ($entry) => [
                'id' => $entry->source_id,
                'name' => $entry->name,
                'arabic_name' => $entry->arabic_name,
                'company' => $entry->company,
                'image_url' => asset("images/catalog-preview/medicine-{$entry->preview_image}.jpg"),
            ]),
            'links' => ['next' => $page->nextPageUrl()],
        ]);
    }
}
