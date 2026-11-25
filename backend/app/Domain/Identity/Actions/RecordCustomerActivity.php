<?php

namespace App\Domain\Identity\Actions;

use App\Models\User;

class RecordCustomerActivity
{
    public function record(User $user): void
    {
        $timestamp = now();
        $cutoff = $timestamp->copy()->subMinute();
        if ($user->role !== User::ROLE_CUSTOMER || $user->last_active_at?->gte($cutoff)) {
            return;
        }

        User::whereKey($user->id)
            ->whereNull('suspended_at')
            ->where(fn ($query) => $query->whereNull('last_active_at')->orWhere('last_active_at', '<', $cutoff))
            ->update(['last_active_at' => $timestamp]);
    }
}
