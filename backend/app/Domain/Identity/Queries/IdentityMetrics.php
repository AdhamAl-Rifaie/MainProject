<?php

namespace App\Domain\Identity\Queries;

use App\Domain\Catalog\Models\CatalogProduct;
use App\Models\Pharmacy;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class IdentityMetrics
{
    public function totals(User $actor): array
    {
        Gate::forUser($actor)->authorize('manage-pharmacies');
        $enabledCustomers = User::where('role', User::ROLE_CUSTOMER)->whereNull('suspended_at');
        $pharmacies = Pharmacy::query();

        return [
            'total_users' => User::count(),
            'total_customers' => User::where('role', User::ROLE_CUSTOMER)->count(),
            'enabled_customers' => (clone $enabledCustomers)->count(),
            'active_customers' => (clone $enabledCustomers)->where('last_active_at', '>=', now()->subDays(30))->count(),
            'online_customers' => $enabledCustomers->where('last_active_at', '>=', now()->subMinutes(5))->count(),
            'total_pharmacies' => (clone $pharmacies)->count(),
            'active_pharmacies' => (clone $pharmacies)->where('status', Pharmacy::ACTIVE)->count(),
            'pending_pharmacies' => (clone $pharmacies)->where('status', Pharmacy::PENDING)->count(),
            'suspended_pharmacies' => $pharmacies->where('status', Pharmacy::SUSPENDED)->count(),
            'total_products' => Product::count(),
            'total_catalog_products' => CatalogProduct::count(),
        ];
    }
}
