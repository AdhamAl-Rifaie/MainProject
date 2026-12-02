<?php

namespace App\Domain\Pharmacies\Actions;

use App\Domain\Pharmacies\Models\TeamActivity;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PharmacyLifecycle
{
    public const REVIEW_STATUSES = [Pharmacy::PENDING, Pharmacy::SUSPENDED];

    public function create(User $actor, array $details): Pharmacy
    {
        Gate::forUser($actor)->authorize('manage-pharmacies');

        return Pharmacy::create(Arr::only($details, ['name', 'address', 'email', 'phone']));
    }

    public function registerOwned(User $actor, array $details): Pharmacy
    {
        return DB::transaction(function () use ($actor, $details) {
            $owner = User::lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($owner)->authorize('register-owned-pharmacy');
            $pharmacy = new Pharmacy(Arr::only($details, ['email', 'phone']));
            $pharmacy->forceFill(Arr::only($details, Pharmacy::IDENTITY_FIELDS) + ['requires_license' => true])->save();
            $pharmacy->users()->attach($owner->id, ['role' => User::ROLE_OWNER]);
            TeamActivity::record($pharmacy, $owner, $owner, 'assigned', User::ROLE_OWNER);

            return $pharmacy;
        });
    }

    public function archive(User $actor, Pharmacy $pharmacy): void
    {
        Gate::forUser($actor)->authorize('manage-pharmacies');
        $pharmacy->delete();
    }

    public function changeStatus(User $actor, Pharmacy $pharmacy, string $status): Pharmacy
    {
        Gate::forUser($actor)->authorize('manage-pharmacies');
        abort_unless(in_array($status, self::REVIEW_STATUSES, true), 422);

        return DB::transaction(function () use ($actor, $pharmacy, $status) {
            $current = Pharmacy::lockForUpdate()->findOrFail($pharmacy->id);
            abort_if($status === Pharmacy::PENDING && $current->status === Pharmacy::ACTIVE, 409, 'Suspend the pharmacy before requesting reconfirmation.');
            if ($current->status !== $status) {
                if ($status === Pharmacy::PENDING) {
                    $current->license()->delete();
                }
                $current->forceFill(['status' => $status] + Pharmacy::APPROVAL_RESET)->save();
                $current->decisions()->create([
                    'actor_id' => $actor->id,
                    'event' => $status === Pharmacy::SUSPENDED ? 'suspended' : 'reopened',
                ]);
            }

            return $current;
        });
    }

    public function confirm(User $actor, Pharmacy $pharmacy): Pharmacy
    {
        return DB::transaction(function () use ($actor, $pharmacy) {
            $current = Pharmacy::lockForUpdate()->findOrFail($pharmacy->id);
            $owner = User::lockForUpdate()->findOrFail($actor->id);
            abort_unless(Gate::forUser($owner)->allows('confirm', $current), 403);

            abort_if($current->status === Pharmacy::SUSPENDED, 409, 'The developer must reopen the pharmacy for confirmation.');
            if ($current->status === Pharmacy::PENDING) {
                abort_if($current->requires_license && $current->platform_verified_at === null, 409,
                    'تنتظر هذه الصيدلية اعتماد المنصة أولًا.');
                $current->forceFill([
                    'status' => Pharmacy::ACTIVE,
                    'confirmed_by' => $owner->id,
                    'confirmed_at' => now(),
                ])->save();
            }

            return $current;
        });
    }
}
