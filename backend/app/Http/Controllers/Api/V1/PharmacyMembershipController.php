<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Pharmacies\Queries\PharmacyDirectory;
use App\Domain\Pharmacies\Services\PharmacyAccess;
use App\Http\Controllers\Controller;
use App\Http\Resources\PharmacyResource;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PharmacyMembershipController extends Controller
{
    public function index(Request $request, PharmacyDirectory $directory): JsonResponse
    {
        $pharmacies = $directory->assignedTo($request->user())->through(PharmacyResource::make(...));

        return response()->json($pharmacies);
    }

    public function show(Request $request, PharmacyAccess $access): JsonResponse
    {
        $pharmacy = $access->resolve(
            $request->user(), $request->header('X-Pharmacy-ID'), Pharmacy::MEMBERSHIP_ROLES, activeOnly: false,
        );

        return response()->json(['pharmacy' => PharmacyResource::make($pharmacy)]);
    }

    public function showOwned(Request $request, PharmacyAccess $access): JsonResponse
    {
        $pharmacy = $access->resolve(
            $request->user(), $request->header('X-Pharmacy-ID'), [User::ROLE_OWNER], activeOnly: false,
        );

        return response()->json(['pharmacy' => PharmacyResource::make($pharmacy)]);
    }
}
