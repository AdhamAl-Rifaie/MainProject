<?php

namespace Tests\Feature;

use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_restricted_routes_reject_guests_with_401(): void
    {
        $this->getJson('/api/admin/dashboard')
            ->assertUnauthorized();
    }

    public function test_users_without_the_required_role_receive_403(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/admin/dashboard')
            ->assertForbidden();
    }

    public function test_developer_can_access_role_restricted_routes_and_manage_products_globally(): void
    {
        $developer = User::factory()->create([
            'role' => User::ROLE_DEVELOPER,
        ]);

        $firstPharmacy = Pharmacy::forceCreate([
            'name' => 'First Pharmacy',
            'address' => '1 First Street',
        ]);
        $secondPharmacy = Pharmacy::forceCreate([
            'name' => 'Second Pharmacy',
            'address' => '2 Second Street',
        ]);

        $firstProduct = $firstPharmacy->products()->create([
            'name' => 'First Product',
            'price' => 10,
            'quantity' => 5,
        ]);
        $secondProduct = $secondPharmacy->products()->create([
            'name' => 'Second Product',
            'price' => 20,
            'quantity' => 8,
        ]);

        $this->actingAs($developer, 'sanctum')
            ->getJson('/api/admin/dashboard')
            ->assertOk();

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonCount(2, 'products');

        $this->postJson('/api/products', [
            'pharmacy_id' => $secondPharmacy->id,
            'name' => 'Developer Product',
            'price' => 30,
            'quantity' => 4,
        ])->assertCreated();

        $this->patchJson('/api/products/'.$secondProduct->id, [
            'name' => 'Updated by Developer',
        ])->assertOk();

        $this->deleteJson('/api/products/'.$firstProduct->id)
            ->assertOk();

        $this->assertDatabaseHas('products', [
            'pharmacy_id' => $secondPharmacy->id,
            'name' => 'Developer Product',
        ]);
        $this->assertDatabaseHas('products', [
            'id' => $secondProduct->id,
            'name' => 'Updated by Developer',
        ]);
        $this->assertDatabaseMissing('products', [
            'id' => $firstProduct->id,
        ]);
    }

    public function test_owner_can_manage_products_only_for_their_assigned_pharmacy(): void
    {
        $ownerPharmacy = Pharmacy::forceCreate([
            'name' => 'Owner Pharmacy',
            'address' => '1 Owner Street',
        ]);
        $otherPharmacy = Pharmacy::forceCreate([
            'name' => 'Other Pharmacy',
            'address' => '2 Other Street',
        ]);
        $owner = User::factory()->create([
            'role' => User::ROLE_OWNER,
            'pharmacy_id' => $ownerPharmacy->id,
        ]);
        $ownerProduct = $ownerPharmacy->products()->create([
            'name' => 'Owner Product',
            'price' => 10,
            'quantity' => 5,
        ]);
        $otherProduct = $otherPharmacy->products()->create([
            'name' => 'Other Product',
            'price' => 20,
            'quantity' => 8,
        ]);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/owner/dashboard')
            ->assertOk();

        $this->getJson('/api/pharmacy/dashboard')
            ->assertOk();

        $this->getJson('/api/developer/dashboard')
            ->assertForbidden();

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.id', $ownerProduct->id);

        $this->postJson('/api/products', [
            'name' => 'New Owner Product',
            'price' => 12,
            'quantity' => 3,
        ])->assertCreated();

        $this->patchJson('/api/products/'.$ownerProduct->id, [
            'name' => 'Updated Owner Product',
        ])->assertOk();

        $this->getJson('/api/products/'.$otherProduct->id)
            ->assertNotFound();

        $this->patchJson('/api/products/'.$otherProduct->id, [
            'name' => 'Unauthorized Change',
        ])->assertNotFound();

        $this->deleteJson('/api/products/'.$otherProduct->id)
            ->assertNotFound();

        $this->postJson('/api/products', [
            'pharmacy_id' => $otherPharmacy->id,
            'name' => 'Invalid Owner Product',
            'price' => 12,
            'quantity' => 3,
        ])->assertInvalid(['pharmacy_id']);

        $this->patchJson('/api/products/'.$ownerProduct->id, [
            'pharmacy_id' => $otherPharmacy->id,
        ])->assertInvalid(['pharmacy_id']);

        $this->assertDatabaseHas('products', [
            'id' => $ownerProduct->id,
            'pharmacy_id' => $ownerPharmacy->id,
            'name' => 'Updated Owner Product',
        ]);
        $this->assertDatabaseHas('products', [
            'pharmacy_id' => $ownerPharmacy->id,
            'name' => 'New Owner Product',
        ]);
        $this->assertDatabaseHas('products', [
            'id' => $otherProduct->id,
            'pharmacy_id' => $otherPharmacy->id,
            'name' => 'Other Product',
        ]);
    }

    public function test_pharmacy_staff_keeps_access_to_their_assigned_pharmacy_products(): void
    {
        $pharmacy = Pharmacy::forceCreate([
            'name' => 'Staff Pharmacy',
            'address' => '1 Staff Street',
        ]);
        $staff = User::factory()->create([
            'role' => 'pharmacy_staff',
            'pharmacy_id' => $pharmacy->id,
        ]);
        $pharmacy->products()->create([
            'name' => 'Staff Product',
            'price' => 10,
            'quantity' => 5,
        ]);

        $this->actingAs($staff, 'sanctum')
            ->getJson('/api/pharmacy/dashboard')
            ->assertOk();

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonCount(1, 'products');
    }

    public function test_public_registration_cannot_assign_a_privileged_role(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Self Promoting User',
            'email' => 'self-promoting@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => User::ROLE_DEVELOPER,
        ])
            ->assertCreated()
            ->assertJsonPath('user.role', 'customer');

        $this->assertDatabaseHas('users', [
            'email' => 'self-promoting@example.com',
            'role' => 'customer',
        ]);
    }
}
