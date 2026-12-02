<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Identity\Actions\RecoverPassword;
use App\Http\Controllers\Controller;
use App\Http\Requests\Identity\AccountEmailRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AccountRecoveryController extends Controller
{
    public function forgot(AccountEmailRequest $request, RecoverPassword $passwords): Response
    {
        $passwords->send($request->validated('email'));

        return response()->noContent();
    }

    public function sendVerification(Request $request): Response
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return response()->noContent();
    }
}
