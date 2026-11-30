<?php

namespace App\Http\Controllers\Web;

use App\Domain\Orders\Actions\AdvancePickupOrder;
use App\Domain\Orders\Queries\PickupOrders;
use App\Domain\Pharmacies\Services\PharmacyAccess;
use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\AdvancePickupOrderRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PickupOrderDashboardController extends Controller
{
    public function index(Request $request, string $pharmacyId, PickupOrders $orders, PharmacyAccess $access): View
    {
        abort_unless(app()->environment('local', 'testing'), 404);

        return view('dashboard.orders', [
            'pharmacyId' => $pharmacyId,
            'orders' => $orders->forPharmacy($request->user(), $pharmacyId, $access),
        ]);
    }

    public function update(AdvancePickupOrderRequest $request, string $pharmacyId, int $orderId, AdvancePickupOrder $advance): RedirectResponse
    {
        abort_unless(app()->environment('local', 'testing'), 404);
        $advance->forPharmacy($request->user(), $pharmacyId, $orderId, $request->validated('status'));

        return to_route('dashboard.pickup-orders.index', $pharmacyId)->with('status', 'Pickup order updated.');
    }
}
