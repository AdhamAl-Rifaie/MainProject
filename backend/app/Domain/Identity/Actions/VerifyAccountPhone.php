<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Services\SmsVerification;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class VerifyAccountPhone
{
    public function __construct(private SmsVerification $sms) {}

    public function send(User $user, string $phone, string $password): void
    {
        if (! $user->hasVerifiedEmail() || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages(['password' => 'أكّد بريدك الإلكتروني وأدخل كلمة المرور الحالية.']);
        }

        $this->ensureAvailable($user, $phone);
        $sid = $this->sms->start($phone);
        $updated = User::whereKey($user->id)->where('session_version', $user->session_version)
            ->whereNull('suspended_at')->update([
                'pending_phone' => $phone,
                'phone_verification_sid' => $sid,
                'phone_verification_expires_at' => now()->addMinutes(10),
            ]);
        abort_unless($updated === 1, 401);
    }

    public function confirm(User $user, string $code): void
    {
        $sid = $user->phone_verification_sid;
        if ($sid === null || ! $user->phone_verification_expires_at?->isFuture() || ! $this->sms->check($sid, $code)) {
            throw ValidationException::withMessages(['code' => 'رمز التأكيد غير صالح أو انتهت صلاحيته.']);
        }

        try {
            DB::transaction(function () use ($user, $sid) {
                $account = User::lockForUpdate()->findOrFail($user->id);
                abort_unless($account->session_version === $user->session_version && $account->suspended_at === null, 401);
                abort_unless($account->phone_verification_sid === $sid && $account->phone_verification_expires_at?->isFuture(), 409);
                $this->ensureAvailable($account, $account->pending_phone);
                $account->forceFill([
                    'verified_phone' => $account->pending_phone,
                    'pending_phone' => null,
                    'phone_verification_sid' => null,
                    'phone_verification_expires_at' => null,
                ])->save();
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['phone' => 'رقم الهاتف غير متاح.']);
        }
    }

    private function ensureAvailable(User $user, string $phone): void
    {
        if (User::where('verified_phone', $phone)->whereKeyNot($user->id)->exists()) {
            throw ValidationException::withMessages(['phone' => 'رقم الهاتف غير متاح.']);
        }
    }
}
