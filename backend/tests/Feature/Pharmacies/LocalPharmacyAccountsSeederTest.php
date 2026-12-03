<?php

namespace Tests\Feature\Pharmacies;

use App\Models\Pharmacy;
use App\Models\User;
use Database\Seeders\LocalMarketplaceDemoSeeder;
use Database\Seeders\LocalPharmacyAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class LocalPharmacyAccountsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_demo_account_has_only_its_own_branch_and_local_role(): void
    {
        $this->seed(LocalMarketplaceDemoSeeder::class);
        $this->seed(LocalPharmacyAccountsSeeder::class);
        $this->seed(LocalPharmacyAccountsSeeder::class);
        $this->assertDatabaseCount('users', 17);

        foreach (LocalMarketplaceDemoSeeder::BRANCH_NAMES as $slug => $name) {
            $branch = Pharmacy::where('name', $name)->sole();
            $other = Pharmacy::whereKeyNot($branch->id)->firstOrFail();
            $headers = ['X-Pharmacy-ID' => (string) $branch->id];
            foreach (['owner' => User::ROLE_OWNER, 'admin' => User::ROLE_ADMIN, 'staff' => User::ROLE_STAFF] as $label => $role) {
                $user = User::where('email', "$slug.$label@example.test")->sole();
                $this->assertTrue(Hash::check(sprintf('Demo-%s-%s-26!', ucfirst($slug), ucfirst($label)), $user->password));
                $this->actingAs($user, 'sanctum');
                $this->getJson('/api/v1/my-pharmacies')->assertOk()->assertJsonCount(1, 'data')
                    ->assertJsonPath('data.0.id', $branch->id)->assertJsonPath('data.0.pivot.role', $role);
                $this->getJson('/api/v1/pharmacy/orders', $headers)->assertOk();
                $this->getJson('/api/v1/pharmacy/orders', ['X-Pharmacy-ID' => (string) $other->id])->assertForbidden();
                $this->getJson('/api/v1/admin/pharmacies')->assertForbidden();
                $this->getJson('/api/v1/developer/pharmacies')->assertForbidden();
                $this->getJson('/api/v1/pharmacy/team', $headers)->assertStatus($role === User::ROLE_OWNER ? 200 : 403);
            }
        }
    }

    public function test_existing_accounts_are_neither_overwritten_nor_reassigned(): void
    {
        $this->seed(LocalMarketplaceDemoSeeder::class);
        $existing = User::factory()->create(['email' => 'station.admin@example.test']);

        try {
            $this->seed(LocalPharmacyAccountsSeeder::class);
            $this->fail('The seeder should reject a conflicting account.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('station.admin@example.test', $exception->getMessage());
        }

        $this->assertSame(0, $existing->pharmacies()->count());
        $this->assertDatabaseCount('users', 6);
        $this->assertDatabaseMissing('users', ['email' => 'delta.owner@example.test']);
    }
}
