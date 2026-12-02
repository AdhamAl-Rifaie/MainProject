<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IdentityPhoneVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_phone_must_be_verified_before_it_can_be_used_with_the_account_password(): void
    {
        config(['services.twilio_verify' => ['service' => 'VA'.str_repeat('a', 32), 'key' => 'fake-key', 'secret' => 'fake-secret']]);
        $sid = 'VE'.str_repeat('a', 32);
        Http::preventStrayRequests();
        Http::fake([
            'https://verify.twilio.com/*/Verifications' => Http::response(['sid' => $sid, 'status' => 'pending']),
            'https://verify.twilio.com/*/VerificationCheck' => Http::sequence()
                ->push(['sid' => $sid, 'status' => 'pending'])->push(['sid' => $sid, 'status' => 'approved']),
        ]);
        $user = User::factory()->create(['password' => 'known-password-123'])->fresh();
        $payload = ['phone' => '٠١٠٠٠٠٠٠٠٠٠', 'password' => 'known-password-123'];
        $start = '/api/v1/phone/verification';
        $this->postJson('/api/v1/phone/login', $payload)->assertUnprocessable();
        $this->postJson($start, $payload)->assertUnauthorized();
        $this->actingAs($user, 'sanctum')->postJson($start, $payload)->assertNoContent();
        Http::assertSent(fn (Request $request) => $request['To'] === '+201000000000' && $request['Channel'] === 'sms');
        $this->actingAs($user->fresh(), 'sanctum')->postJson($start.'/check', ['code' => '000001'])->assertUnprocessable();
        $this->actingAs($user->fresh(), 'sanctum')->postJson($start.'/check', ['code' => '000002'])->assertNoContent();
        $this->actingAs($user->fresh(), 'sanctum')->postJson($start.'/check', ['code' => '000002'])->assertUnprocessable();
        $this->assertSame('+201000000000', $user->fresh()->verified_phone);
        $this->assertNull($user->fresh()->pending_phone);
        Http::assertSentCount(3);

        Auth::forgetGuards();
        Auth::shouldUse('web');
        $this->postJson('/api/v1/phone/login', $payload)->assertOk()->assertJsonPath('user.id', $user->id)
            ->assertJsonStructure(['token'])->assertJsonMissingPath('user.verified_phone');
    }

    public function test_disabled_provider_unverified_email_duplicate_phone_and_expired_challenge_are_safe(): void
    {
        Http::fake();
        $verified = User::factory()->create(['password' => 'known-password-123']);
        $unverified = User::factory()->unverified()->create(['password' => 'known-password-123']);
        $payload = ['phone' => '01000000000', 'password' => 'known-password-123'];
        $start = '/api/v1/phone/verification';
        config(['services.twilio_verify.service' => null]);
        $this->actingAs($verified, 'sanctum')->postJson($start, $payload)->assertServiceUnavailable();
        $this->actingAs($unverified, 'sanctum')->postJson($start, $payload)->assertUnprocessable();
        $verified->forceFill(['verified_phone' => '+201000000000'])->save();
        $unverified->markEmailAsVerified();
        $this->postJson($start, $payload)->assertUnprocessable()->assertJsonValidationErrors('phone');
        $verified->forceFill(['phone_verification_sid' => 'VE'.str_repeat('b', 32), 'phone_verification_expires_at' => now()->subSecond()])->save();
        $this->actingAs($verified, 'sanctum')->postJson($start.'/check', ['code' => '000002'])->assertUnprocessable();
        Http::assertNothingSent();
    }
}
