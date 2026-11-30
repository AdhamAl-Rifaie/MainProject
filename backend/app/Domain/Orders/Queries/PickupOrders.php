<?php

namespace App\Domain\Orders\Queries;

use App\Domain\Orders\Models\Order;
use App\Domain\Pharmacies\Services\PharmacyAccess;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PickupOrders
{
    public function forCustomer(User $customer): LengthAwarePaginator
    {
        return Order::where('customer_id', $customer->id)->latest('id')->paginate(20);
    }

    public function detail(User $customer, int $orderId): Order
    {
        return Order::where('customer_id', $customer->id)->with('items')->findOrFail($orderId);
    }

    public function forPharmacy(User $member, string $pharmacyId, PharmacyAccess $access): LengthAwarePaginator
    {
        $pharmacy = $access->resolve($member, $pharmacyId, Pharmacy::MEMBERSHIP_ROLES);

        return $this->queue($pharmacy);
    }

    public function queue(Pharmacy $pharmacy): LengthAwarePaginator
    {
        return Order::where('pharmacy_id', $pharmacy->id)->with('items')->latest('id')->paginate(20);
    }

    public function queueSummary(Pharmacy $pharmacy): array
    {
        $orders = Order::where('pharmacy_id', $pharmacy->id);

        return [
            'pending' => (clone $orders)->where('status', Order::PENDING)->where('expires_at', '>', now())->count(),
            'ready' => $orders->where('status', 'ready_for_pickup')->count(),
        ];
    }
}
