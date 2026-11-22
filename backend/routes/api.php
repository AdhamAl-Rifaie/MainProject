<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/user', function (Request $request) {
        return response()->json([
            'status' => true,
            'user' => $request->user(),
        ]);
    });

});

Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::get('/admin/dashboard', function () {
        return response()->json([
            'message' => 'Welcome Admin',
        ]);
    });
});

Route::middleware(['auth:sanctum', 'role:customer'])->group(function () {
    Route::get('/customer/dashboard', function () {
        return response()->json([
            'message' => 'Welcome Customer',
        ]);
    });
});

Route::middleware(['auth:sanctum', 'role:owner'])->group(function () {
    Route::get('/owner/dashboard', function () {
        return response()->json([
            'message' => 'Welcome Owner',
        ]);
    });
});

Route::middleware(['auth:sanctum', 'role:developer'])->group(function () {
    Route::get('/developer/dashboard', function () {
        return response()->json([
            'message' => 'Welcome Developer',
        ]);
    });
});

Route::middleware(['auth:sanctum', 'role:owner,pharmacy_staff'])->group(function () {
    Route::get('/pharmacy/dashboard', function () {
        return response()->json([
            'message' => 'Welcome to your pharmacy',
        ]);
    });

    Route::get('/my-pharmacy', function (Request $request) {
        return response()->json([
            'pharmacy' => $request->user()->pharmacy,
        ]);
    });

    Route::apiResource('products', ProductController::class);
});
