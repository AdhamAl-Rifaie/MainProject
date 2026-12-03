<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Orders\Actions\SubmitPrescriptionRequest;
use App\Domain\Orders\Models\PrescriptionRequest;
use App\Domain\Pharmacies\Services\PharmacyAccess;
use App\Http\Requests\Orders\ReviewPrescriptionRequest;
use App\Http\Requests\Orders\StorePrescriptionRequest;
use App\Http\Resources\Orders\PrescriptionRequestResource;
use App\Models\Pharmacy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;

class PrescriptionRequestController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return PrescriptionRequestResource::collection(PrescriptionRequest::query()
            ->where('customer_id', $request->user()->id)
            ->latest('id')->paginate(20, PrescriptionRequest::SUMMARY_COLUMNS));
    }

    public function store(StorePrescriptionRequest $request, SubmitPrescriptionRequest $submit): PrescriptionRequestResource
    {
        return new PrescriptionRequestResource($submit->submit(
            $request->user(), (int) $request->validated('pharmacy_id'),
            $request->validated('submission_key'), $request->file('image'),
        ));
    }

    public function queue(Request $request, PharmacyAccess $access): AnonymousResourceCollection
    {
        return PrescriptionRequestResource::collection($this->forPharmacy($request, $access)
            ->latest('id')->paginate(20, PrescriptionRequest::SUMMARY_COLUMNS));
    }

    public function image(Request $request, PharmacyAccess $access, int $id): Response
    {
        $prescription = $this->forPharmacy($request, $access)->findOrFail($id, ['image', 'image_mime']);

        return response(base64_decode($prescription->image), 200, [
            'Content-Type' => $prescription->image_mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function review(ReviewPrescriptionRequest $request, PharmacyAccess $access, int $id): PrescriptionRequestResource
    {
        $query = $this->forPharmacy($request, $access)->whereKey($id);
        $query->firstOrFail(['id']);
        $updated = (clone $query)->whereNull('reviewed_at')->update([
            'review' => Crypt::encryptString($request->validated('review')),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        abort_unless($updated === 1, 409, 'This prescription has already been reviewed.');

        return new PrescriptionRequestResource($query->firstOrFail(PrescriptionRequest::SUMMARY_COLUMNS));
    }

    private function forPharmacy(Request $request, PharmacyAccess $access): Builder
    {
        $pharmacy = $access->resolveForOperations(
            $request->user(), $request->header('X-Pharmacy-ID'), eligibleRoles: Pharmacy::MANAGEMENT_ROLES,
        );

        return PrescriptionRequest::query()->where('pharmacy_id', $pharmacy->id);
    }
}
