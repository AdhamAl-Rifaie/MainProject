<?php

namespace Tests\Feature\Pharmacies;

use App\Domain\Pharmacies\Services\PharmacyEligibility;
use App\Models\Pharmacy;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PharmacyManagementTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN = '/api/v1/admin/pharmacies';

    private const BRANCHES = '/api/v1/pharmacy/branches';

    private const PROFILE = '/api/v1/pharmacy/profile';

    private const OPERATIONS = '/api/v1/pharmacy/operations';

    public function test_owner_onboarding_confirmation_staff_login_and_platform_suspension(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);
        $staff = User::factory()->create();
        $ownerToken = $owner->createToken('owner-feature')->plainTextToken;
        $adminToken = $admin->createToken('admin-feature')->plainTextToken;
        $this->useToken($ownerToken);

        $id = $this->postJson(self::BRANCHES, [
            'name' => 'Synthetic pharmacy', 'address' => 'Pilot address', 'city' => 'Cairo',
            'latitude' => 30.05, 'longitude' => 31.21,
        ])->assertCreated()->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.latitude', '30.050000')->json('data.id');
        $pharmacy = Pharmacy::findOrFail($id);
        $url = self::ADMIN.'/'.$id;
        $assignment = ['email' => $staff->email];
        $this->putJson('/api/v1/pharmacy/team/staff', $assignment)->assertNoContent();
        $this->putJson('/api/v1/pharmacy/team/staff', $assignment)->assertNoContent();
        $this->getJson('/api/v1/pharmacy/team')->assertOk()->assertJsonPath('meta.total', 2)
            ->assertJsonMissingPath('data.0.password');
        $this->useToken($adminToken);
        $this->getJson(self::ADMIN.'?status=pending')->assertOk()->assertJsonPath('meta.total', 1);
        $this->postJson("$url/suspend", ['reason' => 'Synthetic reason'])->assertConflict();
        $this->postJson("$url/verify", ['reason' => 'No evidence yet'])->assertConflict();
        $this->useToken($ownerToken);
        $licenseId = $this->post('/api/v1/pharmacy/license', [
            'document' => UploadedFile::fake()->createWithContent('license.pdf', "%PDF-1.4\n%%EOF"),
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');
        $this->useToken($adminToken);
        $this->postJson("$url/verify", ['reason' => 'Private evidence reference', 'license_id' => $licenseId])->assertOk()
            ->assertJsonPath('data.status', 'pending')->assertJsonMissingPath('data.reason');
        $this->postJson("$url/verify", ['reason' => 'Duplicate request'])->assertConflict();
        $this->assertFalse(app(PharmacyEligibility::class)->isPubliclyDiscoverable($pharmacy->fresh()));
        $this->useToken($ownerToken);
        $this->postJson("/api/v1/pharmacies/$id/confirm")->assertOk()->assertJsonPath('status', 'active');

        $this->useToken(null);
        $staffToken = $this->postJson('/api/v1/login', ['email' => $staff->email, 'password' => 'password'])
            ->assertOk()->json('token');
        $this->useToken($staffToken);
        $this->getJson(self::PROFILE)->assertForbidden();
        $this->patchJson(self::PROFILE, ['phone' => '01000000000'])->assertForbidden();
        $this->patchJson(self::OPERATIONS, ['accepting_requests' => true])->assertForbidden();
        $this->useToken($ownerToken);
        $this->patchJson(self::PROFILE, ['phone' => '01000000000'])->assertOk()
            ->assertJsonPath('data.phone', '01000000000')->assertJsonMissingPath('data.reason');
        $this->patchJson(self::PROFILE, ['phone' => null, 'verification_status' => 'verified'])
            ->assertUnprocessable()->assertJsonValidationErrors('verification_status');
        $this->patchJson(self::OPERATIONS, ['accepting_requests' => true])->assertOk()->assertJsonPath('data.can_receive_new_requests', false);

        $this->useToken($adminToken);
        $this->postJson("$url/suspend", ['reason' => 'Private suspension reason'])->assertOk()
            ->assertJsonPath('data.status', 'suspended')->assertJsonPath('data.platform_verified_at', null);
        $this->assertDatabaseHas('pharmacy_decisions', ['pharmacy_id' => $id, 'actor_id' => $admin->id, 'event' => 'verified']);
        $this->assertDatabaseHas('pharmacy_decisions', ['pharmacy_id' => $id, 'actor_id' => $admin->id, 'event' => 'suspended']);
        $this->assertDatabaseCount('pharmacy_memberships', 2);
        $this->useToken($staffToken);
        $this->getJson(self::OPERATIONS)->assertForbidden();
        $this->patchJson(self::PROFILE, ['phone' => '01100000000'])->assertForbidden();
        $this->useToken($ownerToken);
        $this->getJson(self::OPERATIONS)->assertOk()->assertJsonPath('data.can_receive_new_requests', false);
        $this->useToken($adminToken);
        $this->postJson("$url/reopen", ['reason' => 'Synthetic reopen'])->assertOk()->assertJsonPath('data.status', 'pending');
        $this->useToken($ownerToken);
        $this->deleteJson("/api/v1/pharmacy/team/staff/{$staff->id}")->assertNoContent();
        $this->useToken($staffToken);
        $this->getJson(self::PROFILE)->assertForbidden();
        $this->getJson('/api/v1/user')->assertOk();
    }

    public function test_scope_and_owner_validation_prevent_cross_pharmacy_reads_and_writes(): void
    {
        $first = Pharmacy::factory()->create();
        $second = Pharmacy::factory()->create();
        $staff = User::factory()->create();
        $first->users()->attach($staff, ['role' => 'pharmacy_staff']);
        $this->getJson(self::PROFILE)->assertUnauthorized();
        $this->actingAs($staff, 'sanctum');
        $this->postJson(self::ADMIN.'/'.$first->id.'/verify', ['reason' => 'Denied'])->assertForbidden();
        $this->putJson('/api/v1/pharmacy/team/manager', ['email' => $staff->email])->assertForbidden();
        $otherHeader = ['X-Pharmacy-ID' => (string) $second->id];
        $this->getJson(self::PROFILE, $otherHeader)->assertForbidden();
        $this->patchJson(self::OPERATIONS, ['accepting_requests' => true], $otherHeader)->assertForbidden();
        $this->patchJson(self::PROFILE, ['phone' => null, 'pharmacy_id' => $second->id])->assertUnprocessable();
        $first->users()->updateExistingPivot($staff->id, ['role' => User::ROLE_ADMIN]);
        $second->users()->attach($staff, ['role' => User::ROLE_ADMIN]);
        $this->getJson(self::PROFILE)->assertUnprocessable();
        $this->getJson(self::PROFILE, $otherHeader)->assertOk()->assertJsonPath('data.id', $second->id);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]), 'sanctum');
        $this->getJson(self::ADMIN.'/99999999999999999999')->assertNotFound();
        $this->postJson(self::BRANCHES, ['name' => 'Synthetic', 'address' => 'Pilot'])->assertForbidden();
        $this->postJson(self::ADMIN, ['name' => 'Synthetic', 'address' => 'Pilot'])->assertStatus(405);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_OWNER]), 'sanctum');
        $this->postJson(self::BRANCHES, ['name' => 'Synthetic', 'address' => 'Pilot', 'latitude' => 30])
            ->assertUnprocessable()->assertJsonValidationErrors('latitude');
        $this->postJson(self::BRANCHES, ['name' => 'Synthetic', 'address' => 'Pilot', 'status' => 'active', 'owner_id' => $staff->id])
            ->assertUnprocessable()->assertJsonValidationErrors(['status', 'owner_id']);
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
        $owner = User::factory()->create();
        $pharmacy->users()->attach($owner, ['role' => User::ROLE_OWNER]);
        $this->actingAs($owner, 'sanctum')->patchJson(self::BRANCHES.'/'.$pharmacy->id.'/profile', [
            'address' => 'Updated synthetic location',
        ])->assertOk()->assertJsonPath('data.platform_verified_at', null)->assertJsonPath('data.status', 'pending');
        $this->assertDatabaseHas('pharmacy_decisions', ['pharmacy_id' => $pharmacy->id, 'event' => 'identity_changed']);
        $this->assertThrows(fn () => DB::transaction(fn () => $pharmacy->decisions()->create([
            'actor_id' => $owner->id, 'event' => 'invalid',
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
