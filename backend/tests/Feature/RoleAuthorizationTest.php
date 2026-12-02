<?php

namespace Tests\Feature;

use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_developer_can_manage_pharmacies_and_read_global_totals(): void
    {
        $pharmacy = $this->pharmacy();
        $product = $pharmacy->products()->create(['name' => 'Private stock', 'price' => 10, 'quantity' => 1]);
        User::factory()->create(['last_active_at' => now()->subMinute()]);
        User::factory()->create(['last_active_at' => now()->subDays(7)]);
        User::factory()->create(['last_active_at' => now(), 'suspended_at' => now()]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $developer = User::factory()->create(['role' => User::ROLE_DEVELOPER]);

        $this->getJson('/api/developer/dashboard')->assertUnauthorized();
        $this->getJson('/api/v1/developer/dashboard')->assertUnauthorized();
        $this->actingAs($admin, 'sanctum')->getJson('/api/developer/dashboard')->assertForbidden();
        $this->postJson('/api/developer/pharmacies', ['name' => 'Restricted', 'address' => 'Cairo'])->assertForbidden();
        $this->actingAs($developer, 'sanctum')->getJson('/api/developer/dashboard')
            ->assertOk()
            ->assertJsonPath('total_products', 1)
            ->assertJsonPath('total_pharmacies', 1)
            ->assertJsonPath('total_users', 5)
            ->assertJsonPath('online_customers', 1)
            ->assertJsonPath('active_customers', 2)
            ->assertDontSee('Private stock');
        $this->getJson('/api/v1/developer/dashboard')->assertOk()->assertJsonPath('total_products', 1);
        $this->getJson('/api/products')->assertForbidden();
        $this->getJson("/api/products/{$product->id}")->assertForbidden();
        $this->postJson('/api/products', ['name' => 'Forbidden'])->assertForbidden();
        $this->patchJson("/api/products/{$product->id}", ['name' => 'Forbidden'])->assertForbidden();
        $this->deleteJson("/api/products/{$product->id}")->assertForbidden();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Private stock']);
    }

    public function test_membership_role_and_pharmacy_context_scope_product_operations(): void
    {
        $staff = User::factory()->create();
        $first = $this->pharmacy();
        $second = $this->pharmacy();
        $outside = $this->pharmacy();
        $first->users()->attach($staff, ['role' => User::ROLE_STAFF]);
        $second->users()->attach($staff, ['role' => User::ROLE_ADMIN]);
        $private = $outside->products()->create(['name' => 'Other pharmacy stock', 'price' => 10, 'quantity' => 1]);
        $data = ['name' => 'Own stock', 'price' => 10, 'quantity' => 1];

        $firstHeaders = ['X-Pharmacy-ID' => (string) $first->id];
        $secondHeaders = ['X-Pharmacy-ID' => (string) $second->id];
        $this->actingAs($staff, 'sanctum')->postJson('/api/products', $data, $firstHeaders)->assertCreated();
        $this->getJson('/api/products', $firstHeaders)->assertOk()->assertJsonCount(1, 'products');
        $this->getJson("/api/products/{$private->id}", $firstHeaders)->assertNotFound();
        $this->patchJson("/api/products/{$private->id}", ['quantity' => 0], $firstHeaders)->assertNotFound();
        $this->deleteJson("/api/products/{$private->id}", [], $firstHeaders)->assertNotFound();
        $this->postJson('/api/products', $data + ['pharmacy_id' => $outside->id], $firstHeaders)->assertUnprocessable();
        $this->getJson('/api/products', $secondHeaders)->assertOk()->assertJsonCount(0, 'products');
        $this->getJson('/api/products', ['X-Pharmacy-ID' => (string) $outside->id])->assertForbidden();
        $this->getJson('/api/my-pharmacies')->assertOk()->assertJsonCount(2, 'data');

        $this->getJson('/api/products')->assertUnprocessable();
        $this->postJson('/api/products', $data, $secondHeaders)->assertCreated();
        $this->assertDatabaseHas('products', ['pharmacy_id' => $second->id, 'name' => $data['name']]);
        $this->assertDatabaseHas('products', ['id' => $private->id, 'quantity' => 1]);
    }

    public function test_pharmacy_lifecycle_and_admin_assignment_are_explicitly_authorized(): void
    {
        $developer = User::factory()->create(['role' => User::ROLE_DEVELOPER]);
        $owner = User::factory()->create();
        $otherOwner = User::factory()->create();
        $admin = User::factory()->create();
        $outside = $this->pharmacy();
        $outside->users()->attach($otherOwner, ['role' => User::ROLE_OWNER]);

        $response = $this->actingAs($developer, 'sanctum')->postJson('/api/developer/pharmacies', [
            'name' => 'New pharmacy', 'address' => 'Cairo', 'status' => Pharmacy::ACTIVE,
        ])->assertCreated()->assertJsonPath('status', Pharmacy::PENDING);
        $id = $response->json('id');
        $url = "/api/developer/pharmacies/{$id}";
        $confirm = "/api/pharmacies/{$id}/confirm";

        $this->putJson("$url/staff", ['user_id' => $owner->id, 'role' => User::ROLE_OWNER])->assertOk();
        $this->putJson("$url/staff", ['user_id' => $admin->id, 'role' => User::ROLE_ADMIN])->assertOk();
        $this->getJson("$url/staff")->assertOk()->assertJsonCount(2, 'data')->assertJsonMissingPath('data.0.password');
        $this->postJson($confirm)->assertForbidden();
        $this->patchJson("$url/status", ['status' => Pharmacy::ACTIVE])->assertUnprocessable();

        $this->actingAs($otherOwner, 'sanctum')->postJson($confirm)->assertForbidden();
        $this->actingAs($admin, 'sanctum')->postJson($confirm)->assertForbidden();
        $this->actingAs($owner, 'sanctum')->getJson('/api/products')->assertForbidden();
        $confirmedAt = $this->postJson($confirm)->assertOk()->assertJsonPath('confirmed_by', $owner->id)
            ->json('confirmed_at');
        $this->assertNotNull($confirmedAt);
        $this->travel(1)->minute();
        $this->postJson($confirm)->assertOk()->assertJsonPath('confirmed_at', $confirmedAt);
        $this->travelBack();
        $product = Pharmacy::findOrFail($id)->products()->create(['name' => 'Retained stock', 'price' => 10, 'quantity' => 1]);
        $this->getJson('/api/products')->assertOk();

        $this->actingAs($developer, 'sanctum')->patchJson("$url/status", ['status' => Pharmacy::SUSPENDED])->assertOk();
        $this->actingAs($owner, 'sanctum')->getJson('/api/products')->assertForbidden();
        $this->postJson($confirm)->assertConflict();
        $this->actingAs($developer, 'sanctum')->patchJson("$url/status", ['status' => Pharmacy::PENDING])->assertOk();
        $this->actingAs($owner, 'sanctum')->postJson($confirm)->assertOk();
        $this->actingAs($developer, 'sanctum')->deleteJson($url)->assertNoContent();
        $this->assertSoftDeleted('pharmacies', ['id' => $id]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'pharmacy_id' => $id]);
        $this->actingAs($owner, 'sanctum')->getJson('/api/products')->assertForbidden();
    }

    public function test_both_api_prefixes_preserve_membership_json_and_validation(): void
    {
        $owner = User::factory()->create();
        $pharmacy = $this->pharmacy();
        $pharmacy->users()->attach($owner, ['role' => User::ROLE_OWNER]);
        $membership = array_intersect_key($owner->pharmacies()->firstOrFail()->toArray(), array_flip([
            'id', 'name', 'address', 'phone', 'email', 'status', 'confirmed_at', 'confirmed_by',
            'deleted_at', 'created_at', 'updated_at', 'pivot',
        ]));

        $this->actingAs($owner, 'sanctum');

        foreach (['/api', '/api/v1'] as $prefix) {
            $this->getJson("$prefix/my-pharmacy")->assertOk()->assertExactJson(['pharmacy' => $membership]);
            $this->getJson("$prefix/my-pharmacies")->assertOk()
                ->assertJsonStructure(['data', 'current_page', 'last_page', 'per_page', 'total'])
                ->assertJsonPath('data.0', $membership);
            $this->getJson("$prefix/my-pharmacy", ['X-Pharmacy-ID' => 'invalid'])
                ->assertUnprocessable()
                ->assertJsonPath('message', 'Select a valid pharmacy.');
        }
    }

    public function test_public_registration_cannot_assign_a_privileged_role_or_membership(): void
    {
        $pharmacy = $this->pharmacy();
        $this->postJson('/api/register', [
            'name' => 'New customer',
            'email' => 'customer@example.test',
            'password' => 'a-long-test-password',
            'password_confirmation' => 'a-long-test-password',
            'role' => User::ROLE_DEVELOPER,
            'pharmacy_id' => $pharmacy->id,
        ])->assertCreated()->assertJsonPath('user.role', User::ROLE_CUSTOMER)->assertJsonMissingPath('user.password');
        $this->assertDatabaseCount('pharmacy_memberships', 0);
    }

    public function test_existing_pharmacy_assignments_are_migrated_to_local_roles(): void
    {
        $migration = require database_path('migrations/2026_11_23_000000_add_pharmacy_memberships_and_access_state.php');
        $migration->down();

        $pharmacy = DB::table('pharmacies')->insertGetId(['name' => 'Existing pharmacy', 'address' => 'Cairo']);
        $product = DB::table('products')->insertGetId([
            'pharmacy_id' => $pharmacy, 'name' => 'Existing product', 'price' => 10, 'quantity' => 1,
        ]);
        $owner = DB::table('users')->insertGetId([
            'name' => 'Existing owner',
            'email' => 'owner@example.test',
            'password' => 'unused-by-this-test',
            'role' => User::ROLE_OWNER,
            'pharmacy_id' => $pharmacy,
        ]);

        $migration->up();

        $this->assertDatabaseHas('pharmacy_memberships', [
            'user_id' => $owner,
            'pharmacy_id' => $pharmacy,
            'role' => User::ROLE_OWNER,
        ]);
        $this->assertDatabaseHas('pharmacies', ['id' => $pharmacy, 'status' => Pharmacy::PENDING]);
        $this->assertDatabaseHas('products', ['id' => $product, 'pharmacy_id' => $pharmacy]);
    }

    private function pharmacy(): Pharmacy
    {
        $pharmacy = Pharmacy::create(['name' => fake()->company(), 'address' => 'Cairo']);
        $pharmacy->forceFill(['status' => Pharmacy::ACTIVE])->save();

        return $pharmacy;
    }
}
