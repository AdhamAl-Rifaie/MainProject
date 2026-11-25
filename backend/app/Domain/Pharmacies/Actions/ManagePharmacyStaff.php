<?php

namespace App\Domain\Pharmacies\Actions;

use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ManagePharmacyStaff
{
    public function assign(User $actor, Pharmacy $pharmacy, int $userId, string $role): void
    {
        abort_unless(Gate::forUser($actor)->any(['manage-pharmacies', 'onboard-pharmacies']), 403);
        DB::transaction(function () use ($pharmacy, $userId, $role) {
            $current = Pharmacy::lockForUpdate()->findOrFail($pharmacy->id);
            $user = User::lockForUpdate()->findOrFail($userId);
            abort_if($user->isDeveloper() || $user->suspended_at !== null, 422, 'Select an enabled account eligible for pharmacy assignment.');
            $current->users()->syncWithoutDetaching([$user->id => ['role' => $role]]);
        });
    }

    public function unassign(User $actor, Pharmacy $pharmacy, User $user): void
    {
        abort_unless(Gate::forUser($actor)->any(['manage-pharmacies', 'onboard-pharmacies']), 403);
        DB::transaction(function () use ($pharmacy, $user) {
            Pharmacy::lockForUpdate()->findOrFail($pharmacy->id)->users()->detach($user->id);
        });
    }

    public function changeStaffStatus(User $actor, Pharmacy $pharmacy, User $user, bool $suspended): void
    {
        Gate::forUser($actor)->authorize('manage-pharmacies');
        DB::transaction(function () use ($pharmacy, $user, $suspended) {
            $current = Pharmacy::lockForUpdate()->findOrFail($pharmacy->id);
            $member = User::lockForUpdate()->findOrFail($user->id);
            abort_unless(! $member->isDeveloper() && $current->users()->whereKey($member->id)->exists(), 404);

            if ($suspended && $member->suspended_at === null) {
                $member->forceFill([
                    'suspended_at' => now(),
                    'session_version' => $member->session_version + 1,
                ])->save();
                $member->tokens()->delete();
            }
            if (! $suspended && $member->suspended_at !== null) {
                $member->forceFill(['suspended_at' => null])->save();
            }
        });
    }

    public function enable(User $actor, User $member): void
    {
        Gate::forUser($actor)->authorize('manage-pharmacies');
        abort_if($member->isDeveloper(), 404);
        User::whereKey($member->id)->whereNotNull('suspended_at')->update(['suspended_at' => null]);
    }
}
