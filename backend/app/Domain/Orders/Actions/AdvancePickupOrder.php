<?php

namespace App\Domain\Orders\Actions;

use App\Domain\Orders\Models\Order;
use App\Domain\Pharmacies\Services\PharmacyAccess;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AdvancePickupOrder
{
    public function __construct(private PharmacyAccess $access) {}

    public function forPharmacy(User $member, ?string $pharmacyId, int $orderId, string $status): Order
    {
        return DB::transaction(function () use ($member, $pharmacyId, $orderId, $status): Order {
            $pharmacy = $this->access->resolveForOperations($member, $pharmacyId);
            Gate::forUser($member)->authorize('advanceOrders', $pharmacy);
            $order = Order::where('pharmacy_id', $pharmacy->id)->lockForUpdate()->findOrFail($orderId);
            $current = $order->currentStatus();
            if ($current !== $status) {
                abort_unless(in_array($status, Order::TRANSITIONS[$current] ?? [], true), 409, 'This order can no longer enter that status.');
                $order->update([
                    'status' => $status,
                    'history' => [...$order->history, ['status' => $status, 'at' => now()->toISOString()]],
                ]);
            }

            return $order->load(['items', 'customer:id,name,email,verified_phone']);
        }, 3);
    }
}
