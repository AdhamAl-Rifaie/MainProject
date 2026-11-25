<?php

namespace Tests\Feature\Catalog;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class CatalogAdminDependencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_admin_guard_accepts_only_platform_admin_bearer_tokens(): void
    {
        $this->getJson('/api/v1/admin/dashboard')->assertUnauthorized();

        foreach ([User::ROLE_ADMIN, User::ROLE_CUSTOMER, User::ROLE_STAFF, User::ROLE_DEVELOPER] as $role) {
            Auth::forgetGuards();
            Auth::shouldUse('web');
            $token = User::factory()->create(['role' => $role])->createToken('catalog-test');
            $this->getJson('/api/v1/admin/dashboard', ['Authorization' => 'Bearer '.$token->plainTextToken])
                ->assertStatus($role === User::ROLE_ADMIN ? 200 : 403);
        }
    }
}
