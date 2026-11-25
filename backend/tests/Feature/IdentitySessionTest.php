<?php

namespace Tests\Feature;

use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class IdentitySessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_bearer_token_logout_expiry_and_account_scoped_revocation(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create()->createToken('other');
        $expired = $user->createToken('expired');
        $expired->accessToken->forceFill(['created_at' => now()->subDays(10)])->save();

        $token = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()->assertJsonMissingPath('user.password')->json('token');
        $this->freshAuth();
        $this->getJson('/api/user', $this->bearer($token))->assertOk()->assertJsonPath('user.id', $user->id);
        $this->freshAuth();
        $this->deleteJson("/api/tokens/{$other->accessToken->id}", [], $this->bearer($token))->assertNotFound();
        $this->freshAuth();
        $this->getJson('/api/tokens', $this->bearer($token))->assertOk()->assertJsonMissingPath('tokens.0.token');
        $this->freshAuth();
        $this->postJson('/api/logout', [], $this->bearer($token))->assertOk();
        $this->freshAuth();
        $this->getJson('/api/user', $this->bearer($token))->assertUnauthorized();
        $this->freshAuth();
        $this->getJson('/api/user', $this->bearer($expired->plainTextToken))->assertUnauthorized();

        $device = $user->createToken('device');
        $requester = $user->createToken('requester');
        $this->freshAuth();
        $this->deleteJson("/api/tokens/{$device->accessToken->id}", [], $this->bearer($requester->plainTextToken))
            ->assertNoContent();
        $this->assertModelMissing($device->accessToken);
        $this->assertModelExists($other->accessToken);
    }

    public function test_authentication_and_application_rate_limits_are_enforced(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/login', ['email' => 'unknown@example.test', 'password' => 'invalid'])
                ->assertUnprocessable();
        }
        $this->postJson('/api/login', ['email' => 'UNKNOWN@example.test', 'password' => 'invalid'])
            ->assertTooManyRequests()->assertHeader('Retry-After');
        $this->getJson('/api/login')->assertMethodNotAllowed();

        $user = User::factory()->create(['last_active_at' => now()]);
        $this->actingAs($user, 'sanctum')->getJson('/api/user')->assertOk()->assertHeader('X-RateLimit-Limit', '120');
    }

    public function test_suspending_a_staff_account_revokes_existing_credentials(): void
    {
        $developer = User::factory()->create(['role' => User::ROLE_DEVELOPER]);
        $staff = User::factory()->create();
        $pharmacy = Pharmacy::create(['name' => 'Pharmacy', 'address' => 'Cairo']);
        $pharmacy->users()->attach($staff, ['role' => User::ROLE_STAFF]);
        $token = $staff->createToken('device');
        $status = "/api/developer/pharmacies/{$pharmacy->id}/staff/{$staff->id}/status";

        $this->actingAs($developer, 'sanctum')->patchJson($status, ['suspended' => true])->assertOk();
        $this->assertModelMissing($token->accessToken);
        $this->freshAuth();
        $this->getJson('/api/user', $this->bearer($token->plainTextToken))->assertUnauthorized();
        $this->postJson('/api/login', ['email' => $staff->email, 'password' => 'password'])->assertUnprocessable();

        $this->actingAs($developer, 'sanctum')
            ->deleteJson("/api/developer/pharmacies/{$pharmacy->id}/staff/{$staff->id}")->assertNoContent();
        $this->patchJson("/api/developer/staff/{$staff->id}/enable")->assertNoContent();
        $this->freshAuth();
        $this->getJson('/api/user', $this->bearer($token->plainTextToken))->assertUnauthorized();
        $this->postJson('/api/login', ['email' => $staff->email, 'password' => 'password'])->assertOk();
        $this->actingAs($staff->fresh(), 'web')->withSession(['dashboard_auth_version' => 0])
            ->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_developer_and_owner_can_use_the_browser_dashboard_with_sessions(): void
    {
        $developer = User::factory()->create(['role' => User::ROLE_DEVELOPER]);
        $owner = User::factory()->create();
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->post('/login', ['email' => $developer->email, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Marketplace totals');
        $this->post(route('dashboard.pharmacies.store'), ['name' => 'Browser pharmacy', 'address' => 'Cairo'])->assertRedirect();
        $pharmacy = Pharmacy::sole();
        $this->get(route('dashboard.pharmacies.manage', $pharmacy))->assertOk()->assertSee('Assign staff');
        $this->put(route('dashboard.pharmacies.staff.assign', $pharmacy), ['user_id' => $owner->id, 'role' => User::ROLE_OWNER])
            ->assertRedirect();
        $this->post('/logout')->assertRedirect(route('login'));
        $this->get('/dashboard')->assertRedirect(route('login'));

        $this->post('/login', ['email' => $owner->email, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Confirm pharmacy')->assertDontSee('Marketplace totals');
        $this->post(route('dashboard.pharmacies.confirm', $pharmacy))->assertRedirect();
        $this->assertSame(Pharmacy::ACTIVE, $pharmacy->refresh()->status);
    }

    private function bearer(string $token): array
    {
        return ['Authorization' => 'Bearer '.$token];
    }

    private function freshAuth(): void
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');
    }
}
