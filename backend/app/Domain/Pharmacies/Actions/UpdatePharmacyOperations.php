<?php

namespace App\Domain\Pharmacies\Actions;

use App\Domain\Pharmacies\Services\WeeklyPharmacyHours;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdatePharmacyOperations
{
    public function __construct(private WeeklyPharmacyHours $hours) {}

    public function update(User $actor, Pharmacy $pharmacy, array $changes): Pharmacy
    {
        return DB::transaction(function () use ($actor, $pharmacy, $changes) {
            $current = Pharmacy::lockForUpdate()->findOrFail($pharmacy->id);
            Gate::forUser(User::lockForUpdate()->findOrFail($actor->id))->authorize('maintain', $current);

            if (isset($changes['operating_hours'])) {
                $this->hours->validate($changes['operating_hours']);
                $changes['operating_hours'] = array_map(
                    fn (array $window) => ['weekday' => (int) $window['weekday']] + $window,
                    $changes['operating_hours'],
                );
            }

            $current->forceFill(Arr::only($changes, ['operating_hours', 'accepting_requests', 'delivery_enabled']))->save();

            return $current;
        });
    }
}
