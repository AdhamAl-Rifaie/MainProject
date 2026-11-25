<?php

namespace App\Domain\Pharmacies\Actions;

use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdatePharmacyProfile
{
    public function update(User $actor, Pharmacy $pharmacy, array $changes): Pharmacy
    {
        return DB::transaction(function () use ($actor, $pharmacy, $changes) {
            $current = Pharmacy::lockForUpdate()->findOrFail($pharmacy->id);
            $permissions = Gate::forUser(User::lockForUpdate()->findOrFail($actor->id));
            $permissions->authorize('maintain', $current);
            $editable = $permissions->allows('onboard-pharmacies')
                ? ['phone', 'email', ...Pharmacy::IDENTITY_FIELDS]
                : ['phone'];

            $current->forceFill(Arr::only($changes, $editable));
            if ($current->isDirty(Pharmacy::IDENTITY_FIELDS)) {
                $current->forceFill(Pharmacy::APPROVAL_RESET + [
                    'status' => $current->status === Pharmacy::SUSPENDED ? Pharmacy::SUSPENDED : Pharmacy::PENDING,
                ]);
                $current->decisions()->create(['actor_id' => $actor->id, 'event' => 'identity_changed']);
            }
            $current->save();

            return $current;
        });
    }
}
