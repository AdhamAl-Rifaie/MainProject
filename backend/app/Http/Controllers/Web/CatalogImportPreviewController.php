<?php

namespace App\Http\Controllers\Web;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class CatalogImportPreviewController
{
    public function __invoke(): View
    {
        abort_unless(app()->isLocal(), 404);

        return view('catalog.import-preview', [
            'medicines' => DB::table('eg_drug_candidates')->orderBy('source_id')
                ->paginate(24, ['name', 'arabic_name', 'company', 'preview_image']),
        ]);
    }
}
