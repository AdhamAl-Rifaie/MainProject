<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Pharmacies\Queries\PharmacyDirectory;
use App\Http\Requests\Pharmacies\ListAdminPharmaciesRequest;
use App\Http\Resources\PharmacyProfileResource;
use App\Models\Pharmacy;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class AdminPharmacyController
{
    public function index(ListAdminPharmaciesRequest $request, PharmacyDirectory $directory): AnonymousResourceCollection
    {
        return PharmacyProfileResource::collection(
            $directory->all($request->user(), $request->validated('status')),
        )->preserveQuery();
    }

    public function show(Pharmacy $pharmacy): PharmacyProfileResource
    {
        Gate::authorize('review-pharmacies');

        return PharmacyProfileResource::make($pharmacy);
    }
}
