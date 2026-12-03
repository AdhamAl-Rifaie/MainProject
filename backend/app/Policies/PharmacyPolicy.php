<?php

namespace App\Policies;

use App\Models\Pharmacy;
use App\Models\User;

class PharmacyPolicy
{
    public function manage(User $actor): bool
    {
        return $actor->isDeveloper() && $actor->suspended_at === null;
    }

    public function review(User $actor): bool
    {
        return $actor->role === User::ROLE_ADMIN && $actor->suspended_at === null;
    }

    public function maintain(User $actor, Pharmacy $pharmacy): bool
    {
        return $actor->suspended_at === null
            && $pharmacy->status !== Pharmacy::SUSPENDED
            && ($this->manage($actor)
                || $pharmacy->users()->whereKey($actor->id)->wherePivotIn('role', Pharmacy::MANAGEMENT_ROLES)->exists());
    }

    public function advanceOrders(User $actor, Pharmacy $pharmacy): bool
    {
        return $pharmacy->status === Pharmacy::ACTIVE
            && $actor->suspended_at === null
            && ($this->manage($actor)
                || $pharmacy->users()->whereKey($actor->id)->wherePivotIn('role', Pharmacy::MEMBERSHIP_ROLES)->exists());
    }

    public function register(User $actor): bool
    {
        return ! $actor->isDeveloper()
            && $actor->suspended_at === null
            && ($actor->role === User::ROLE_OWNER || $actor->pharmacies()->wherePivot('role', User::ROLE_OWNER)->exists());
    }

    public function editIdentity(User $actor, Pharmacy $pharmacy): bool
    {
        return $pharmacy->status !== Pharmacy::SUSPENDED && ($this->manage($actor) || $this->confirm($actor, $pharmacy));
    }

    public function confirm(User $actor, Pharmacy $pharmacy): bool
    {
        return ! $actor->isDeveloper()
            && $actor->suspended_at === null
            && $pharmacy->users()->whereKey($actor->id)->wherePivot('role', User::ROLE_OWNER)->exists();
    }
}
