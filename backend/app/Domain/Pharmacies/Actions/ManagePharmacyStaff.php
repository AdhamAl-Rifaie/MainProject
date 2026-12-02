<?php

namespace App\Domain\Pharmacies\Actions;

use App\Domain\Pharmacies\Models\StaffInvitation;
use App\Domain\Pharmacies\Models\TeamActivity;
use App\Domain\Pharmacies\Services\PharmacyAccess;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ManagePharmacyStaff
{
    public function __construct(private PharmacyAccess $access) {}

    public function assign(User $actor, Pharmacy $pharmacy, int $account, string $role): void
    {
        Gate::forUser($actor)->authorize('manage-pharmacies');

        DB::transaction(function () use ($actor, $pharmacy, $account, $role) {
            $current = Pharmacy::lockForUpdate()->findOrFail($pharmacy->id);
            $user = User::lockForUpdate()->findOrFail($account);
            abort_if($user->isDeveloper() || $user->suspended_at !== null, 422, 'Select an enabled account eligible for pharmacy assignment.');
            $this->assignRole($current, $actor, $user, $role);

        });
    }

    public function unassign(User $actor, Pharmacy $pharmacy, User $user): void
    {
        Gate::forUser($actor)->authorize('manage-pharmacies');
        DB::transaction(function () use ($actor, $pharmacy, $user) {
            $current = Pharmacy::lockForUpdate()->findOrFail($pharmacy->id);
            $this->removeRole($current, $actor, $user->id);
        });
    }

    public function changeStaffStatus(User $actor, Pharmacy $pharmacy, User $user, bool $suspended): void
    {
        Gate::forUser($actor)->authorize('manage-pharmacies');
        DB::transaction(function () use ($actor, $pharmacy, $user, $suspended) {
            $current = Pharmacy::lockForUpdate()->findOrFail($pharmacy->id);
            $member = User::lockForUpdate()->findOrFail($user->id);
            $membership = $current->users()->whereKey($member->id)->first();
            abort_unless(! $member->isDeveloper() && $membership, 404);

            if ($suspended && $member->suspended_at === null) {
                $member->forceFill([
                    'suspended_at' => now(),
                    'session_version' => $member->session_version + 1,
                ])->save();
                $member->tokens()->delete();
                TeamActivity::record($current, $actor, $member, 'suspended', $membership->pivot->role);
            }
            if (! $suspended && $member->suspended_at !== null) {
                $member->forceFill(['suspended_at' => null])->save();
                TeamActivity::record($current, $actor, $member, 'enabled', $membership->pivot->role);
            }
        });
    }

    public function enable(User $actor, User $member): void
    {
        Gate::forUser($actor)->authorize('manage-pharmacies');
        abort_if($member->isDeveloper(), 404);
        DB::transaction(function () use ($actor, $member) {
            $updated = User::whereKey($member->id)->whereNotNull('suspended_at')->update(['suspended_at' => null]);
            if ($updated === 1) {
                TeamActivity::record(null, $actor, $member, 'enabled');
            }
        });
    }

    public function appointMember(User $owner, ?string $pharmacyId, string $email, string $role): void
    {
        abort_unless(in_array($role, Pharmacy::OPERATOR_ROLES, true), 422);
        DB::transaction(function () use ($owner, $pharmacyId, $email, $role): void {
            $pharmacy = $this->lockOwnedPharmacy($owner, $pharmacyId);
            abort_if($pharmacy->status === Pharmacy::SUSPENDED, 403);
            $manager = User::where('email', $email)->whereNull('suspended_at')
                ->where('role', '!=', User::ROLE_DEVELOPER)->lockForUpdate()->first();
            if (! $manager || $pharmacy->users()->whereKey($manager->id)->wherePivot('role', User::ROLE_OWNER)->exists()) {
                throw ValidationException::withMessages(['email' => 'Select an eligible active account.']);
            }
            $this->assignRole($pharmacy, $owner, $manager, $role);
        }, 3);
    }

    public function removeManager(User $owner, ?string $pharmacyId, int $managerId): void
    {
        $this->removeTeamMember($owner, $pharmacyId, $managerId, User::ROLE_ADMIN);
    }

    public function removeStaff(User $owner, ?string $pharmacyId, int $staffId): void
    {
        $this->removeTeamMember($owner, $pharmacyId, $staffId, User::ROLE_STAFF);
    }

    private function removeTeamMember(User $owner, ?string $pharmacyId, int $memberId, string $role): void
    {
        DB::transaction(function () use ($owner, $pharmacyId, $memberId, $role): void {
            $pharmacy = $this->lockOwnedPharmacy($owner, $pharmacyId);
            abort_unless($this->removeRole($pharmacy, $owner, $memberId, $role), 404);
        }, 3);
    }

    public function lockOwnedPharmacy(User $owner, ?string $pharmacyId): Pharmacy
    {
        $assigned = $this->access->resolve($owner, $pharmacyId, [User::ROLE_OWNER], activeOnly: false);
        $pharmacy = Pharmacy::lockForUpdate()->findOrFail($assigned->id);
        Gate::forUser(User::lockForUpdate()->findOrFail($owner->id))->authorize('confirm', $pharmacy);

        return $pharmacy;
    }

    private function assignRole(Pharmacy $pharmacy, User $actor, User $member, string $role): void
    {
        $existing = $pharmacy->users()->whereKey($member->id)->first();
        if ($existing?->pivot->role === $role) {
            return;
        }

        $pharmacy->users()->syncWithoutDetaching([$member->id => ['role' => $role]]);
        if ($existing?->pivot->role === User::ROLE_OWNER) {
            $this->revokeInvitations($pharmacy, $member);
        }
        TeamActivity::record($pharmacy, $actor, $member, 'assigned', $role);
    }

    private function removeRole(Pharmacy $pharmacy, User $actor, int $memberId, ?string $role = null): bool
    {
        $members = $pharmacy->users();
        if ($role !== null) {
            $members->wherePivot('role', $role);
        }
        $member = $members->find($memberId);
        if ($member === null) {
            return false;
        }

        $members->detach($memberId);
        if ($member->pivot->role === User::ROLE_OWNER) {
            $this->revokeInvitations($pharmacy, $member);
        }
        TeamActivity::record($pharmacy, $actor, $member, 'removed', $member->pivot->role);

        return true;
    }

    private function revokeInvitations(Pharmacy $pharmacy, User $owner): void
    {
        StaffInvitation::where('pharmacy_id', $pharmacy->id)->where('invited_by', $owner->id)
            ->whereNull('accepted_at')->whereNull('revoked_at')->update(['revoked_at' => now()]);
    }
}
