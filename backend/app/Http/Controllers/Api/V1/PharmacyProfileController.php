<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Pharmacies\Actions\PharmacyLifecycle;
use App\Domain\Pharmacies\Actions\UpdatePharmacyOperations;
use App\Domain\Pharmacies\Actions\UpdatePharmacyProfile;
use App\Domain\Pharmacies\Services\PharmacyAccess;
use App\Http\Requests\Pharmacies\SavePharmacyDetailsRequest;
use App\Http\Requests\Pharmacies\SavePharmacyOperationsRequest;
use App\Http\Requests\Pharmacies\UpdatePharmacyContactRequest;
use App\Http\Resources\PharmacyOperationsResource;
use App\Http\Resources\PharmacyProfileResource;
use App\Models\Pharmacy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PharmacyProfileController
{
    public function __construct(private PharmacyAccess $access) {}

    public function store(SavePharmacyDetailsRequest $request, PharmacyLifecycle $lifecycle): JsonResponse
    {
        $pharmacy = $lifecycle->registerOwned($request->user(), $request->validated());

        return PharmacyProfileResource::make($pharmacy)->response()->setStatusCode(201);
    }

    public function updateIdentity(SavePharmacyDetailsRequest $request, Pharmacy $pharmacy, UpdatePharmacyProfile $profile): PharmacyProfileResource
    {
        return PharmacyProfileResource::make($profile->update($request->user(), $pharmacy, $request->validated(), identity: true));
    }

    public function show(Request $request): PharmacyProfileResource
    {
        $pharmacy = $this->selectedPharmacy($request);
        if ($request->user()->isDeveloper()) {
            $pharmacy->load('license:id,pharmacy_id,status');
        }

        return PharmacyProfileResource::make($pharmacy);
    }

    public function update(UpdatePharmacyContactRequest $request, UpdatePharmacyProfile $profile): PharmacyProfileResource
    {
        return PharmacyProfileResource::make($profile->update(
            $request->user(), $this->selectedPharmacy($request), $request->validated(),
        ));
    }

    public function operations(Request $request): PharmacyOperationsResource
    {
        return PharmacyOperationsResource::make($this->selectedPharmacy($request));
    }

    public function updateOperations(SavePharmacyOperationsRequest $request, UpdatePharmacyOperations $operations): PharmacyOperationsResource
    {
        return PharmacyOperationsResource::make($operations->update(
            $request->user(), $this->selectedPharmacy($request), $request->validated(),
        ));
    }

    private function selectedPharmacy(Request $request): Pharmacy
    {
        return $this->access->resolveForOperations(
            $request->user(), $request->header('X-Pharmacy-ID'), activeOnly: false, eligibleRoles: Pharmacy::MANAGEMENT_ROLES,
        );
    }
}
