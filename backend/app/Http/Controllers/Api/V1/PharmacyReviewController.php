<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Pharmacies\Actions\ReviewPharmacy;
use App\Http\Requests\Pharmacies\ReviewPharmacyRequest;
use App\Http\Resources\PharmacyProfileResource;
use App\Models\Pharmacy;

class PharmacyReviewController
{
    public function __construct(private ReviewPharmacy $review) {}

    public function verify(ReviewPharmacyRequest $request, Pharmacy $pharmacy): PharmacyProfileResource
    {
        return PharmacyProfileResource::make($this->review->verify($request->user(), $pharmacy, $request->validated('reason')));
    }

    public function suspend(ReviewPharmacyRequest $request, Pharmacy $pharmacy): PharmacyProfileResource
    {
        return PharmacyProfileResource::make($this->review->suspend($request->user(), $pharmacy, $request->validated('reason')));
    }

    public function reopen(ReviewPharmacyRequest $request, Pharmacy $pharmacy): PharmacyProfileResource
    {
        return PharmacyProfileResource::make($this->review->reopen($request->user(), $pharmacy, $request->validated('reason')));
    }
}
