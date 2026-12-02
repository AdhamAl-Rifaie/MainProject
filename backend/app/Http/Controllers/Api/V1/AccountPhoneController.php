<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Identity\Actions\VerifyAccountPhone;
use App\Domain\Identity\Services\AuthService;
use App\Domain\Identity\Services\SmsVerification;
use App\Http\Requests\Identity\AccountPhoneRequest;
use App\Http\Requests\Identity\VerifyPhoneCodeRequest;
use App\Http\Resources\AccountResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class AccountPhoneController
{
    public function send(AccountPhoneRequest $request, VerifyAccountPhone $phone): Response
    {
        $phone->send($request->user(), $request->validated('phone'), $request->validated('password'));

        return response()->noContent();
    }

    public function confirm(VerifyPhoneCodeRequest $request, VerifyAccountPhone $phone): Response
    {
        $phone->confirm($request->user(), $request->validated('code'));

        return response()->noContent();
    }

    public function login(AccountPhoneRequest $request, AuthService $auth, SmsVerification $sms): JsonResponse
    {
        $sms->ensureConfigured();
        $result = $auth->loginByPhone($request->validated());

        return response()->json(['user' => AccountResource::make($result['user']), 'token' => $result['token']]);
    }
}
