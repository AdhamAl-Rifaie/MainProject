<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Orders\Actions\AdvancePickupOrder;
use App\Domain\Orders\Queries\PickupOrders;
use App\Domain\Pharmacies\Services\PharmacyAccess;
use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\AdvancePickupOrderRequest;
use App\Http\Resources\Orders\PharmacyOrderResource;
use App\Models\Pharmacy;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PharmacyOrderController extends Controller
{
    public function index(Request $request, PickupOrders $orders, PharmacyAccess $access): AnonymousResourceCollection
    {
        $pharmacy = $access->resolve($request->user(), $request->header('X-Pharmacy-ID'), Pharmacy::MEMBERSHIP_ROLES);

        return PharmacyOrderResource::collection($orders->queue($pharmacy))
            ->additional(['summary' => $orders->queueSummary($pharmacy)]);
    }

    public function update(AdvancePickupOrderRequest $request, int $orderId, AdvancePickupOrder $advance): PharmacyOrderResource
    {
        abort_unless(app()->environment('local', 'testing'), 404);

        return PharmacyOrderResource::make($advance->forPharmacy(
            $request->user(), $request->header('X-Pharmacy-ID'), $orderId, $request->validated('status'),
        ));
    }
}
