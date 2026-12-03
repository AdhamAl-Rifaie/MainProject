<?php

namespace Tests\Feature\Pharmacies;

use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PharmacyLicenseTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN = '/api/v1/admin/pharmacies';

    private const OWNER = '/api/v1/pharmacy/license';

    public function test_owner_registers_a_branch_and_admin_reviews_resubmitted_evidence_before_confirmation(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);
        $this->actingAs($owner, 'sanctum');
        $id = $this->postJson('/api/v1/pharmacy/branches', [
            'name' => 'Pilot pharmacy', 'address' => 'Pilot address', 'city' => 'El Mahalla',
            'latitude' => '30.970632', 'longitude' => '31.166902',
        ])->assertCreated()->assertJsonPath('data.requires_license', true)->json('data.id');
        $pharmacy = self::ADMIN.'/'.$id;
        $this->assertDatabaseHas('pharmacy_memberships', ['pharmacy_id' => $id, 'user_id' => $owner->id, 'role' => User::ROLE_OWNER]);
        $this->actingAs($admin, 'sanctum');
        $this->postJson("$pharmacy/verify", ['reason' => 'Missing evidence'])->assertConflict();
        $this->getJson("$pharmacy/license")->assertOk()->assertExactJson(['data' => null]);
        $this->postJson("$pharmacy/license", [])->assertStatus(405);

        $headers = ['X-Pharmacy-ID' => (string) $id, 'Accept' => 'application/json'];
        $confirm = "/api/v1/pharmacies/$id/confirm";
        $this->actingAs($owner, 'sanctum')->postJson($confirm)->assertConflict();
        $first = $this->upload($headers, 'original')->assertCreated()->assertJsonPath('data.status', 'pending')->json('data.id');
        $this->upload($headers, 'original')->assertOk()->assertJsonPath('data.id', $first);
        $this->assertDatabaseCount('pharmacy_licenses', 1);
        $this->get("$pharmacy/license/$first/document", $headers)->assertForbidden();
        $this->getJson('/api/v1/pharmacy/profile', $headers)->assertOk()->assertJsonMissingPath('data.reference');
        $ciphertext = DB::table('pharmacy_licenses')->where('id', $first)->first();
        $this->assertNotSame(base64_encode($this->pdf('original')), $ciphertext->document);
        $this->assertNotSame('TEST-ONLY', $ciphertext->reference);

        $this->actingAs($admin, 'sanctum');
        $download = $this->get("$pharmacy/license/$first/document")->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename=pharmacy-license.pdf');
        $this->assertSame($this->pdf('original'), $download->getContent());
        $this->assertStringContainsString('no-store', $download->headers->get('Cache-Control'));
        $this->postJson("$pharmacy/license/$first/reject", ['reason' => 'Upload a clear copy.'])
            ->assertOk()->assertJsonPath('data.status', 'rejected');
        $this->postJson("$pharmacy/verify", ['reason' => 'Rejected evidence', 'license_id' => $first])->assertConflict();

        $this->actingAs($owner, 'sanctum')->getJson(self::OWNER, $headers)->assertOk()
            ->assertJsonPath('data.review_note', 'Upload a clear copy.');
        $second = $this->upload($headers, 'replacement')->assertCreated()->json('data.id');
        $this->assertNotSame($first, $second);
        $this->actingAs($admin, 'sanctum');
        $this->get("$pharmacy/license/$first/document")->assertNotFound();
        $this->postJson("$pharmacy/verify", ['reason' => 'Stale evidence', 'license_id' => $first])->assertConflict();
        $this->postJson("$pharmacy/verify", ['reason' => 'Evidence reviewed', 'license_id' => $second])
            ->assertOk()->assertJsonPath('data.status', 'pending');
        $this->getJson("$pharmacy/license")->assertOk()->assertJsonPath('data.status', 'approved');
        $this->actingAs($owner, 'sanctum')->postJson($confirm)->assertOk()->assertJsonPath('status', 'active');
        $this->upload($headers, 'unexpected replacement')->assertConflict();
        $this->getJson('/api/v1/pharmacies')->assertOk()->assertJsonMissingPath('data.0.reference');

        $this->patchJson("/api/v1/pharmacy/branches/$id/profile", ['address' => 'New address'])
            ->assertOk()->assertJsonPath('data.platform_verified_at', null)->assertJsonPath('data.status', 'pending');
        $this->actingAs($admin, 'sanctum');
        $this->getJson("$pharmacy/license")->assertOk()->assertExactJson(['data' => null]);
        $this->postJson("$pharmacy/verify", ['reason' => 'Old evidence', 'license_id' => $second])->assertConflict();
    }

    public function test_license_data_and_member_settings_are_branch_scoped(): void
    {
        $first = Pharmacy::factory()->create();
        $other = Pharmacy::factory()->create();
        $owner = User::factory()->create();
        $staff = User::factory()->create();
        $first->users()->attach($owner, ['role' => User::ROLE_OWNER]);
        $first->users()->attach($staff, ['role' => User::ROLE_STAFF]);
        $headers = ['X-Pharmacy-ID' => (string) $first->id, 'Accept' => 'application/json'];
        $otherHeaders = ['X-Pharmacy-ID' => (string) $other->id, 'Accept' => 'application/json'];

        $this->getJson(self::OWNER, $headers)->assertUnauthorized();
        $this->actingAs($staff, 'sanctum')->getJson(self::OWNER, $headers)->assertForbidden();
        $this->upload($headers, 'denied')->assertForbidden();
        $this->patchJson('/api/v1/pharmacy/profile', ['phone' => '01000000000'], $headers)->assertForbidden();
        $first->users()->updateExistingPivot($staff->id, ['role' => User::ROLE_ADMIN]);
        $this->getJson(self::OWNER, $headers)->assertForbidden();
        $this->patchJson('/api/v1/pharmacy/profile', ['phone' => '01000000000'], $headers)->assertOk();
        $this->patchJson('/api/v1/pharmacy/operations', ['delivery_enabled' => true, 'operating_hours' => [
            ['weekday' => 3, 'opens_at' => '22:00', 'closes_at' => '02:00'],
        ]], $headers)->assertOk()->assertJsonPath('data.delivery_enabled', true);
        $this->patchJson('/api/v1/pharmacy/profile', ['phone' => '01000000000'], $otherHeaders)->assertForbidden();
        $this->actingAs($owner, 'sanctum')->getJson(self::OWNER, $otherHeaders)->assertForbidden();
        $invalid = UploadedFile::fake()->createWithContent('fake.pdf', '<script>unsafe</script>');
        $spoofed = new UploadedFile($invalid->getPathname(), 'fake.pdf', 'application/pdf', null, true);
        $this->post(self::OWNER, ['document' => $spoofed], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('document');
        $id = $this->upload($headers, 'valid')->assertCreated()->json('data.id');

        $this->actingAs(User::factory()->create(['role' => User::ROLE_DEVELOPER]), 'sanctum')
            ->get(self::ADMIN."/{$first->id}/license/$id/document", $headers)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]), 'sanctum')
            ->get(self::ADMIN."/{$other->id}/license/$id/document", $headers)->assertNotFound();
    }

    private function upload(array $headers, string $marker)
    {
        return $this->post(self::OWNER, [
            'document' => UploadedFile::fake()->createWithContent('license.pdf', $this->pdf($marker)),
            'reference' => 'TEST-ONLY',
        ], $headers);
    }

    private function pdf(string $marker): string
    {
        return "%PDF-1.4\n% $marker\n%%EOF";
    }
}
