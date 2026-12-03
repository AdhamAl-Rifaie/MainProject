<?php

namespace Tests\Feature\Orders;

use App\Models\Pharmacy;
use App\Models\User;
use Database\Seeders\LocalMarketplaceDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PrescriptionRequestFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_prescription_has_a_private_image_and_a_pharmacy_scoped_review(): void
    {
        $this->seed(LocalMarketplaceDemoSeeder::class);
        $customer = User::where('email', 'customer@email.com')->firstOrFail();
        $staff = User::where('email', 'staff@email.com')->firstOrFail();
        $owner = User::where('email', 'owner@email.com')->firstOrFail();
        $pharmacy = $staff->pharmacies()->firstOrFail();
        $otherPharmacy = $staff->pharmacies()->whereKeyNot($pharmacy->id)->firstOrFail();
        $photo = UploadedFile::fake()->image('synthetic.png', 32, 32);
        $contents = $photo->get();
        $payload = ['pharmacy_id' => $pharmacy->id, 'submission_key' => 'test-request', 'image' => $photo];
        $headers = ['X-Pharmacy-ID' => $pharmacy->id];
        $queue = '/api/v1/pharmacy/prescription-requests';

        $this->actingAs($customer, 'sanctum');
        $id = $this->post('/api/v1/prescription-requests', $payload, ['Accept' => 'application/json'])
            ->assertSuccessful()->assertJsonMissingPath('data.image')->json('data.id');
        $this->post('/api/v1/prescription-requests', $payload, ['Accept' => 'application/json'])
            ->assertSuccessful()->assertJsonPath('data.id', $id);
        $this->assertDatabaseCount('prescription_requests', 1);
        $stored = DB::table('prescription_requests')->where('id', $id)->value('image');
        $this->assertNotSame(base64_encode($contents), $stored);
        $this->getJson("$queue/$id/image", $headers)->assertForbidden();

        $this->actingAs($staff, 'sanctum');
        $this->getJson($queue, $headers)->assertForbidden();
        $this->getJson("$queue/$id/image", $headers)->assertForbidden();
        $this->patchJson("$queue/$id/review", ['review' => 'Staff review'], $headers)->assertForbidden();

        $this->actingAs($owner, 'sanctum');
        $this->getJson("$queue/$id/image", ['X-Pharmacy-ID' => $otherPharmacy->id])->assertNotFound();
        $this->patchJson("$queue/$id/review", ['review' => 'Wrong pharmacy'], ['X-Pharmacy-ID' => $otherPharmacy->id])->assertNotFound();
        $this->getJson($queue, $headers)->assertOk()->assertJsonPath('data.0.id', $id)->assertJsonMissingPath('data.0.image');
        $photoResponse = $this->get("$queue/$id/image", $headers)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertSame($contents, $photoResponse->getContent());
        $this->assertStringContainsString('no-store', $photoResponse->headers->get('Cache-Control'));
        $review = 'Synthetic review for end-to-end testing.';
        $this->patchJson("$queue/$id/review", ['review' => $review], $headers)->assertOk()->assertJsonPath('data.review', $review);
        $this->patchJson("$queue/$id/review", ['review' => 'Another review'], $headers)->assertConflict();
        $this->assertNotSame($review, DB::table('prescription_requests')->where('id', $id)->value('review'));

        $this->actingAs(User::factory()->create(['role' => User::ROLE_CUSTOMER]), 'sanctum')
            ->getJson('/api/v1/prescription-requests')->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($customer, 'sanctum')->getJson('/api/v1/prescription-requests')
            ->assertOk()->assertJsonPath('data.0.review', $review);
    }

    public function test_submission_rejects_a_non_image_attachment(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $pharmacy = Pharmacy::factory()->create();

        $this->actingAs($customer, 'sanctum')->post('/api/v1/prescription-requests', [
            'pharmacy_id' => $pharmacy->id,
            'submission_key' => 'invalid-upload',
            'image' => UploadedFile::fake()->createWithContent('image.png', 'Not an image'),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->assertDatabaseCount('prescription_requests', 0);
    }
}
