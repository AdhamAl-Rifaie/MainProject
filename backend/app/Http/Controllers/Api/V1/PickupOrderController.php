<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Orders\Actions\CreatePickupOrder;
use App\Domain\Orders\Queries\PickupOrders;
use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\StorePickupOrderRequest;
use App\Http\Resources\Orders\PickupOrderResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PickupOrderController extends Controller
{
    public function index(Request $request, PickupOrders $orders): AnonymousResourceCollection
    {
        return PickupOrderResource::collection($orders->forCustomer($request->user()));
    }

    public function show(Request $request, int $orderId, PickupOrders $orders): PickupOrderResource
    {
        return PickupOrderResource::make($orders->detail($request->user(), $orderId));
    }

    public function store(StorePickupOrderRequest $request, CreatePickupOrder $checkout): PickupOrderResource
    {
        abort_unless(app()->environment('local', 'testing'), 404);

        return PickupOrderResource::make($checkout->create(
            $request->user(),
            (int) $request->validated('pharmacy_id'),
            $request->validated('checkout_key'),
            $request->validated('items'),
        ));
    }
}
