<?php

namespace App\Domain\Pharmacies\Actions;

use App\Domain\Pharmacies\Models\StaffInvitation;
use App\Domain\Pharmacies\Models\TeamActivity;
use App\Domain\Pharmacies\Notifications\JoinPharmacyTeam;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class InvitePharmacyStaff
{
    public function __construct(private ManagePharmacyStaff $team) {}

    public function send(User $owner, ?string $pharmacyId, string $email, string $role): void
    {
        abort_unless(in_array($role, Pharmacy::OPERATOR_ROLES, true), 422);
        [$invitation, $pharmacy] = DB::transaction(function () use ($owner, $pharmacyId, $email, $role) {
            $pharmacy = $this->team->lockOwnedPharmacy($owner, $pharmacyId);
            abort_if($pharmacy->status === Pharmacy::SUSPENDED, 403);
            $email = strtolower($email);
            $member = $this->existingAccount($email);
            if ($member && ($member->isDeveloper() || $member->suspended_at !== null
                || $pharmacy->users()->whereKey($member->id)->exists())) {
                throw ValidationException::withMessages(['email' => 'لا يمكن دعوة هذا الحساب إلى فريق الصيدلية.']);
            }

            StaffInvitation::where('pharmacy_id', $pharmacy->id)->where('email', $email)
                ->whereNull('accepted_at')->whereNull('revoked_at')->update(['revoked_at' => now()]);
            $invitation = StaffInvitation::create([
                'pharmacy_id' => $pharmacy->id, 'invited_by' => $owner->id,
                'email' => $email, 'role' => $role, 'expires_at' => now()->addHours(48),
            ]);
            TeamActivity::record($pharmacy, $owner, $member, 'invited', $role);

            return [$invitation, $pharmacy];
        }, 3);

        $url = URL::temporarySignedRoute('pharmacy.invitation', $invitation->expires_at, ['id' => $invitation->id]);
        Notification::route('mail', $invitation->email)->notify(new JoinPharmacyTeam($url, $pharmacy->name));
    }

    public function inspect(int $id): array
    {
        $invitation = StaffInvitation::findOrFail($id);
        $pharmacy = Pharmacy::findOrFail($invitation->pharmacy_id);
        $this->assertUsable($invitation, $pharmacy);

        return [$invitation, $pharmacy, $this->existingAccount($invitation->email)];
    }

    public function accept(int $id, array $attributes): void
    {
        $invitation = StaffInvitation::findOrFail($id);
        try {
            DB::transaction(function () use ($id, $attributes, $invitation) {
                $pharmacy = Pharmacy::lockForUpdate()->findOrFail($invitation->pharmacy_id);
                $current = StaffInvitation::lockForUpdate()->findOrFail($id);
                $inviter = $this->assertUsable($current, $pharmacy);
                $member = $this->existingAccount($current->email, lock: true);

                if ($member === null) {
                    $credentials = Validator::validate($attributes, [
                        'name' => ['required', 'string', 'max:255'],
                        'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
                    ]);
                    $member = User::create($credentials + ['email' => $current->email, 'role' => User::ROLE_STAFF]);
                    $member->markEmailAsVerified();
                }
                abort_if($member->isDeveloper() || $member->suspended_at !== null, 403);
                if (! $member->hasVerifiedEmail()) {
                    throw ValidationException::withMessages([
                        'email' => 'استعد كلمة المرور وأكّد البريد الإلكتروني للحساب الحالي قبل قبول الدعوة.',
                    ]);
                }
                abort_if($pharmacy->users()->whereKey($member->id)->exists(), 409);

                $pharmacy->users()->attach($member->id, ['role' => $current->role]);
                $current->update(['accepted_at' => now()]);
                TeamActivity::record($pharmacy, $inviter, $member, 'accepted', $current->role);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Account or membership changed. Reopen the invitation.');
        }
    }

    private function assertUsable(StaffInvitation $invitation, Pharmacy $pharmacy): User
    {
        abort_unless($invitation->isPending(), 410);
        $inviter = $pharmacy->users()->whereKey($invitation->invited_by)
            ->whereNull('users.suspended_at')->wherePivot('role', User::ROLE_OWNER)->first();
        abort_if($inviter === null || $inviter->isDeveloper() || $pharmacy->status === Pharmacy::SUSPENDED, 403);

        return $inviter;
    }

    private function existingAccount(string $email, bool $lock = false): ?User
    {
        $accounts = User::whereRaw('lower(email) = ?', [$email])
            ->when($lock, fn ($query) => $query->lockForUpdate())->limit(2)->get();
        abort_if($accounts->count() > 1, 409);

        return $accounts->first();
    }
}
