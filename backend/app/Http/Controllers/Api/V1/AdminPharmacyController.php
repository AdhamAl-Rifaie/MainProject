<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Pharmacies\Actions\ManagePharmacyStaff;
use App\Domain\Pharmacies\Actions\PharmacyLifecycle;
use App\Domain\Pharmacies\Actions\UpdatePharmacyOperations;
use App\Domain\Pharmacies\Actions\UpdatePharmacyProfile;
use App\Domain\Pharmacies\Queries\PharmacyDirectory;
use App\Http\Requests\Pharmacies\AssignPharmacyStaffRequest;
use App\Http\Requests\Pharmacies\ListAdminPharmaciesRequest;
use App\Http\Requests\Pharmacies\SaveAdminPharmacyRequest;
use App\Http\Requests\Pharmacies\SavePharmacyOperationsRequest;
use App\Http\Resources\AccountResource;
use App\Http\Resources\PharmacyOperationsResource;
use App\Http\Resources\PharmacyProfileResource;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class AdminPharmacyController
{
    public function index(ListAdminPharmaciesRequest $request, PharmacyDirectory $directory): AnonymousResourceCollection
    {
        return PharmacyProfileResource::collection(
            $directory->all($request->user(), $request->validated('status')),
        )->preserveQuery();
    }

    public function store(SaveAdminPharmacyRequest $request, PharmacyLifecycle $lifecycle): JsonResponse
    {
        $pharmacy = $lifecycle->create($request->user(), $request->validated());

        return PharmacyProfileResource::make($pharmacy)->response()->setStatusCode(201);
    }

    public function show(Pharmacy $pharmacy): PharmacyProfileResource
    {
        Gate::authorize('onboard-pharmacies');

        return PharmacyProfileResource::make($pharmacy);
    }

    public function update(SaveAdminPharmacyRequest $request, Pharmacy $pharmacy, UpdatePharmacyProfile $profile): PharmacyProfileResource
    {
        return PharmacyProfileResource::make($profile->update($request->user(), $pharmacy, $request->validated()));
    }

    public function staff(Request $request, Pharmacy $pharmacy, PharmacyDirectory $directory): AnonymousResourceCollection
    {
        return AccountResource::collection($directory->staff($request->user(), $pharmacy));
    }

    public function assign(AssignPharmacyStaffRequest $request, Pharmacy $pharmacy, ManagePharmacyStaff $staff): JsonResponse
    {
        $staffId = (int) $request->validated('user_id');
        $role = $request->validated('role');
        $staff->assign($request->user(), $pharmacy, $staffId, $role);

        return response()->json(['user_id' => $staffId, 'role' => $role]);
    }

    public function unassign(Request $request, Pharmacy $pharmacy, User $user, ManagePharmacyStaff $staff): Response
    {
        $staff->unassign($request->user(), $pharmacy, $user);

        return response()->noContent();
    }

    public function operations(Pharmacy $pharmacy): PharmacyOperationsResource
    {
        Gate::authorize('onboard-pharmacies');

        return PharmacyOperationsResource::make($pharmacy);
    }

    public function updateOperations(SavePharmacyOperationsRequest $request, Pharmacy $pharmacy, UpdatePharmacyOperations $operations): PharmacyOperationsResource
    {
        return PharmacyOperationsResource::make($operations->update($request->user(), $pharmacy, $request->validated()));
    }
}
