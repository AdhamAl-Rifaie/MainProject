<?php

namespace App\Domain\Pharmacies\Services;

use App\Models\Pharmacy;
use App\Models\User;

class PharmacyAccess
{
    /** @param list<string> $eligibleRoles */
    public function resolve(User $user, ?string $selectedPharmacyId, array $eligibleRoles, bool $activeOnly = true): Pharmacy
    {
        abort_if($user->isDeveloper() || $user->suspended_at !== null, 403);

        $memberships = $user->pharmacies()->wherePivotIn('role', $eligibleRoles);
        if ($selectedPharmacyId !== null) {
            $pharmacyId = filter_var($selectedPharmacyId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            abort_if($pharmacyId === false, 422, 'Select a valid pharmacy.');
            $memberships->whereKey($pharmacyId);
        }

        if ($activeOnly) {
            $memberships->where('pharmacies.status', Pharmacy::ACTIVE);
        }

        $pharmacies = $memberships->limit(2)->get();
        abort_if($pharmacies->isEmpty(), 403, 'You do not have access to this pharmacy.');
        abort_if($pharmacies->count() > 1, 422, 'Select a pharmacy with the X-Pharmacy-ID header.');

        return $pharmacies->first();
    }
}
