<?php

namespace Tests\Feature\Pharmacies;

use App\Domain\Pharmacies\Services\PharmacyEligibility;
use App\Models\Pharmacy;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PharmacyManagementTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN = '/api/v1/admin/pharmacies';

    private const PROFILE = '/api/v1/pharmacy/profile';

    private const OPERATIONS = '/api/v1/pharmacy/operations';

    public function test_platform_onboarding_owner_confirmation_staff_login_and_suspension(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $owner = User::factory()->create();
        $staff = User::factory()->create();
        $this->useToken($admin->createToken('admin-feature')->plainTextToken);

        $id = $this->postJson(self::ADMIN, [
            'name' => 'Synthetic pharmacy', 'address' => 'Pilot address', 'city' => 'Cairo',
            'latitude' => 30.05, 'longitude' => 31.21,
        ])->assertCreated()->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.latitude', '30.050000')->json('data.id');
        $pharmacy = Pharmacy::findOrFail($id);
        $url = self::ADMIN.'/'.$id;
        $this->getJson(self::ADMIN.'?status=pending')->assertOk()->assertJsonPath('meta.total', 1);
        $this->postJson("$url/suspend", ['reason' => 'Synthetic reason'])->assertConflict();
        $this->postJson("$url/verify", ['reason' => 'Private evidence reference'])->assertOk()
            ->assertJsonPath('data.status', 'pending')->assertJsonMissingPath('data.reason');
        $this->postJson("$url/verify", ['reason' => 'Duplicate request'])->assertConflict();
        $this->assertFalse(app(PharmacyEligibility::class)->isPubliclyDiscoverable($pharmacy->fresh()));
        $this->postJson("$url/staff", ['user_id' => $owner->id, 'role' => 'owner'])->assertOk();
        $assignment = ['user_id' => $staff->id, 'role' => 'pharmacy_staff'];
        $this->postJson("$url/staff", $assignment)->assertOk();
        $this->postJson("$url/staff", $assignment)->assertOk();
        $this->getJson("$url/staff")->assertOk()->assertJsonPath('meta.total', 2)
            ->assertJsonMissingPath('data.0.password');

        $this->useToken($owner->createToken('owner-feature')->plainTextToken);
        $this->postJson("/api/v1/pharmacies/$id/confirm")->assertOk()->assertJsonPath('status', 'active');

        $this->useToken(null);
        $staffToken = $this->postJson('/api/v1/login', ['email' => $staff->email, 'password' => 'password'])
            ->assertOk()->json('token');
        $this->useToken($staffToken);
        $this->patchJson(self::PROFILE, ['phone' => '01000000000'])->assertOk()
            ->assertJsonPath('data.phone', '01000000000')->assertJsonMissingPath('data.reason');
        $this->patchJson(self::PROFILE, ['phone' => null, 'verification_status' => 'verified'])
            ->assertUnprocessable()->assertJsonValidationErrors('verification_status');
        $this->patchJson(self::OPERATIONS, ['accepting_requests' => true])->assertOk()->assertJsonPath('data.can_receive_new_requests', false);

        $this->useToken($admin->createToken('admin-suspend')->plainTextToken);
        $this->postJson("$url/suspend", ['reason' => 'Private suspension reason'])->assertOk()
            ->assertJsonPath('data.status', 'suspended')->assertJsonPath('data.platform_verified_at', null);
        $this->getJson("$url/operations")->assertOk()->assertJsonPath('data.can_receive_new_requests', false);
        $this->assertDatabaseHas('pharmacy_decisions', ['pharmacy_id' => $id, 'actor_id' => $admin->id, 'event' => 'verified']);
        $this->assertDatabaseHas('pharmacy_decisions', ['pharmacy_id' => $id, 'actor_id' => $admin->id, 'event' => 'suspended']);
        $this->assertDatabaseCount('pharmacy_memberships', 2);
        $this->useToken($staffToken);
        $this->patchJson(self::PROFILE, ['phone' => '01100000000'])->assertForbidden();
        $this->useToken($admin->createToken('admin-reopen')->plainTextToken);
        $this->postJson("$url/reopen", ['reason' => 'Synthetic reopen'])->assertOk()->assertJsonPath('data.status', 'pending');
        $this->deleteJson("$url/staff/{$staff->id}")->assertNoContent();
        $this->useToken($staffToken);
        $this->getJson(self::PROFILE)->assertForbidden();
        $this->getJson('/api/v1/user')->assertOk();
    }

    public function test_scope_and_admin_validation_prevent_cross_pharmacy_reads_and_writes(): void
    {
        $first = Pharmacy::factory()->create();
        $second = Pharmacy::factory()->create();
        $staff = User::factory()->create();
        $first->users()->attach($staff, ['role' => 'pharmacy_staff']);
        $this->getJson(self::PROFILE)->assertUnauthorized();
        $this->actingAs($staff, 'sanctum');
        $this->postJson(self::ADMIN.'/'.$first->id.'/verify', ['reason' => 'Denied'])->assertForbidden();
        $this->postJson(self::ADMIN.'/'.$first->id.'/staff', ['user_id' => $staff->id, 'role' => 'owner'])->assertForbidden();
        $otherHeader = ['X-Pharmacy-ID' => (string) $second->id];
        $this->getJson(self::PROFILE, $otherHeader)->assertForbidden();
        $this->patchJson(self::OPERATIONS, ['accepting_requests' => true], $otherHeader)->assertForbidden();
        $this->patchJson(self::PROFILE, ['phone' => null, 'pharmacy_id' => $second->id])->assertUnprocessable();
        $second->users()->attach($staff, ['role' => 'pharmacy_staff']);
        $this->getJson(self::PROFILE)->assertUnprocessable();
        $this->getJson(self::PROFILE, $otherHeader)->assertOk()->assertJsonPath('data.id', $second->id);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]), 'sanctum');
        $this->postJson(self::ADMIN, ['name' => 'Synthetic', 'address' => 'Pilot', 'latitude' => 30])
            ->assertUnprocessable()->assertJsonValidationErrors('latitude');
        $this->postJson(self::ADMIN, ['name' => 'Synthetic', 'address' => 'Pilot', 'status' => 'active'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->getJson(self::ADMIN.'/99999999999999999999')->assertNotFound();
    }

    public function test_cairo_schedule_handles_overnight_windows_and_rejects_overlap(): void
    {
        $pharmacy = Pharmacy::factory()->create(['status' => 'active', 'platform_verified_at' => now()]);
        $staff = User::factory()->create();
        $pharmacy->users()->attach($staff, ['role' => 'admin']);
        $sunday = ['weekday' => 7, 'opens_at' => '22:00', 'closes_at' => '02:00'];
        $this->actingAs($staff, 'sanctum');
        $this->patchJson(self::OPERATIONS, ['operating_hours' => [$sunday, [
            'weekday' => 1, 'opens_at' => '01:00', 'closes_at' => '03:00',
        ]]])->assertUnprocessable()->assertJsonValidationErrors('operating_hours');
        $this->patchJson(self::OPERATIONS, ['operating_hours' => [['opens_at' => '25:00'] + $sunday]])
            ->assertUnprocessable()->assertJsonValidationErrors('operating_hours.0.opens_at');
        $this->patchJson(self::OPERATIONS, ['operating_hours' => [$sunday], 'accepting_requests' => true, 'delivery_enabled' => true])
            ->assertOk()->assertJsonPath('data.timezone', 'Africa/Cairo')->assertJsonPath('data.delivery_enabled', true);

        $eligibility = app(PharmacyEligibility::class);
        $current = $pharmacy->refresh();
        $this->assertTrue($eligibility->canReceiveNewRequests($current, CarbonImmutable::parse('2026-11-29 22:30:00 UTC')));
        $this->assertFalse($eligibility->canReceiveNewRequests($current, CarbonImmutable::parse('2026-11-30 00:00:00 UTC')));
        $this->assertFalse($eligibility->canReceiveNewRequests($current, CarbonImmutable::parse('2026-12-01 22:30:00 UTC')));
        $this->patchJson(self::OPERATIONS, ['operating_hours' => []])
            ->assertOk()->assertJsonPath('data.can_receive_new_requests', false);
    }

    public function test_identity_changes_clear_approvals_and_database_protects_review_history(): void
    {
        $pharmacy = Pharmacy::factory()->create(['status' => 'active', 'platform_verified_at' => now()]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin, 'sanctum')->patchJson(self::ADMIN.'/'.$pharmacy->id.'/profile', [
            'address' => 'Updated synthetic location',
        ])->assertOk()->assertJsonPath('data.platform_verified_at', null)->assertJsonPath('data.status', 'pending');
        $this->assertDatabaseHas('pharmacy_decisions', ['pharmacy_id' => $pharmacy->id, 'event' => 'identity_changed']);
        $this->assertThrows(fn () => DB::transaction(fn () => $pharmacy->decisions()->create([
            'actor_id' => $admin->id, 'event' => 'invalid',
        ])), QueryException::class);

        if (DB::getDriverName() === 'pgsql') {
            $this->assertThrows(fn () => DB::transaction(fn () => DB::table('pharmacies')->where('id', $pharmacy->id)
                ->update(['status' => 'invalid'])), QueryException::class);
            $this->assertThrows(fn () => DB::transaction(fn () => DB::table('pharmacies')->where('id', $pharmacy->id)
                ->update(['latitude' => 30, 'longitude' => null])), QueryException::class);
        }
    }

    private function useToken(?string $token): void
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');
        $this->flushHeaders();
        if ($token !== null) {
            $this->withToken($token);
        }
    }
}
