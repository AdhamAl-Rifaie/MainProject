<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    protected $productService;

    public function __construct(ProductService $productService)
    {
        $this->productService = $productService;
    }

    // Add Product
    public function store(StoreProductRequest $request)
    {
        $product = $this->productService->store(
            $request->validated(),
            $request->user()
        );

        if (! $product) {
            return response()->json([
                'message' => 'You are not assigned to a pharmacy',
            ], 403);
        }

        return response()->json([
            'message' => 'Product created successfully',
            'product' => $product,
        ], 201);
    }

    // Get Products
    public function index(Request $request)
    {
        $products = $this->productService->index($request->user());

        return response()->json([
            'products' => $products,
        ]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $product = $this->productService->show($id, $request->user());

        if (! $product) {
            return response()->json([
                'message' => 'Product not found',
            ], 404);
        }

        return response()->json([
            'product' => $product,
        ]);
    }

    // Update Product
    public function update(UpdateProductRequest $request, $id)
    {
        $product = $this->productService->update(
            $request->validated(),
            $id,
            $request->user()
        );

        if (! $product) {
            return response()->json([
                'message' => 'Product not found',
            ], 404);
        }

        return response()->json([
            'message' => 'Product updated successfully',
            'product' => $product,
        ]);
    }

    // Delete Product
    public function destroy(Request $request, $id)
    {
        $deleted = $this->productService->destroy(
            $id,
            $request->user()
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
