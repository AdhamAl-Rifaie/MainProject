<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Listings\Services\ProductService;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(private ProductService $productService) {}

    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = $this->productService->store(
            $request->validated(),
            $request->user(),
            $request->header('X-Pharmacy-ID'),
        );

        return response()->json([
            'message' => 'Product created successfully',
            'product' => ProductResource::make($product),
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $products = $this->productService->index($request->user(), $request->header('X-Pharmacy-ID'));

        return response()->json([
            'products' => ProductResource::collection($products),
        ]);
    }

    public function show(Request $request, string $productId): JsonResponse
    {
        $product = $this->productService->show($productId, $request->user(), $request->header('X-Pharmacy-ID'));

        if (! $product) {
            return response()->json([
                'message' => 'Product not found',
            ], 404);
        }

        return response()->json([
            'product' => ProductResource::make($product),
        ]);
    }

    public function update(UpdateProductRequest $request, string $productId): JsonResponse
    {
        $product = $this->productService->update(
            $request->validated(),
            $productId,
            $request->user(),
            $request->header('X-Pharmacy-ID'),
        );

        if (! $product) {
            return response()->json([
                'message' => 'Product not found',
            ], 404);
        }

        return response()->json([
            'message' => 'Product updated successfully',
            'product' => ProductResource::make($product),
        ]);
    }

    public function destroy(Request $request, string $productId): JsonResponse
    {
        $deleted = $this->productService->destroy(
            $productId,
            $request->user(),
            $request->header('X-Pharmacy-ID'),
        );

        if (! $deleted) {
            return response()->json([
                'message' => 'Product not found',
            ], 404);
        }

        return response()->json([
            'message' => 'Product deleted successfully',
        ]);
    }
}
