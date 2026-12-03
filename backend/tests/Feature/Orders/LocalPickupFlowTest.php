<?php

namespace Tests\Feature\Orders;

use App\Domain\Orders\Models\Order;
use App\Models\Pharmacy;
use App\Models\User;
use Database\Seeders\LocalMarketplaceDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class LocalPickupFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_supports_all_logins_directory_comparison_and_saved_checkout(): void
    {
        $this->seed(LocalMarketplaceDemoSeeder::class);
        $this->seed(LocalMarketplaceDemoSeeder::class);
        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('pharmacies', 4);
        $this->assertDatabaseCount('orders', 2);

        foreach ([
            'admin' => User::ROLE_ADMIN,
            'developer' => User::ROLE_DEVELOPER,
            'owner' => User::ROLE_OWNER,
            'staff' => User::ROLE_STAFF,
            'customer' => User::ROLE_CUSTOMER,
        ] as $name => $role) {
            $this->postJson('/api/v1/login', ['email' => "$name@email.com", 'password' => 'newpassword123'])
                ->assertOk()->assertJsonPath('user.role', $role);
        }

        $pharmacyId = $this->getJson('/api/v1/pharmacies?'.http_build_query(['q' => 'الدلتا']))
            ->assertOk()->assertJsonCount(1, 'data')->json('data.0.id');
        $this->getJson("/api/v1/pharmacies/$pharmacyId/products")->assertOk()->assertJsonCount(5, 'data');
        $productId = $this->getJson('/api/v1/catalog/products?'.http_build_query(['q' => 'باراسيتامول']))
            ->assertOk()->assertJsonCount(2, 'data')->json('data.0.id');
        $this->getJson("/api/v1/catalog/products/$productId/offers?sort=distance&latitude=30.970632&longitude=31.166902")
            ->assertOk()->assertJsonCount(4, 'data')->assertJsonPath('data.0.pharmacy.name', 'صيدلية المحطة التجريبية');

        $customer = User::where('email', 'customer@email.com')->firstOrFail();
        $this->actingAs($customer, 'sanctum');
        $payload = $this->checkoutPayload(Pharmacy::findOrFail($pharmacyId));
        $id = $this->postJson('/api/v1/orders', $payload)->assertSuccessful()
            ->assertJsonPath('data.status', Order::PENDING)
            ->assertJsonCount(2, 'data.items')
            ->json('data.id');
        $this->postJson('/api/v1/orders', $payload)->assertSuccessful()->assertJsonPath('data.id', $id);
        $this->assertDatabaseCount('orders', 3);
        $this->getJson('/api/v1/orders')->assertOk()->assertJsonPath('data.0.id', $id);
        $this->getJson("/api/v1/orders/$id")->assertOk()
            ->assertJsonMissingPath('data.customer')
            ->assertJsonPath('data.items.0.unit_price_minor', $payload['items'][0]['unit_price_minor']);

        $payload['items'][0]['quantity'] = 99;
        $this->postJson('/api/v1/orders', $payload)->assertConflict();
        $payload['checkout_key'] = (string) Str::uuid();
        $payload['items'][0]['unit_price_minor'] = 1;
        $this->postJson('/api/v1/orders', $payload)->assertConflict();
        $this->assertDatabaseCount('orders', 3);

        $other = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $this->actingAs($other, 'sanctum')->getJson("/api/v1/orders/$id")->assertNotFound();
    }

    public function test_legacy_dashboard_allows_assigned_staff_to_update_orders_and_enforces_expiry(): void
    {
        $this->seed(LocalMarketplaceDemoSeeder::class);
        $order = Order::where('status', Order::PENDING)->firstOrFail();
        $other = Pharmacy::query()->whereKeyNot($order->pharmacy_id)->firstOrFail();
        $customer = User::where('email', 'customer@email.com')->firstOrFail();
        $staff = User::where('email', 'staff@email.com')->firstOrFail();
        $url = "/dashboard/pharmacies/$order->pharmacy_id/orders";

        $this->actingAs($customer, 'web')->withSession(['dashboard_auth_version' => $customer->session_version])
            ->patch("$url/$order->id", ['status' => 'accepted'])->assertForbidden();
        $this->actingAs($staff, 'web')->withSession(['dashboard_auth_version' => $staff->session_version])
            ->get($url)->assertOk()->assertSee("Order #$order->id")->assertSee($customer->email)->assertSee('value="accepted"', false);
        $this->patch("/dashboard/pharmacies/$other->id/orders/$order->id", ['status' => 'accepted'])->assertNotFound();
        $this->patch("$url/$order->id", ['status' => 'completed'])->assertConflict();
        $this->patch("$url/$order->id", ['status' => 'accepted'])->assertRedirect($url);
        $this->patch("$url/$order->id", ['status' => 'accepted'])->assertRedirect($url);
        $this->assertCount(2, $order->fresh()->history);
        $order->refresh()->update(['status' => Order::PENDING, 'expires_at' => now()->subMinute()]);
        $this->patch("$url/$order->id", ['status' => 'accepted'])->assertConflict();
        $this->assertSame('expired', $order->fresh()->currentStatus());
    }

    private function checkoutPayload(Pharmacy $pharmacy): array
    {
        return [
            'pharmacy_id' => $pharmacy->id,
            'checkout_key' => (string) Str::uuid(),
            'items' => $pharmacy->pharmacyProducts()->orderBy('id')->limit(2)->get()->map(fn ($listing) => [
                'listing_id' => $listing->id,
                'quantity' => 2,
                'unit_price_minor' => (int) str_replace('.', '', $listing->price),
            ])->all(),
        ];
    }
}
