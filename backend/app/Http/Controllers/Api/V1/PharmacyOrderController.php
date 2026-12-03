<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Orders\Actions\AdvancePickupOrder;
use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Queries\PickupOrders;
use App\Domain\Pharmacies\Services\PharmacyAccess;
use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\AdvancePickupOrderRequest;
use App\Http\Resources\Orders\PharmacyOrderResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PharmacyOrderController extends Controller
{
    public function index(Request $request, PickupOrders $orders, PharmacyAccess $access): JsonResponse
    {
        $actor = $request->user();
        $pharmacy = $access->resolveForOperations($actor, $request->header('X-Pharmacy-ID'), activeOnly: ! $actor->isDeveloper());
        $canAdvance = $actor->can('advanceOrders', $pharmacy);
        $queue = $orders->queue($pharmacy)->through(fn (Order $order) => new PharmacyOrderResource($order, $canAdvance));

        return PharmacyOrderResource::collection($queue)
            ->additional(['summary' => $orders->queueSummary($pharmacy)])
            ->response()->header('Cache-Control', 'private, no-store');
    }

    public function update(AdvancePickupOrderRequest $request, int $orderId, AdvancePickupOrder $advance): JsonResponse
    {
        abort_unless(app()->environment('local', 'testing'), 404);

        $order = $advance->forPharmacy(
            $request->user(), $request->header('X-Pharmacy-ID'), $orderId, $request->validated('status'),
        );

        return (new PharmacyOrderResource($order, canAdvance: true))->response()->header('Cache-Control', 'private, no-store');
    }
}
