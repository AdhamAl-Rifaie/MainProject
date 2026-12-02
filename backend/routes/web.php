<?php

use App\Http\Controllers\Web\AccountLinksController;
use App\Http\Controllers\Web\CatalogImportPreviewController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\DashboardSessionController;
use App\Http\Controllers\Web\PharmacyInvitationController;
use App\Http\Controllers\Web\PharmacyManagementController;
use App\Http\Controllers\Web\PickupOrderDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/catalog/import-preview', CatalogImportPreviewController::class);
Route::post('/dashboard/session', [DashboardSessionController::class, 'store'])
    ->middleware('throttle:authentication');
Route::delete('/dashboard/session', [DashboardSessionController::class, 'destroy']);

Route::controller(AccountLinksController::class)->group(function () {
    Route::view('/account-recovery', 'identity.account-link', ['mode' => 'forgot'])->name('password.request');
    Route::post('/account-recovery', 'forgot')->middleware('throttle:password-recovery')->name('password.email');
    Route::get('/reset-password/{token}', 'resetForm')->name('password.reset');
    Route::post('/reset-password', 'reset')->middleware('throttle:password-recovery')->name('password.update');
    Route::middleware(['signed', 'throttle:10,1'])->whereNumber('id')->group(function () {
        Route::get('/verify-email/{id}/{hash}', 'verifyForm')->name('verification.verify');
        Route::post('/verify-email/{id}/{hash}', 'verify');
    });
});
Route::controller(PharmacyInvitationController::class)->middleware(['signed', 'throttle:10,1'])->group(function () {
    Route::get('/staff-invitations/{id}', 'show')->whereNumber('id')->name('pharmacy.invitation');
    Route::post('/staff-invitations/{id}', 'accept')->whereNumber('id');
});

Route::middleware('guest')->group(function () {
    Route::view('/login', 'dashboard.login')->name('login');
    Route::post('/login', [DashboardController::class, 'login'])->middleware('throttle:authentication');
});

Route::middleware(['auth', 'account.active'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [DashboardController::class, 'logout'])->name('logout');
    Route::get('/dashboard/pharmacies/{pharmacyId}/orders', [PickupOrderDashboardController::class, 'index'])
        ->whereNumber('pharmacyId')->name('dashboard.pickup-orders.index');
    Route::patch('/dashboard/pharmacies/{pharmacyId}/orders/{orderId}', [PickupOrderDashboardController::class, 'update'])
        ->whereNumber(['pharmacyId', 'orderId'])->name('dashboard.pickup-orders.update');
    Route::post('/dashboard/pharmacies/{pharmacy}/confirm', [PharmacyManagementController::class, 'confirm'])
        ->name('dashboard.pharmacies.confirm');
    Route::patch('/dashboard/staff/{user}/enable', [PharmacyManagementController::class, 'enableStaff'])
        ->middleware('role:developer')->name('dashboard.staff.enable');

    Route::prefix('dashboard/pharmacies')->name('dashboard.pharmacies.')->middleware('role:developer')->group(function () {
        Route::post('/', [PharmacyManagementController::class, 'store'])->name('store');
        Route::get('/{pharmacy}', [PharmacyManagementController::class, 'manage'])->name('manage');
        Route::delete('/{pharmacy}', [PharmacyManagementController::class, 'destroy'])->name('destroy');
        Route::patch('/{pharmacy}/status', [PharmacyManagementController::class, 'changeStatus'])->name('status');
        Route::put('/{pharmacy}/staff', [PharmacyManagementController::class, 'assign'])->name('staff.assign');
        Route::delete('/{pharmacy}/staff/{user}', [PharmacyManagementController::class, 'unassign'])->name('staff.remove');
        Route::patch('/{pharmacy}/staff/{user}/status', [PharmacyManagementController::class, 'changeStaffStatus'])->name('staff.status');
    });
});
