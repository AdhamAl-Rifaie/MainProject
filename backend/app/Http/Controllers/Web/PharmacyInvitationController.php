<?php

namespace App\Http\Controllers\Web;

use App\Domain\Pharmacies\Actions\InvitePharmacyStaff;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PharmacyInvitationController extends Controller
{
    public function show(Request $request, int $id, InvitePharmacyStaff $invite): View
    {
        [$invitation, $pharmacy, $account] = $invite->inspect($id);

        return view('identity.account-link', [
            'mode' => 'invite', 'action' => $request->fullUrl(), 'email' => $invitation->email,
            'pharmacy' => $pharmacy->name, 'registered' => $account !== null,
            'invitedAsManager' => $invitation->role === User::ROLE_ADMIN,
            'requiresVerification' => $account !== null && ! $account->hasVerifiedEmail(),
        ]);
    }

    public function accept(Request $request, int $id, InvitePharmacyStaff $invite): View
    {
        $invite->accept($id, $request->only(['name', 'password', 'password_confirmation']));

        return view('identity.account-link', ['mode' => 'done', 'message' => 'تم الانضمام إلى فريق الصيدلية. سجّل الدخول إلى لوحة أجزخانة.']);
    }
}
