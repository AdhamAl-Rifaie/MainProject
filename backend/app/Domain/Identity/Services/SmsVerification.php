<?php

namespace App\Domain\Identity\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class SmsVerification
{
    public function ensureConfigured(): void
    {
        abort_unless(
            preg_match('/^VA[0-9a-f]{32}$/i', (string) config('services.twilio_verify.service'))
                && filled(config('services.twilio_verify.key'))
                && filled(config('services.twilio_verify.secret')),
            503, 'التحقق برقم الهاتف غير متاح حاليًا.',
        );
    }

    public function start(string $phone): string
    {
        $result = $this->post('Verifications', ['To' => $phone, 'Channel' => 'sms']);
        $sid = $result->json('sid');
        abort_unless($result->successful() && is_string($sid) && preg_match('/^VE[0-9a-f]{32}$/i', $sid),
            503, 'تعذّر إرسال رمز التأكيد.');

        return $sid;
    }

    public function check(string $sid, string $code): bool
    {
        $result = $this->post('VerificationCheck', ['VerificationSid' => $sid, 'Code' => $code]);
        abort_if($result->serverError() || in_array($result->status(), [401, 403, 429], true), 503, 'تعذّر التحقق من الرمز.');

        return $result->successful() && $result->json('sid') === $sid && $result->json('status') === 'approved';
    }

    private function post(string $path, array $fields): Response
    {
        $this->ensureConfigured();
        try {
            return $this->client()->post($path, $fields);
        } catch (ConnectionException) {
            abort(503, 'تعذّر الاتصال بخدمة الرسائل.');
        }
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl('https://verify.twilio.com/v2/Services/'.config('services.twilio_verify.service'))
            ->withBasicAuth(config('services.twilio_verify.key'), config('services.twilio_verify.secret'))
            ->withoutRedirecting()->asForm()->connectTimeout(3)->timeout(8);
    }
}
