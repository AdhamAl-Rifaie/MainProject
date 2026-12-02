<?php

namespace App\Domain\Pharmacies\Actions;

use App\Domain\Pharmacies\Models\PharmacyLicense;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ManagePharmacyLicense
{
    public function ownerSummary(User $actor, Pharmacy $pharmacy): ?PharmacyLicense
    {
        Gate::forUser($actor)->authorize('confirm', $pharmacy);

        return $pharmacy->license()->first(PharmacyLicense::SUMMARY_COLUMNS);
    }

    public function adminSummary(User $actor, Pharmacy $pharmacy): ?PharmacyLicense
    {
        Gate::forUser($actor)->authorize('review-pharmacies');

        return $pharmacy->license()->first(PharmacyLicense::SUMMARY_COLUMNS);
    }

    public function submit(User $actor, Pharmacy $pharmacy, UploadedFile $file, ?string $reference): PharmacyLicense
    {
        $content = $file->get();
        $mime = $file->getMimeType();
        abort_unless(is_string($content) && isset(PharmacyLicense::EXTENSIONS[$mime]), 422, 'تعذّر قراءة مستند الترخيص.');
        $checksum = hash('sha256', $content);

        return DB::transaction(function () use ($actor, $pharmacy, $content, $mime, $checksum, $reference) {
            $current = Pharmacy::lockForUpdate()->findOrFail($pharmacy->id);
            $permissions = Gate::forUser(User::lockForUpdate()->findOrFail($actor->id));
            $permissions->authorize('confirm', $current);
            abort_if($current->status === Pharmacy::SUSPENDED || $current->platform_verified_at !== null, 409,
                'أرسل المستند قبل الاعتماد أو بعد إعادة فتح المراجعة.');

            $previous = $current->license()->first([...PharmacyLicense::SUMMARY_COLUMNS, 'checksum']);
            if ($previous?->status === PharmacyLicense::PENDING && $previous->checksum === $checksum
                && $previous->reference === $reference) {
                return $previous;
            }

            $current->license()->delete();
            $current->forceFill(['requires_license' => true])->save();

            return $current->license()->create([
                'submitted_by' => $actor->id,
                'reference' => $reference,
                'document' => base64_encode($content),
                'mime' => $mime,
                'checksum' => $checksum,
                'status' => PharmacyLicense::PENDING,
            ]);
        }, 3);
    }

    public function document(User $actor, Pharmacy $pharmacy, int $licenseId): PharmacyLicense
    {
        Gate::forUser($actor)->authorize('review-pharmacies');

        return $pharmacy->license()->findOrFail($licenseId, ['id', 'document', 'mime']);
    }

    public function reject(User $actor, Pharmacy $pharmacy, int $licenseId, string $reason): PharmacyLicense
    {
        return DB::transaction(function () use ($actor, $pharmacy, $licenseId, $reason) {
            $current = Pharmacy::lockForUpdate()->findOrFail($pharmacy->id);
            Gate::forUser(User::lockForUpdate()->findOrFail($actor->id))->authorize('review-pharmacies');
            abort_if($current->status === Pharmacy::SUSPENDED, 409);
            $license = $current->license()->first(PharmacyLicense::SUMMARY_COLUMNS);
            abort_unless($license?->id === $licenseId && $license->status === PharmacyLicense::PENDING, 409);
            $license->update([
                'status' => PharmacyLicense::REJECTED, 'review_note' => $reason,
                'reviewed_by' => $actor->id, 'reviewed_at' => now(),
            ]);

            return $license;
        }, 3);
    }
}
