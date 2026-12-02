<?php

namespace App\Domain\Pharmacies\Actions;

use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdatePharmacyProfile
{
    public function update(User $actor, Pharmacy $pharmacy, array $changes, bool $identity = false): Pharmacy
    {
        return DB::transaction(function () use ($actor, $pharmacy, $changes, $identity) {
            $current = Pharmacy::lockForUpdate()->findOrFail($pharmacy->id);
            $permissions = Gate::forUser(User::lockForUpdate()->findOrFail($actor->id));
            $permissions->authorize($identity ? 'editIdentity' : 'maintain', $current);
            $editable = $identity
                ? ['phone', 'email', ...Pharmacy::IDENTITY_FIELDS]
                : ['phone'];

            $current->forceFill(Arr::only($changes, $editable));
            if ($current->isDirty(Pharmacy::IDENTITY_FIELDS)) {
                $current->license()->delete();
                $current->forceFill(Pharmacy::APPROVAL_RESET + [
                    'status' => Pharmacy::PENDING, 'requires_license' => true,
                ]);
                $current->decisions()->create(['actor_id' => $actor->id, 'event' => 'identity_changed']);
            }
            $current->save();

            return $current;
        });
    }
}
