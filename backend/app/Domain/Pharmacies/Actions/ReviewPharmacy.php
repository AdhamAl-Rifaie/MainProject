<?php

namespace App\Domain\Pharmacies\Actions;

use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ReviewPharmacy
{
    public function verify(User $actor, Pharmacy $pharmacy, string $reason): Pharmacy
    {
        return $this->apply($actor, $pharmacy, 'verified', $reason, function (Pharmacy $current) {
            abort_if($current->status === Pharmacy::SUSPENDED || $current->platform_verified_at !== null, 409,
                'Only an unapproved pending or active pharmacy can be verified.');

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

            return ['status' => Pharmacy::PENDING] + Pharmacy::APPROVAL_RESET;
        });
    }

    private function apply(User $actor, Pharmacy $pharmacy, string $event, string $reason, callable $transition): Pharmacy
    {
        Gate::forUser($actor)->authorize('onboard-pharmacies');

        return DB::transaction(function () use ($actor, $pharmacy, $event, $reason, $transition) {
            $current = Pharmacy::lockForUpdate()->findOrFail($pharmacy->id);
            $current->forceFill($transition($current))->save();
            $current->decisions()->create(['actor_id' => $actor->id, 'event' => $event, 'reason' => $reason]);

            return $current;
        });
    }
}
