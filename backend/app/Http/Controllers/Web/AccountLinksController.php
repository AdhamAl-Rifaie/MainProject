<?php

namespace App\Http\Controllers\Web;

use App\Domain\Identity\Actions\RecoverPassword;
use App\Http\Controllers\Controller;
use App\Http\Requests\Identity\AccountEmailRequest;
use App\Http\Requests\Identity\ResetAccountPasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountLinksController extends Controller
{
    public function forgot(AccountEmailRequest $request, RecoverPassword $passwords): View
    {
        $passwords->send($request->validated('email'));

        return view('identity.account-link', [
            'mode' => 'done',
            'message' => 'إذا كان البريد مرتبطًا بحساب نشط، فسيصلك رابط الاستعادة.',
        ]);
    }

    public function resetForm(Request $request, string $token): View
    {
        $email = $request->query('email');
        abort_unless(is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL), 404);

        return view('identity.account-link', ['mode' => 'reset', 'email' => $email, 'token' => $token]);
    }

    public function reset(ResetAccountPasswordRequest $request, RecoverPassword $passwords): View
    {
        if (! $passwords->reset($request->validated())) {
            throw ValidationException::withMessages(['email' => 'الرابط غير صالح أو انتهت صلاحيته. اطلب رابطًا جديدًا من شاشة تسجيل الدخول.']);
        }

        return view('identity.account-link', ['mode' => 'done', 'message' => 'تم تغيير كلمة المرور. سجّل الدخول باستخدام كلمة المرور الجديدة.']);
    }

    public function verifyForm(Request $request, string $id, string $hash): View
    {
        $this->verificationAccount($id, $hash);

        return view('identity.account-link', ['mode' => 'verify', 'action' => $request->fullUrl()]);
    }

    public function verify(string $id, string $hash): View
    {
        DB::transaction(function () use ($id, $hash) {
            $user = $this->verificationAccount($id, $hash, lock: true);
            if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
                event(new Verified($user));
            }
        });

        return view('identity.account-link', ['mode' => 'done', 'message' => 'تم تأكيد بريدك الإلكتروني. يمكنك العودة إلى أجزخانة.']);
    }

    private function verificationAccount(string $id, string $hash, bool $lock = false): User
    {
        $user = User::whereNull('suspended_at')->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($id);
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        return $user;
    }
}
