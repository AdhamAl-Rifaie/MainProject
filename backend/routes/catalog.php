<?php

use App\Http\Controllers\Api\V1\AdminCatalogController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\DrugEyeSearchController;
use App\Http\Controllers\Api\V1\LocalCatalogSearchController;
use App\Http\Controllers\Api\V1\ProductOffersController;
use App\Http\Controllers\Api\V1\StagedCatalogPreviewController;
use Illuminate\Support\Facades\Route;

Route::get('/categories', [CatalogController::class, 'categories']);
Route::get('/dosage-forms', [CatalogController::class, 'dosageForms']);
Route::get('/catalog/products', [CatalogController::class, 'index']);
Route::get('/catalog/staged-preview', StagedCatalogPreviewController::class);
Route::get('/catalog/local-search', LocalCatalogSearchController::class);
Route::get('/catalog/drug-eye-search', DrugEyeSearchController::class)->middleware('throttle:30,1');
Route::get('/catalog/products/{catalogProductId}', [CatalogController::class, 'show'])
    ->where('catalogProductId', '[1-9][0-9]{0,17}');
Route::get('/catalog/products/{catalogProductId}/offers', ProductOffersController::class)
    ->where('catalogProductId', '[1-9][0-9]{0,17}');

Route::prefix('admin/products')->middleware(['auth:sanctum', 'account.active', 'role:admin'])->group(function () {
    Route::post('/', [AdminCatalogController::class, 'store']);
    Route::patch('/{catalogProduct}', [AdminCatalogController::class, 'update'])
        ->where('catalogProduct', '[1-9][0-9]{0,17}');
    Route::post('/{catalogProduct}/barcodes', [AdminCatalogController::class, 'storeBarcode'])
        ->where('catalogProduct', '[1-9][0-9]{0,17}');
});
