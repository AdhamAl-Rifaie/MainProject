<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class IdentityAccountRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_password_reset_is_private_single_use_and_revokes_old_credentials(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $token = $user->createToken('old-device');
        $previousVersion = $user->session_version;
        $this->get('/account-recovery')->assertOk()->assertSee('استعادة كلمة المرور');
        $this->postJson('/api/v1/forgot-password', ['email' => 'missing@example.test'])->assertNoContent();
        $this->postJson('/api/v1/forgot-password', ['email' => $user->email])->assertNoContent();
        $this->postJson('/api/v1/forgot-password', ['email' => $user->email])->assertNoContent();
        Notification::assertCount(1);
        $mail = Notification::sent($user, ResetPassword::class)->sole();
        $url = $mail->toMail($user)->actionUrl;
        $this->get($url)->assertOk()->assertSee('إعادة تعيين كلمة المرور');

        $body = [
            'email' => $user->email, 'token' => $mail->token,
            'password' => 'new-password-123', 'password_confirmation' => 'new-password-123',
        ];
        $this->postJson('/reset-password', array_replace($body, ['token' => 'invalid']))
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/reset-password', $body)->assertOk();
        $this->postJson('/reset-password', $body)->assertUnprocessable();
        $this->assertTrue(Hash::check($body['password'], $user->fresh()->password));
        $this->assertSame($previousVersion + 1, $user->fresh()->session_version);
        $this->assertModelMissing($token->accessToken);

        Auth::forgetGuards();
        $this->getJson('/api/v1/user', ['Authorization' => 'Bearer '.$token->plainTextToken])->assertUnauthorized();
        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => $body['password']])->assertOk();
    }

    public function test_email_verification_uses_an_expiring_signed_link_and_explicit_confirmation(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $this->postJson('/api/v1/email/verification-notification')->assertUnauthorized();
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/email/verification-notification')->assertNoContent();
        $link = Notification::sent($user, VerifyEmail::class)->sole()->toMail($user)->actionUrl;

        $this->get($link.'&changed=1')->assertForbidden();
        $this->get($link)->assertOk();
        $this->assertNull($user->fresh()->email_verified_at);
        $this->post($link)->assertOk();
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->post($link)->assertOk();
        $this->travel(61)->minutes();
        $this->get($link)->assertForbidden();
    }

    public function test_https_dashboard_requires_csrf_and_uses_secure_session_cookies(): void
    {
        Notification::fake();
        $this->app->instance('env', 'production');
        config(['session.secure' => true, 'sanctum.stateful' => ['dashboard.example.test']]);
        $user = User::factory()->unverified()->create(['password' => 'known-password-123']);
        $host = 'https://dashboard.example.test';
        $body = ['email' => $user->email, 'password' => 'known-password-123'];
        $this->postJson($host.'/dashboard/session', $body)->assertStatus(419);
        $response = $this->withSession(['_token' => 'dashboard-form-csrf'])
            ->postJson($host.'/dashboard/session', $body, ['X-CSRF-TOKEN' => 'dashboard-form-csrf'])->assertOk();
        $session = $response->getCookie(config('session.cookie'), false);
        $this->assertTrue($session->isSecure());
        $this->assertTrue($session->isHttpOnly());
        $this->assertSame('lax', $session->getSameSite());

        $this->withCredentials()->withUnencryptedCookie($session->getName(), $session->getValue());
        Auth::forgetGuards();
        Auth::shouldUse('web');
        $this->getJson($host.'/api/v1/user', ['Referer' => $host.'/'])
            ->assertOk()->assertJsonPath('user.id', $user->id);

        $this->postJson($host.'/api/v1/forgot-password', ['email' => $user->email], ['Referer' => $host.'/'])
            ->assertStatus(419);
        $csrf = session()->token();
        $headers = ['Referer' => $host.'/', 'X-CSRF-TOKEN' => $csrf];
        $this->postJson($host.'/api/v1/forgot-password', ['email' => $user->email], $headers)
            ->assertNoContent();
        $token = Notification::sent($user, ResetPassword::class)->sole()->token;
        $this->postJson($host.'/reset-password', [
            'email' => $user->email, 'token' => $token, 'password' => 'reset-password-123',
            'password_confirmation' => 'reset-password-123',
        ], $headers)->assertOk();
        Auth::forgetGuards();
        Auth::shouldUse('web');
        $this->getJson($host.'/api/v1/user', ['Referer' => $host.'/'])->assertUnauthorized();
    }
}
