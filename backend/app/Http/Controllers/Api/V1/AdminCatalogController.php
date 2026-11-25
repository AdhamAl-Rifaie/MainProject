<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Catalog\Actions\ManageCatalogProducts;
use App\Domain\Catalog\Models\CatalogProduct;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\SaveCatalogProductRequest;
use App\Http\Requests\Catalog\StoreProductBarcodeRequest;
use App\Http\Resources\Catalog\CatalogProductResource;
use App\Http\Resources\Catalog\ProductBarcodeResource;
use Illuminate\Http\JsonResponse;

class AdminCatalogController extends Controller
{
    public function __construct(private ManageCatalogProducts $catalog) {}

    public function store(SaveCatalogProductRequest $request): JsonResponse
    {
        $product = $this->catalog->create(
            $request->user(), $request->safe()->except('barcodes'), $request->validated('barcodes', []),
        );

        return CatalogProductResource::make($product)->response()->setStatusCode(201);
    }

    public function update(SaveCatalogProductRequest $request, CatalogProduct $catalogProduct): CatalogProductResource
    {
        $product = $this->catalog->update($request->user(), $catalogProduct, $request->safe()->except('barcodes'));

        return CatalogProductResource::make($product);
    }

    public function storeBarcode(StoreProductBarcodeRequest $request, CatalogProduct $catalogProduct): JsonResponse
    {
        $barcode = $this->catalog->addBarcode($request->user(), $catalogProduct, $request->validated());

        return ProductBarcodeResource::make($barcode)->response()->setStatusCode(201);
    }
}
