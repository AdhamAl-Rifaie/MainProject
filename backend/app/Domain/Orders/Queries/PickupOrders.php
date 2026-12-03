<?php

namespace App\Domain\Orders\Queries;

use App\Domain\Orders\Models\Order;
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

    public function queue(Pharmacy $pharmacy): LengthAwarePaginator
    {
        return Order::where('pharmacy_id', $pharmacy->id)
            ->with(['items', 'customer:id,name,email,verified_phone'])->latest('id')->paginate(20);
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
