<?php

namespace App\Domain\Identity\Actions;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class RecoverPassword
{
    public function send(string $email): void
    {
        Password::sendResetLink(['email' => $email, 'suspended_at' => null]);
    }

    public function reset(array $credentials): bool
    {
        return DB::transaction(function () use ($credentials) {
            $user = User::where('email', $credentials['email'])->whereNull('suspended_at')->lockForUpdate()->first();
            if ($user === null) {
                return false;
            }

            return Password::reset($credentials + ['suspended_at' => null], function (User $account, string $password) {
                $account->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                    'session_version' => $account->session_version + 1,
                    'pending_phone' => null,
                    'phone_verification_sid' => null,
                    'phone_verification_expires_at' => null,
                ])->save();
                $account->tokens()->delete();
                event(new PasswordReset($account));
            }) === Password::PASSWORD_RESET;
        });
    }
}
