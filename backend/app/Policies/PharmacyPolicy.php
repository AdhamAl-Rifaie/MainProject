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

    public function onboard(User $actor): bool
    {
        return $actor->role === User::ROLE_ADMIN && $actor->suspended_at === null;
    }

    public function maintain(User $actor, Pharmacy $pharmacy): bool
    {
        return $this->onboard($actor) || (
            ! $actor->isDeveloper()
            && $actor->suspended_at === null
            && $pharmacy->status !== Pharmacy::SUSPENDED
            && $pharmacy->users()->whereKey($actor->id)->wherePivotIn('role', Pharmacy::MEMBERSHIP_ROLES)->exists()
        );
    }

    public function confirm(User $actor, Pharmacy $pharmacy): bool
    {
        return ! $actor->isDeveloper()
            && $actor->suspended_at === null
            && $pharmacy->users()->whereKey($actor->id)->wherePivot('role', User::ROLE_OWNER)->exists();
    }
}
