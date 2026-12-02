<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Pharmacies\Actions\ManagePharmacyLicense;
use App\Domain\Pharmacies\Models\PharmacyLicense;
use App\Domain\Pharmacies\Services\PharmacyAccess;
use App\Http\Requests\Pharmacies\ReviewPharmacyRequest;
use App\Http\Requests\Pharmacies\SubmitPharmacyLicenseRequest;
use App\Http\Resources\PharmacyLicenseResource;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PharmacyLicenseController
{
    public function __construct(private ManagePharmacyLicense $licenses, private PharmacyAccess $access) {}

    public function ownerLicense(Request $request): JsonResponse
    {
        return $this->summary($this->licenses->ownerSummary($request->user(), $this->ownerBranch($request)));
    }

    public function submitOwner(SubmitPharmacyLicenseRequest $request): JsonResponse
    {
        $license = $this->licenses->submit(
            $request->user(), $this->ownerBranch($request), $request->file('document'), $request->validated('reference'),
        );

        return $this->summary($license, $license->wasRecentlyCreated ? 201 : 200);
    }

    public function adminLicense(Request $request, Pharmacy $pharmacy): JsonResponse
    {
        return $this->summary($this->licenses->adminSummary($request->user(), $pharmacy));
    }

    public function download(Request $request, Pharmacy $pharmacy, int $licenseId): Response
    {
        $license = $this->licenses->document($request->user(), $pharmacy, $licenseId);
        $extension = PharmacyLicense::EXTENSIONS[$license->mime];

        return response(base64_decode($license->document), 200, [
            'Content-Type' => $license->mime,
            'Content-Disposition' => "attachment; filename=pharmacy-license.$extension",
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function reject(ReviewPharmacyRequest $request, Pharmacy $pharmacy, int $licenseId): JsonResponse
    {
        return $this->summary($this->licenses->reject($request->user(), $pharmacy, $licenseId, $request->validated('reason')));
    }

    private function ownerBranch(Request $request): Pharmacy
    {
        return $this->access->resolve($request->user(), $request->header('X-Pharmacy-ID'), [User::ROLE_OWNER], activeOnly: false);
    }

    private function summary(?PharmacyLicense $license, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $license ? PharmacyLicenseResource::make($license) : null], $status, [
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
