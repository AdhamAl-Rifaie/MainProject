<?php

namespace App\Domain\Pharmacies\Services;

use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class PharmacyAccess
{
    /** @param list<string> $eligibleRoles */
    public function resolve(User $user, ?string $selectedPharmacyId, array $eligibleRoles, bool $activeOnly = true): Pharmacy
    {
        abort_if($user->isDeveloper() || $user->suspended_at !== null, 403);

        $memberships = $user->pharmacies()->wherePivotIn('role', $eligibleRoles);
        if ($selectedPharmacyId !== null) {
            $memberships->whereKey($this->validateId($selectedPharmacyId));
        }

        if ($activeOnly) {
            $memberships->where('pharmacies.status', Pharmacy::ACTIVE);
        }

        $pharmacies = $memberships->limit(2)->get();
        abort_if($pharmacies->isEmpty(), 403, 'You do not have access to this pharmacy.');
        abort_if($pharmacies->count() > 1, 422, 'Select a pharmacy with the X-Pharmacy-ID header.');

        return $pharmacies->first();
    }

    /** @param list<string> $eligibleRoles */
    public function resolveForOperations(
        User $user,
        ?string $selectedPharmacyId,
        bool $activeOnly = true,
        array $eligibleRoles = Pharmacy::MEMBERSHIP_ROLES,
    ): Pharmacy {
        if (! $user->isDeveloper()) {
            return $this->resolve($user, $selectedPharmacyId, $eligibleRoles, $activeOnly);
        }

        Gate::forUser($user)->authorize('manage-pharmacies');
        abort_if($selectedPharmacyId === null, 422, 'Select a pharmacy with the X-Pharmacy-ID header.');

        $pharmacy = Pharmacy::findOrFail($this->validateId($selectedPharmacyId));
        abort_if($activeOnly && $pharmacy->status !== Pharmacy::ACTIVE, 403, 'This pharmacy is not active.');

        return $pharmacy;
    }

    private function validateId(string $selectedPharmacyId): int
    {
        $pharmacyId = filter_var($selectedPharmacyId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($pharmacyId === false, 422, 'Select a valid pharmacy.');

        return $pharmacyId;
    }
}
