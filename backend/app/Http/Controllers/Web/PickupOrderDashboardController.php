<?php

namespace App\Http\Controllers\Web;

use App\Domain\Orders\Actions\AdvancePickupOrder;
use App\Domain\Orders\Queries\PickupOrders;
use App\Domain\Pharmacies\Services\PharmacyAccess;
use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\AdvancePickupOrderRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PickupOrderDashboardController extends Controller
{
    public function index(Request $request, string $pharmacyId, PickupOrders $orders, PharmacyAccess $access): Response
    {
        abort_unless(app()->environment('local', 'testing'), 404);
        $actor = $request->user();
        $pharmacy = $access->resolveForOperations($actor, $pharmacyId);

        return response()->view('dashboard.orders', [
            'pharmacyId' => $pharmacyId,
            'orders' => $orders->queue($pharmacy),
            'canAdvance' => $actor->can('advanceOrders', $pharmacy),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function update(AdvancePickupOrderRequest $request, string $pharmacyId, int $orderId, AdvancePickupOrder $advance): RedirectResponse
    {
        abort_unless(app()->environment('local', 'testing'), 404);
        $advance->forPharmacy($request->user(), $pharmacyId, $orderId, $request->validated('status'));

        return to_route('dashboard.pickup-orders.index', $pharmacyId)->with('status', 'Pickup order updated.');
    }
}
