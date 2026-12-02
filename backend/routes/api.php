<?php

use App\Http\Controllers\Api\V1\AccountPhoneController;
use App\Http\Controllers\Api\V1\AccountRecoveryController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DeveloperDashboardController;
use App\Http\Controllers\Api\V1\PharmacyManagementController;
use App\Http\Controllers\Api\V1\PharmacyMembershipController;
use App\Http\Controllers\Api\V1\PickupOrderController;
use App\Http\Controllers\Api\V1\PrescriptionRequestController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Middleware\LocalPrescriptionRequests;
use Illuminate\Support\Facades\Route;

$registerRoutes = function (string $productRouteName): void {
    Route::middleware('throttle:authentication')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
    });

    Route::middleware(['auth:sanctum', 'account.active'])->group(function () use ($productRouteName) {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/tokens', [AuthController::class, 'tokens']);
        Route::delete('/tokens', [AuthController::class, 'revokeAllTokens']);
        Route::delete('/tokens/{token}', [AuthController::class, 'revokeToken'])->whereNumber('token');
        Route::get('/user', [AuthController::class, 'currentUser']);

        Route::get('/admin/dashboard', fn () => ['message' => 'Welcome Admin'])->middleware('role:admin');
        Route::get('/customer/dashboard', fn () => ['message' => 'Welcome Customer'])->middleware('role:customer');

        Route::get('/pharmacy/dashboard', [PharmacyMembershipController::class, 'show']);
        Route::get('/my-pharmacy', [PharmacyMembershipController::class, 'show']);
        Route::get('/owner/dashboard', [PharmacyMembershipController::class, 'showOwned']);
        Route::get('/my-pharmacies', [PharmacyMembershipController::class, 'index']);
        Route::post('/pharmacies/{pharmacy}/confirm', [PharmacyManagementController::class, 'confirm']);

        Route::apiResource('products', ProductController::class)
            ->names($productRouteName)
            ->middleware('can:access-products');

        Route::prefix('developer')->middleware('role:developer')->group(function () {
            Route::get('/dashboard', DeveloperDashboardController::class);
            Route::patch('/staff/{user}/enable', [PharmacyManagementController::class, 'enableStaff']);
            Route::get('/pharmacies', [PharmacyManagementController::class, 'index']);
            Route::post('/pharmacies', [PharmacyManagementController::class, 'store']);
            Route::delete('/pharmacies/{pharmacy}', [PharmacyManagementController::class, 'destroy']);
            Route::patch('/pharmacies/{pharmacy}/status', [PharmacyManagementController::class, 'changeStatus']);
            Route::get('/pharmacies/{pharmacy}/staff', [PharmacyManagementController::class, 'staff']);
            Route::put('/pharmacies/{pharmacy}/staff', [PharmacyManagementController::class, 'assign']);
            Route::delete('/pharmacies/{pharmacy}/staff/{user}', [PharmacyManagementController::class, 'unassign']);
            Route::patch('/pharmacies/{pharmacy}/staff/{user}/status', [PharmacyManagementController::class, 'changeStaffStatus']);
        });
    });
};

Route::group([], fn () => $registerRoutes('products'));
Route::prefix('v1')->group(fn () => $registerRoutes('api.v1.products'));
Route::prefix('v1')->controller(AccountRecoveryController::class)->group(function () {
    Route::post('/forgot-password', 'forgot')->middleware('throttle:password-recovery');
    Route::post('/email/verification-notification', 'sendVerification')
        ->middleware(['auth:sanctum', 'account.active', 'throttle:email-verification']);
});
Route::prefix('v1/phone')->controller(AccountPhoneController::class)->group(function () {
    Route::post('/login', 'login')->middleware('throttle:phone-login');
    Route::middleware(['auth:sanctum', 'account.active'])->group(function () {
        Route::post('/verification', 'send')->middleware('throttle:phone-verification-send');
        Route::post('/verification/check', 'confirm')->middleware('throttle:phone-verification-check');
    });
});
Route::prefix('v1')->group(base_path('routes/catalog.php'));
Route::prefix('v1')->group(base_path('routes/pharmacies.php'));
Route::prefix('v1/orders')->middleware(['auth:sanctum', 'account.active', 'role:customer'])
    ->controller(PickupOrderController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/{orderId}', 'show')->where('orderId', '[1-9][0-9]{0,17}');
    });
Route::prefix('v1/prescription-requests')->middleware(['auth:sanctum', 'account.active', 'role:customer', LocalPrescriptionRequests::class])
    ->controller(PrescriptionRequestController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store')->middleware('throttle:10,1');
    });
