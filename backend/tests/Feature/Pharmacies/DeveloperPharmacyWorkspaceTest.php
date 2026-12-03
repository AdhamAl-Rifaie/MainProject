<?php

namespace Tests\Feature\Pharmacies;

use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Models\PrescriptionRequest;
use App\Domain\Pharmacies\Models\PharmacyLicense;
use App\Models\Pharmacy;
use App\Models\User;
use Database\Seeders\LocalMarketplaceDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeveloperPharmacyWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_developer_can_manage_an_explicit_branch_order_without_a_membership(): void
    {
        $this->seed(LocalMarketplaceDemoSeeder::class);
        $developer = User::where('role', User::ROLE_DEVELOPER)->firstOrFail();
        $order = Order::where('status', Order::PENDING)->firstOrFail();
        $branch = Pharmacy::findOrFail($order->pharmacy_id);
        $other = Pharmacy::whereKeyNot($branch->id)->firstOrFail();
        $headers = ['X-Pharmacy-ID' => (string) $branch->id];
        $outside = ['X-Pharmacy-ID' => (string) $other->id];
        $queue = '/api/v1/pharmacy/orders';
        $status = "$queue/{$order->id}/status";

        $this->getJson($queue, $headers)->assertUnauthorized();
        $this->actingAs(User::where('role', User::ROLE_ADMIN)->firstOrFail(), 'sanctum')
            ->getJson($queue, $headers)->assertOk();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]), 'sanctum')
            ->getJson($queue, $headers)->assertForbidden();
        $this->actingAs($developer, 'sanctum');
        $this->getJson('/api/v1/developer/pharmacies')->assertOk()->assertJsonCount(4, 'data');
        $this->getJson($queue)->assertUnprocessable();
        $this->getJson($queue, ['X-Pharmacy-ID' => 'bad'])->assertUnprocessable();
        $this->getJson($queue, $headers)->assertOk()->assertJsonPath('summary.pending', 1);
        $this->getJson($queue, $outside)->assertOk()->assertJsonCount(0, 'data');
        $this->patchJson($status, ['status' => 'accepted'], $outside)->assertNotFound();
        $this->patchJson($status, ['status' => 'completed'], $headers)->assertConflict();
        $this->patchJson($status, ['status' => 'accepted'], $headers)->assertOk()->assertJsonPath('data.status', 'accepted');
        $this->patchJson($status, ['status' => 'accepted'], $headers)->assertOk()->assertJsonCount(2, 'data.history');
        $this->assertSame(0, $developer->pharmacies()->count());

        $branch->forceFill(['status' => Pharmacy::SUSPENDED])->save();
        $this->getJson($queue, $headers)->assertOk()->assertJsonCount(2, 'data');
        $this->patchJson($status, ['status' => 'preparing'], $headers)->assertForbidden();
        $branch->delete();
        $this->getJson($queue, $headers)->assertNotFound();
        $developer->forceFill(['suspended_at' => now()])->save();
        $this->actingAs($developer, 'sanctum')->getJson($queue, $outside)->assertForbidden();
    }

    public function test_developer_can_edit_listings_and_settings_under_the_normal_branch_rules(): void
    {
        $this->seed(LocalMarketplaceDemoSeeder::class);
        $developer = User::where('role', User::ROLE_DEVELOPER)->firstOrFail();
        $owner = User::where('role', User::ROLE_OWNER)->firstOrFail();
        $branch = Pharmacy::firstOrFail();
        $other = Pharmacy::whereKeyNot($branch->id)->firstOrFail();
        $headers = ['X-Pharmacy-ID' => (string) $branch->id];
        $outside = ['X-Pharmacy-ID' => (string) $other->id];
        $listing = $branch->pharmacyProducts()->firstOrFail();
        $license = $branch->license()->create([
            'submitted_by' => $owner->id,
            'document' => base64_encode('Synthetic license fixture'),
            'mime' => 'application/pdf',
            'checksum' => hash('sha256', 'Synthetic license fixture'),
            'status' => PharmacyLicense::PENDING,
        ]);
        $profile = '/api/v1/pharmacy/profile';
        $operations = '/api/v1/pharmacy/operations';
        $listings = '/api/v1/pharmacy/listings';
        $listingUrl = "$listings/{$listing->id}";

        $this->actingAs($developer, 'sanctum');
        $this->getJson($profile, $headers)->assertOk()->assertJsonPath('data.license_status', 'pending')
            ->assertJsonMissingPath('data.document');
        $this->getJson("/api/v1/admin/pharmacies/{$branch->id}/license/{$license->id}/document")->assertForbidden();
        $this->postJson("/api/v1/pharmacies/{$branch->id}/confirm")->assertForbidden();
        $this->getJson('/api/v1/products', $headers)->assertForbidden();
        $this->getJson($listings, $headers)->assertOk()->assertJsonPath('meta.total', $branch->pharmacyProducts()->count());
        $this->getJson($listingUrl, $outside)->assertNotFound();
        $this->patchJson($listingUrl, ['price' => '49.50'], $headers)->assertOk()->assertJsonPath('listing.price', '49.50');
        $this->patchJson($listingUrl, ['price' => '-1'], $headers)->assertUnprocessable();
        $this->postJson($listings, [
            'medicine' => ['name' => 'Synthetic developer draft', 'category_id' => $listing->catalogProduct->category_id],
            'price' => '25.00',
        ], $headers)->assertCreated()->assertJsonPath('listing.pharmacy_id', $branch->id)
            ->assertJsonPath('listing.catalog_product.status', 'draft')->assertJsonPath('listing.listing_status', 'inactive');
        $this->patchJson($operations, ['accepting_requests' => false], $headers)->assertOk()->assertJsonPath('data.accepting_requests', false);
        $this->assertTrue($other->fresh()->accepting_requests);
        $this->patchJson("/api/v1/pharmacy/branches/{$branch->id}/profile", ['address' => 'Updated branch address'], $headers)
            ->assertOk()->assertJsonPath('data.status', Pharmacy::PENDING)->assertJsonPath('data.platform_verified_at', null);
        $this->assertNull($branch->license()->first());
        $this->getJson($listingUrl, $headers)->assertOk()->assertJsonPath('data.price', '49.50');
        $this->patchJson($listingUrl, ['price' => '50.00'], $headers)->assertForbidden();
    }

    public function test_developer_can_review_a_local_prescription_only_in_the_selected_branch(): void
    {
        $this->seed(LocalMarketplaceDemoSeeder::class);
        $developer = User::where('role', User::ROLE_DEVELOPER)->firstOrFail();
        $customer = User::where('role', User::ROLE_CUSTOMER)->firstOrFail();
        $branch = Pharmacy::firstOrFail();
        $other = Pharmacy::whereKeyNot($branch->id)->firstOrFail();
        $image = 'Synthetic prescription image bytes';
        $prescription = PrescriptionRequest::create([
            'customer_id' => $customer->id,
            'pharmacy_id' => $branch->id,
            'pharmacy_name' => $branch->name,
            'submission_key' => 'developer-review-fixture',
            'image_mime' => 'image/png',
            'image_hash' => hash('sha256', $image),
            'image' => base64_encode($image),
        ]);
        $queue = '/api/v1/pharmacy/prescription-requests';
        $headers = ['X-Pharmacy-ID' => (string) $branch->id];
        $outside = ['X-Pharmacy-ID' => (string) $other->id];

        $this->actingAs($developer, 'sanctum');
        $this->getJson($queue)->assertUnprocessable();
        $this->getJson($queue, $headers)->assertOk()->assertJsonPath('data.0.id', $prescription->id);
        $this->getJson("$queue/{$prescription->id}/image", $outside)->assertNotFound();
        $response = $this->get("$queue/{$prescription->id}/image", $headers)->assertOk();
        $this->assertSame($image, $response->getContent());
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->patchJson("$queue/{$prescription->id}/review", ['review' => 'Synthetic reply'], $headers)
            ->assertOk()->assertJsonPath('data.review', 'Synthetic reply');
        $this->assertSame($developer->id, $prescription->fresh()->reviewed_by);
    }
}
