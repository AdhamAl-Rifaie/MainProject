<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Pharmacies\Actions\ManagePharmacyStaff;
use App\Domain\Pharmacies\Queries\PharmacyDirectory;
use App\Domain\Pharmacies\Services\PharmacyAccess;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pharmacies\AppointPharmacyManagerRequest;
use App\Http\Resources\AccountResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class PharmacyTeamController extends Controller
{
    public function index(Request $request, PharmacyDirectory $directory, PharmacyAccess $access): AnonymousResourceCollection
    {
        return AccountResource::collection($directory->ownerTeam(
            $request->user(), $request->header('X-Pharmacy-ID'), $access,
        ));
    }

    public function appoint(AppointPharmacyManagerRequest $request, ManagePharmacyStaff $team): Response
    {
        $team->appointManager($request->user(), $request->header('X-Pharmacy-ID'), $request->validated('email'));

        return response()->noContent();
    }

    public function remove(Request $request, int $managerId, ManagePharmacyStaff $team): Response
    {
        $team->removeManager($request->user(), $request->header('X-Pharmacy-ID'), $managerId);

        return response()->noContent();
    }
}
