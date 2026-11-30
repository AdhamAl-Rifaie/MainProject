<?php

namespace App\Domain\Orders\Actions;

use App\Domain\Listings\Models\PharmacyProduct;
use App\Domain\Orders\Models\Order;
use App\Domain\Pharmacies\Services\PharmacyEligibility;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreatePickupOrder
{
    public function __construct(private PharmacyEligibility $eligibility) {}

    public function create(User $customer, int $pharmacyId, string $key, array $items): Order
    {
        $items = collect($items)->keyBy(fn (array $item) => (int) $item['listing_id'])
            ->map(fn (array $item) => [(int) $item['quantity'], (int) $item['unit_price_minor']])
            ->sortKeys();
        $fingerprint = hash('sha256', json_encode([$pharmacyId, $items->all()], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($customer, $pharmacyId, $key, $items, $fingerprint) {
            $customer = User::query()->lockForUpdate()->findOrFail($customer->id);
            abort_unless($customer->role === User::ROLE_CUSTOMER && $customer->suspended_at === null, 403);
            $existing = Order::where('customer_id', $customer->id)->where('checkout_key', $key)->first();
            if ($existing !== null) {
                abort_unless($existing->checkout_fingerprint === $fingerprint, 409, 'This checkout key has already been used.');

                return $existing->load('items');
            }

            $pharmacy = Pharmacy::query()->lockForUpdate()->findOrFail($pharmacyId);
            $now = now();
            abort_unless($this->eligibility->canReceiveNewRequests($pharmacy, $now), 409, 'The pharmacy is not accepting pickup requests.');

            $listings = $pharmacy->pharmacyProducts()
                ->whereIn('id', $items->keys())
                ->where('listing_status', PharmacyProduct::ACTIVE)
                ->whereHas('catalogProduct', fn ($products) => $products->published())
                ->with('catalogProduct')
                ->orderBy('id')->lockForUpdate()->get();
            abort_unless($listings->count() === $items->count(), 409, 'A listing is no longer available.');

            $snapshots = $listings->map(function (PharmacyProduct $listing) use ($items): array {
                [$quantity, $expectedPrice] = $items->get($listing->id);
                $price = (int) str_replace('.', '', $listing->price);
                abort_unless($price === $expectedPrice, 409, 'A listing price has changed. Refresh your offers.');
                $product = $listing->catalogProduct;
                $quantityLabel = rtrim(rtrim((string) $product->package_quantity, '0'), '.');

                return [
                    'catalog_product_id' => $product->id,
                    'listing_id' => $listing->id,
                    'product_name' => $product->name,
                    'package_label' => trim($quantityLabel.' '.$product->package_unit),
                    'unit_price_minor' => $price,
                    'quantity' => $quantity,
                ];
            });

            $order = Order::create([
                'customer_id' => $customer->id,
                'pharmacy_id' => $pharmacy->id,
                'pharmacy_name' => $pharmacy->name,
                'checkout_key' => $key,
                'checkout_fingerprint' => $fingerprint,
                'status' => Order::PENDING,
                'total_minor' => $snapshots->sum(fn (array $item) => $item['unit_price_minor'] * $item['quantity']),
                'expires_at' => $now->copy()->addDay(),
                'history' => [['status' => Order::PENDING, 'at' => $now->toISOString()]],
            ]);
            $order->items()->createMany($snapshots);

            return $order->load('items');
        }, 3);
    }
}
