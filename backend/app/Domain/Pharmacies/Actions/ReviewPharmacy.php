<?php

namespace App\Domain\Pharmacies\Actions;

use App\Domain\Pharmacies\Models\PharmacyLicense;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ReviewPharmacy
{
    public function verify(User $actor, Pharmacy $pharmacy, string $reason, ?int $licenseId = null): Pharmacy
    {
        return $this->apply($actor, $pharmacy, 'verified', $reason, function (Pharmacy $current) use ($actor, $licenseId) {
            abort_if($current->status === Pharmacy::SUSPENDED || $current->platform_verified_at !== null, 409,
                'Only an unapproved pending or active pharmacy can be verified.');

            if ($current->requires_license || $licenseId !== null) {
                $license = $current->license()->first(['id', 'status']);
                abort_unless($licenseId !== null && $license?->id === $licenseId && $license->status === PharmacyLicense::PENDING,
                    409, 'اختر مستند الترخيص الحالي قيد المراجعة قبل اعتماد الصيدلية.');
                $license->update([
                    'status' => PharmacyLicense::APPROVED, 'reviewed_by' => $actor->id, 'reviewed_at' => now(),
                ]);
            }

            return ['platform_verified_at' => now()];
        });
    }

    public function suspend(User $actor, Pharmacy $pharmacy, string $reason): Pharmacy
    {
        return $this->apply($actor, $pharmacy, 'suspended', $reason, function (Pharmacy $current) {
            abort_if($current->status === Pharmacy::SUSPENDED
                || ($current->status !== Pharmacy::ACTIVE && $current->platform_verified_at === null), 409,
                'Only an active or platform-approved pharmacy can be suspended.');

            return ['status' => Pharmacy::SUSPENDED] + Pharmacy::APPROVAL_RESET;
        });
    }

    public function reopen(User $actor, Pharmacy $pharmacy, string $reason): Pharmacy
    {
        return $this->apply($actor, $pharmacy, 'reopened', $reason, function (Pharmacy $current) {
            abort_unless($current->status === Pharmacy::SUSPENDED, 409, 'Only a suspended pharmacy can be reopened.');
            $current->license()->delete();

            return ['status' => Pharmacy::PENDING] + Pharmacy::APPROVAL_RESET;
        });
    }

    private function apply(User $actor, Pharmacy $pharmacy, string $event, string $reason, callable $transition): Pharmacy
    {
        Gate::forUser($actor)->authorize('review-pharmacies');

        return DB::transaction(function () use ($actor, $pharmacy, $event, $reason, $transition) {
            $current = Pharmacy::lockForUpdate()->findOrFail($pharmacy->id);
            Gate::forUser(User::lockForUpdate()->findOrFail($actor->id))->authorize('review-pharmacies');
            $current->forceFill($transition($current))->save();
            $current->decisions()->create(['actor_id' => $actor->id, 'event' => $event, 'reason' => $reason]);

            return $current;
        });
    }
}
