<?php

namespace App\Domain\Pharmacies\Actions;

use App\Domain\Pharmacies\Services\PharmacyAccess;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ManagePharmacyStaff
{
    public function __construct(private PharmacyAccess $access) {}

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

    public function appointManager(User $owner, ?string $pharmacyId, string $email): void
    {
        DB::transaction(function () use ($owner, $pharmacyId, $email): void {
            $pharmacy = $this->lockOwnedPharmacy($owner, $pharmacyId);
            $manager = User::where('email', $email)->whereNull('suspended_at')
                ->where('role', '!=', User::ROLE_DEVELOPER)->lockForUpdate()->first();
            if (! $manager || $pharmacy->users()->whereKey($manager->id)->wherePivot('role', User::ROLE_OWNER)->exists()) {
                throw ValidationException::withMessages(['email' => 'Select an eligible active account.']);
            }
            $pharmacy->users()->syncWithoutDetaching([$manager->id => ['role' => User::ROLE_ADMIN]]);
        }, 3);
    }

    public function removeManager(User $owner, ?string $pharmacyId, int $managerId): void
    {
        DB::transaction(function () use ($owner, $pharmacyId, $managerId): void {
            $pharmacy = $this->lockOwnedPharmacy($owner, $pharmacyId);
            $removed = $pharmacy->users()->wherePivot('role', User::ROLE_ADMIN)->detach($managerId);
            abort_if($removed === 0, 404);
        }, 3);
    }

    private function lockOwnedPharmacy(User $owner, ?string $pharmacyId): Pharmacy
    {
        $assigned = $this->access->resolve($owner, $pharmacyId, [User::ROLE_OWNER], activeOnly: false);
        $pharmacy = Pharmacy::lockForUpdate()->findOrFail($assigned->id);
        abort_unless($pharmacy->users()->whereKey($owner->id)->wherePivot('role', User::ROLE_OWNER)->exists(), 403);

        return $pharmacy;
    }
}
