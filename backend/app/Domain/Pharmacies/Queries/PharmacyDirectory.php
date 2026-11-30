<?php

namespace App\Domain\Pharmacies\Queries;

use App\Domain\Pharmacies\Services\PharmacyAccess;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;

class PharmacyDirectory
{
    public function all(User $actor, ?string $status = null): LengthAwarePaginator
    {
        abort_unless(Gate::forUser($actor)->any(['manage-pharmacies', 'onboard-pharmacies']), 403);

        return Pharmacy::when($status, fn ($query) => $query->where('status', $status))->latest('id')->paginate(20);
    }

    public function assignedTo(User $actor): LengthAwarePaginator
    {
        abort_if($actor->isDeveloper() || $actor->suspended_at !== null, 403);

        return $actor->pharmacies()->orderBy('pharmacies.name')->paginate(20);
    }

    public function staff(User $actor, Pharmacy $pharmacy): LengthAwarePaginator
    {
        abort_unless(Gate::forUser($actor)->any(['manage-pharmacies', 'onboard-pharmacies']), 403);

        return $this->members($pharmacy);
    }

    public function ownerTeam(User $actor, ?string $pharmacyId, PharmacyAccess $access): LengthAwarePaginator
    {
        return $this->members($access->resolve($actor, $pharmacyId, [User::ROLE_OWNER], activeOnly: false));
    }

    public function assignmentCandidate(User $actor, ?string $email): ?User
    {
        Gate::forUser($actor)->authorize('manage-pharmacies');

        if ($email === null) {
            return null;
        }

        return User::where('email', $email)->where('role', '!=', User::ROLE_DEVELOPER)
            ->whereNull('suspended_at')->first(['id', 'name', 'email', 'email_verified_at']);
    }

    public function suspendedStaff(User $actor): Paginator
    {
        Gate::forUser($actor)->authorize('manage-pharmacies');

        return User::whereNotNull('suspended_at')->where('role', '!=', User::ROLE_DEVELOPER)
            ->orderBy('id')->simplePaginate(20, ['id', 'name', 'email'], 'suspended_page');
    }

    private function members(Pharmacy $pharmacy): LengthAwarePaginator
    {
        return $pharmacy->users()->orderBy('users.id')
            ->paginate(20, ['users.id', 'users.name', 'users.email', 'users.suspended_at']);
    }
}
