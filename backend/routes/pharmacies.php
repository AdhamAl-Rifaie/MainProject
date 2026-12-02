<?php

use App\Http\Controllers\Api\V1\AdminPharmacyController;
use App\Http\Controllers\Api\V1\PharmacyListingController;
use App\Http\Controllers\Api\V1\PharmacyOrderController;
use App\Http\Controllers\Api\V1\PharmacyProfileController;
use App\Http\Controllers\Api\V1\PharmacyReviewController;
use App\Http\Controllers\Api\V1\PharmacyTeamController;
use App\Http\Controllers\Api\V1\PrescriptionRequestController;
use App\Http\Controllers\Api\V1\PublicPharmacyController;
use App\Http\Middleware\LocalPrescriptionRequests;
use Illuminate\Support\Facades\Route;

Route::get('/pharmacies', [PublicPharmacyController::class, 'index']);
Route::get('/pharmacies/nearby', [PublicPharmacyController::class, 'nearby']);
Route::get('/pharmacies/{pharmacyId}/photo', [PublicPharmacyController::class, 'photo'])
    ->where('pharmacyId', '[1-9][0-9]{0,17}')->name('api.v1.pharmacies.photo');
Route::get('/pharmacies/{pharmacyId}/products', [PublicPharmacyController::class, 'products'])
    ->where('pharmacyId', '[1-9][0-9]{0,17}');

Route::middleware(['auth:sanctum', 'account.active'])->group(function () {
    Route::prefix('pharmacy/prescription-requests')->middleware(LocalPrescriptionRequests::class)
        ->controller(PrescriptionRequestController::class)->whereNumber('id')->group(function () {
            Route::get('/', 'queue');
            Route::get('/{id}/image', 'image');
            Route::patch('/{id}/review', 'review');
        });
    Route::get('/pharmacy/orders', [PharmacyOrderController::class, 'index']);
    Route::patch('/pharmacy/orders/{orderId}/status', [PharmacyOrderController::class, 'update'])
        ->where('orderId', '[1-9][0-9]{0,17}');
    Route::get('/pharmacy/team', [PharmacyTeamController::class, 'index']);
    Route::put('/pharmacy/team/manager', [PharmacyTeamController::class, 'appoint']);
    Route::delete('/pharmacy/team/manager/{managerId}', [PharmacyTeamController::class, 'remove'])
        ->where('managerId', '[1-9][0-9]{0,17}');
    Route::prefix('pharmacy')->controller(PharmacyProfileController::class)->group(function () {
        Route::get('/profile', 'show');
        Route::patch('/profile', 'update');
        Route::get('/operations', 'operations');
        Route::patch('/operations', 'updateOperations');
    });

    Route::prefix('pharmacy/listings')
        ->controller(PharmacyListingController::class)
        ->whereNumber('listing')
        ->group(function () {
            Route::get('/', 'index');
            Route::post('/', 'store');
            Route::get('/{listing}', 'show');
            Route::patch('/{listing}', 'update');
            Route::patch('/{listing}/status', 'changeStatus');
            Route::delete('/{listing}', 'destroy');
        });

    Route::prefix('admin/pharmacies')->middleware('role:admin')->where([
        'pharmacy' => '[1-9][0-9]{0,17}',
        'user' => '[1-9][0-9]{0,17}',
    ])->group(function () {
        Route::controller(AdminPharmacyController::class)->group(function () {
            Route::get('/', 'index');
            Route::post('/', 'store');
            Route::get('/{pharmacy}', 'show');
            Route::patch('/{pharmacy}/profile', 'update');
            Route::get('/{pharmacy}/staff', 'staff');
            Route::post('/{pharmacy}/staff', 'assign');
            Route::delete('/{pharmacy}/staff/{user}', 'unassign');
            Route::get('/{pharmacy}/operations', 'operations');
            Route::patch('/{pharmacy}/operations', 'updateOperations');
        });
        Route::controller(PharmacyReviewController::class)->group(function () {
            Route::post('/{pharmacy}/verify', 'verify');
            Route::post('/{pharmacy}/suspend', 'suspend');
            Route::post('/{pharmacy}/reopen', 'reopen');
        });
    });
});
