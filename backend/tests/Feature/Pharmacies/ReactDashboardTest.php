<?php

namespace Tests\Feature\Pharmacies;

use App\Domain\Orders\Models\Order;
use App\Models\Pharmacy;
use App\Models\User;
use Database\Seeders\LocalMarketplaceDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReactDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_browser_login_creates_only_a_session_and_revokes_it_on_sign_out(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'password' => 'newpassword123']);
        $this->postJson('/dashboard/session', ['email' => $user->email, 'password' => 'incorrect'])->assertUnprocessable();
        $this->postJson('/dashboard/session', ['email' => $user->email, 'password' => 'newpassword123'])
            ->assertOk()->assertJsonPath('data.role', User::ROLE_CUSTOMER)->assertJsonMissingPath('token');
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->deleteJson('/dashboard/session')->assertNoContent();
        $this->assertGuest('web');
    }

    public function test_owner_can_appoint_a_manager_only_for_an_owned_pharmacy(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);
        $candidate = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $developer = User::factory()->create(['role' => User::ROLE_DEVELOPER]);
        $branch = Pharmacy::factory()->create(['status' => Pharmacy::ACTIVE, 'platform_verified_at' => now()]);
        $other = Pharmacy::factory()->create(['status' => Pharmacy::ACTIVE, 'platform_verified_at' => now()]);
        $branch->users()->attach($owner->id, ['role' => User::ROLE_OWNER]);
        $headers = ['X-Pharmacy-ID' => (string) $branch->id];
        $this->actingAs($owner, 'sanctum');

        $this->putJson('/api/v1/pharmacy/team/manager', ['email' => $candidate->email], [
            'X-Pharmacy-ID' => (string) $other->id,
        ])->assertForbidden();
        $this->putJson('/api/v1/pharmacy/team/manager', ['email' => $developer->email], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->putJson('/api/v1/pharmacy/team/manager', ['email' => $owner->email], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->putJson('/api/v1/pharmacy/team/manager', ['email' => $candidate->email], $headers)
            ->assertNoContent();
        $this->getJson('/api/v1/pharmacy/team', $headers)->assertOk()->assertJsonCount(2, 'data');
        $this->assertSame(User::ROLE_CUSTOMER, $candidate->fresh()->role);
        $this->deleteJson("/api/v1/pharmacy/team/manager/{$owner->id}", [], $headers)->assertNotFound();

        $this->actingAs($candidate, 'sanctum')->getJson('/api/v1/pharmacy/listings', $headers)->assertOk();
        $this->getJson('/api/v1/pharmacy/orders', $headers)->assertOk();
        $this->getJson('/api/v1/pharmacy/team', $headers)->assertForbidden();
        $this->getJson('/api/v1/admin/pharmacies')->assertForbidden();

        $this->actingAs($owner, 'sanctum')->deleteJson("/api/v1/pharmacy/team/manager/{$candidate->id}", [], $headers)
            ->assertNoContent();
        $this->actingAs($candidate, 'sanctum')->getJson('/api/v1/pharmacy/orders', $headers)->assertForbidden();
    }

    public function test_pharmacy_api_returns_and_updates_only_the_selected_order_queue(): void
    {
        $this->seed(LocalMarketplaceDemoSeeder::class);
        $order = Order::where('status', Order::PENDING)->firstOrFail();
        $staff = User::where('email', 'staff@email.com')->firstOrFail();
        $other = Pharmacy::whereKeyNot($order->pharmacy_id)->firstOrFail();
        $orderHeaders = ['X-Pharmacy-ID' => (string) $order->pharmacy_id];
        $otherHeaders = ['X-Pharmacy-ID' => (string) $other->id];
        $endpoint = "/api/v1/pharmacy/orders/{$order->id}/status";
        $this->actingAs($staff, 'sanctum');
        $this->getJson('/api/v1/pharmacy/orders', $orderHeaders)
            ->assertOk()->assertJsonPath('summary.pending', 1)->assertJsonPath('summary.ready', 1);
        $this->getJson('/api/v1/pharmacy/orders', $otherHeaders)->assertOk()->assertJsonCount(0, 'data');
        $this->patchJson($endpoint, ['status' => 'accepted'], $otherHeaders)->assertNotFound();
        $this->patchJson($endpoint, ['status' => 'completed'], $orderHeaders)->assertConflict();
        $this->patchJson($endpoint, ['status' => 'accepted'], $orderHeaders)
            ->assertOk()->assertJsonPath('data.status', 'accepted')->assertJsonPath('data.next_statuses.0', 'preparing');
        $this->patchJson($endpoint, ['status' => 'accepted'], $orderHeaders)->assertOk()->assertJsonCount(2, 'data.history');
    }

    public function test_hired_managers_and_staff_can_moderate_orders_only_within_their_branch(): void
    {
        $this->seed(LocalMarketplaceDemoSeeder::class);
        $order = Order::where('status', Order::PENDING)->firstOrFail();
        $branch = Pharmacy::findOrFail($order->pharmacy_id);
        $owner = $branch->users()->wherePivot('role', User::ROLE_OWNER)->firstOrFail();
        $manager = User::factory()->create();
        $staff = User::factory()->create();
        $reviewer = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $unowned = Pharmacy::whereKeyNot($branch->id)->firstOrFail();
        $branchHeaders = ['X-Pharmacy-ID' => (string) $branch->id];
        $outsideHeaders = ['X-Pharmacy-ID' => (string) $unowned->id];
        $queue = '/api/v1/pharmacy/orders';
        $rejectable = $order->replicate();
        $rejectable->checkout_key = 'branch-staff-rejection';
        $rejectable->save();
        $outsideOrder = $order->replicate();
        $outsideOrder->checkout_key = 'other-branch-order';
        $outsideOrder->pharmacy_id = $unowned->id;
        $outsideOrder->save();

        $this->actingAs($reviewer, 'sanctum');
        $this->getJson('/api/v1/admin/pharmacies')->assertOk();
        $this->putJson('/api/v1/pharmacy/team/manager', ['email' => $manager->email], $branchHeaders)->assertForbidden();
        $this->patchJson("/api/v1/pharmacy/branches/{$branch->id}/profile", ['address' => 'Outside'], $branchHeaders)->assertForbidden();
        $this->patchJson("$queue/{$order->id}/status", ['status' => 'accepted'], $branchHeaders)->assertForbidden();

        $this->actingAs($owner, 'sanctum');
        $this->putJson('/api/v1/pharmacy/team/manager', ['email' => $manager->email], $branchHeaders)->assertNoContent();
        $this->putJson('/api/v1/pharmacy/team/staff', ['email' => $staff->email], $branchHeaders)->assertNoContent();
        $this->assertSame(User::ROLE_CUSTOMER, $manager->fresh()->role);

        $this->actingAs($manager, 'sanctum');
        $this->getJson('/api/v1/admin/pharmacies')->assertForbidden();
        $this->getJson('/api/v1/pharmacy/listings', $branchHeaders)->assertOk();
        $this->getJson('/api/v1/pharmacy/listings', $outsideHeaders)->assertForbidden();
        $this->putJson('/api/v1/pharmacy/team/manager', ['email' => $staff->email], $branchHeaders)->assertForbidden();
        $this->patchJson("/api/v1/pharmacy/branches/{$branch->id}/profile", ['address' => 'Denied'], $branchHeaders)->assertForbidden();
        $this->patchJson("$queue/{$outsideOrder->id}/status", ['status' => 'accepted'], $branchHeaders)->assertNotFound();
        $this->patchJson("$queue/{$order->id}/status", ['status' => 'accepted'], $branchHeaders)
            ->assertOk()->assertJsonPath('data.status', 'accepted');

        $this->actingAs($staff, 'sanctum');
        $this->getJson('/api/v1/pharmacy/listings', $branchHeaders)->assertOk();
        $this->patchJson("$queue/{$rejectable->id}/status", ['status' => 'rejected'], $branchHeaders)
            ->assertOk()->assertJsonPath('data.status', 'rejected');
        $this->getJson($queue, $outsideHeaders)->assertForbidden();

        $this->actingAs($owner, 'sanctum')->deleteJson("/api/v1/pharmacy/team/manager/{$manager->id}", [], $branchHeaders)->assertNoContent();
        $this->actingAs($manager, 'sanctum')->getJson($queue, $branchHeaders)->assertForbidden();
    }
}
