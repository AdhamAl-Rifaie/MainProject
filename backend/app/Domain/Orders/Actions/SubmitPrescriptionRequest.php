<?php

namespace App\Domain\Orders\Actions;

use App\Domain\Orders\Models\PrescriptionRequest;
use App\Domain\Pharmacies\Services\PharmacyEligibility;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class SubmitPrescriptionRequest
{
    public function __construct(private PharmacyEligibility $eligibility) {}

    public function submit(User $customer, int $pharmacyId, string $key, UploadedFile $file): PrescriptionRequest
    {
        $image = $file->get();
        abort_if($image === false, 422, 'The image could not be read.');
        $hash = hash('sha256', $image);

        return DB::transaction(function () use ($customer, $pharmacyId, $key, $file, $image, $hash) {
            $customer = User::query()->lockForUpdate()->findOrFail($customer->id);
            abort_unless($customer->role === User::ROLE_CUSTOMER && $customer->suspended_at === null, 403);
            $existing = PrescriptionRequest::query()
                ->where('customer_id', $customer->id)
                ->where('submission_key', $key)
                ->first([...PrescriptionRequest::SUMMARY_COLUMNS, 'pharmacy_id', 'image_hash']);
            if ($existing !== null) {
                abort_unless((int) $existing->pharmacy_id === $pharmacyId && $existing->image_hash === $hash, 409);

                return $existing;
            }

            $pharmacy = Pharmacy::query()->lockForUpdate()->findOrFail($pharmacyId);
            abort_unless($this->eligibility->canReceiveNewRequests($pharmacy, now()), 409, 'The pharmacy is not accepting requests.');

            return PrescriptionRequest::create([
                'customer_id' => $customer->id,
                'pharmacy_id' => $pharmacy->id,
                'pharmacy_name' => $pharmacy->name,
                'submission_key' => $key,
                'image_mime' => $file->getMimeType(),
                'image_hash' => $hash,
                'image' => base64_encode($image),
            ]);
        }, 3);
    }
}
