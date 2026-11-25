<?php

namespace Tests\Feature\Catalog;

use App\Domain\Catalog\Models\CatalogProduct;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\DosageForm;
use App\Models\User;
use Database\Seeders\CatalogLookupSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN_PRODUCTS = '/api/v1/admin/products';

    private const PUBLIC_PRODUCTS = '/api/v1/catalog/products';

    public function test_lookup_seeder_is_repeatable_and_lookups_are_public_and_paginated(): void
    {
        $this->seed(CatalogLookupSeeder::class);
        $this->seed(CatalogLookupSeeder::class);

        $this->assertDatabaseCount('categories', 4);
        $this->assertDatabaseCount('dosage_forms', 4);
        $this->getJson('/api/v1/categories?product_type=cosmetic&per_page=1')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.product_type', 'cosmetic');
        $this->getJson('/api/v1/dosage-forms')->assertOk()->assertJsonCount(4, 'data');
        $this->getJson('/api/v1/categories?product_type=Medicine')->assertUnprocessable()
            ->assertJsonValidationErrors('product_type');
        $this->assertThrows(
            fn () => DB::transaction(fn () => Category::create(['name' => 'Skin Care', 'product_type' => 'cosmetic'])),
            QueryException::class,
        );
    }

    public function test_distinct_pack_sizes_remain_distinct_and_public_reads_exclude_drafts(): void
    {
        $this->signInAsAdmin();
        $medicine = $this->medicine();
        $smallPack = $this->postJson(self::ADMIN_PRODUCTS, $medicine + ['package_quantity' => 24, 'status' => 'published'])
            ->assertCreated()->assertJsonPath('data.package_quantity', '24.000000')
            ->assertJsonPath('data.strengths.0.value', 500)->json('data.id');
        $largePack = $this->postJson(self::ADMIN_PRODUCTS, $medicine + ['package_quantity' => 48, 'status' => 'published'])
            ->assertCreated()->assertJsonPath('data.package_quantity', '48.000000')->json('data.id');
        $draft = $this->postJson(self::ADMIN_PRODUCTS, $medicine + ['package_quantity' => 96])
            ->assertCreated()->assertJsonPath('data.status', 'draft')->json('data.id');
        CatalogProduct::factory()->published()->create();

        $this->assertNotSame($smallPack, $largePack);
        $this->getJson(self::PUBLIC_PRODUCTS.'?category_id='.$medicine['category_id'].'&product_type=medicine&per_page=1')
            ->assertOk()->assertJsonPath('data.0.id', $smallPack)->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 2);
        $this->getJson(self::PUBLIC_PRODUCTS.'/'.$largePack)
            ->assertOk()->assertJsonPath('data.package_quantity', '48.000000')->assertJsonPath('data.barcodes', []);
        $this->getJson(self::PUBLIC_PRODUCTS.'/'.$draft)->assertNotFound()
            ->assertJsonPath('message', 'Catalog product not found.');
        $this->getJson(self::PUBLIC_PRODUCTS.'?per_page=101')->assertUnprocessable()->assertJsonValidationErrors('per_page');
    }

    public function test_publication_locks_variant_identity_and_keeps_display_updates_available(): void
    {
        $this->signInAsAdmin();
        $medicine = $this->medicine();
        unset($medicine['dosage_form_id'], $medicine['strengths']);

        $this->postJson(self::ADMIN_PRODUCTS, $medicine + ['status' => 'published'])
            ->assertUnprocessable()->assertJsonValidationErrors(['package_quantity', 'dosage_form_id', 'strengths']);
        $this->postJson(self::ADMIN_PRODUCTS, $medicine + [
            'strengths' => [['ingredient' => 'Synthetic ingredient', 'value' => 2, 'unit' => 'mg', 'denominator_unit' => 'mL']],
        ])->assertUnprocessable()->assertJsonValidationErrors('strengths.0.denominator_value');

        $product = CatalogProduct::factory()->create();
        $url = self::ADMIN_PRODUCTS.'/'.$product->id;
        $this->patchJson($url, ['package_quantity' => 2])->assertOk();
        $this->patchJson($url, ['status' => 'published'])->assertOk()->assertJsonPath('data.dosage_form_id', null);
        $this->patchJson($url, ['description' => 'Updated synthetic display copy'])->assertOk();
        $this->patchJson($url, ['status' => 'draft', 'package_quantity' => 3])->assertUnprocessable()
            ->assertJsonValidationErrors('identity');
        $this->patchJson($url, ['status' => 'draft'])->assertOk();
        $this->getJson(self::PUBLIC_PRODUCTS.'/'.$product->id)->assertNotFound();
        $this->patchJson($url, ['package_quantity' => 3])->assertUnprocessable()
            ->assertJsonValidationErrors('identity');
        $this->assertEquals(2, $product->fresh()->package_quantity);
    }

    public function test_barcode_conflicts_preserve_ownership_and_roll_back_multi_identifier_create(): void
    {
        $admin = $this->signInAsAdmin();
        $first = CatalogProduct::factory()->published()->create();
        $second = CatalogProduct::factory()->create();
        $barcodeUrl = fn (CatalogProduct $product) => self::ADMIN_PRODUCTS.'/'.$product->id.'/barcodes';
        $identifier = ['barcode' => '0012345', 'verification_source' => 'Synthetic packaging fixture'];

        $this->postJson($barcodeUrl($first), $identifier)->assertCreated()
            ->assertJsonPath('data.barcode', '0012345')->assertJsonPath('data.verified_by', $admin->id);
        $this->postJson($barcodeUrl($first), ['barcode' => '0098765'] + $identifier)->assertCreated();
        $this->getJson(self::PUBLIC_PRODUCTS.'/'.$first->id)->assertOk()
            ->assertJsonPath('data.barcodes', ['0012345', '0098765'])->assertJsonMissingPath('data.verification_source');
        $this->postJson($barcodeUrl($second), $identifier)->assertUnprocessable()->assertJsonValidationErrors('barcode');
        $this->postJson($barcodeUrl($second), ['barcode' => 12345] + $identifier)
            ->assertUnprocessable()->assertJsonValidationErrors('barcode');

        $this->postJson(self::ADMIN_PRODUCTS, [
            'name' => 'Synthetic rollback candidate',
            'product_type' => $first->product_type,
            'category_id' => $first->category_id,
            'barcodes' => [['barcode' => '0000111'] + $identifier, $identifier],
        ])->assertUnprocessable()->assertJsonValidationErrors('barcodes');
        $this->assertDatabaseMissing('catalog_products', ['name' => 'Synthetic rollback candidate']);
        $this->assertDatabaseMissing('product_barcodes', ['barcode' => '0000111']);
        $this->assertDatabaseHas('product_barcodes', ['barcode' => '0012345', 'product_id' => $first->id]);
    }

    public function test_admin_requests_and_database_constraints_enforce_category_compatibility(): void
    {
        $this->signInAsAdmin();
        $product = CatalogProduct::factory()->create();
        $this->patchJson(self::ADMIN_PRODUCTS.'/'.$product->id, ['product_type' => 'medicine'])
            ->assertUnprocessable()->assertJsonValidationErrors('category_id');
        $this->postJson(self::ADMIN_PRODUCTS, [
            'name' => 'Synthetic wrong category',
            'product_type' => 'medicine',
            'category_id' => $product->category_id,
        ])->assertUnprocessable()->assertJsonValidationErrors('category_id');
        $this->assertThrows(
            fn () => DB::transaction(fn () => CatalogProduct::factory()->create([
                'product_type' => 'medicine',
                'category_id' => $product->category_id,
            ])),
            QueryException::class,
        );
        $this->assertSame('cosmetic', $product->fresh()->product_type);
    }

    public function test_catalog_writes_reject_guests_non_admin_roles_and_suspended_admins(): void
    {
        $product = CatalogProduct::factory()->create();
        $this->postJson(self::ADMIN_PRODUCTS)->assertUnauthorized();

        foreach ([User::ROLE_CUSTOMER, User::ROLE_STAFF, User::ROLE_DEVELOPER] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]), 'sanctum');
            $this->postJson(self::ADMIN_PRODUCTS)->assertForbidden();
            $this->patchJson(self::ADMIN_PRODUCTS.'/'.$product->id)->assertForbidden();
            $this->postJson(self::ADMIN_PRODUCTS.'/'.$product->id.'/barcodes')->assertForbidden();
        }

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN, 'suspended_at' => now()]), 'sanctum');
        $this->postJson(self::ADMIN_PRODUCTS)->assertForbidden();
        $this->assertDatabaseCount('catalog_products', 1);
    }

    private function signInAsAdmin(): User
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin, 'sanctum');

        return $admin;
    }

    private function medicine(): array
    {
        return [
            'name' => 'Synthetic medicine variant',
            'product_type' => 'medicine',
            'category_id' => Category::create(['name' => 'Synthetic category', 'product_type' => 'medicine'])->id,
            'dosage_form_id' => DosageForm::create(['name' => 'Tablet'])->id,
            'strengths' => [['ingredient' => 'Synthetic ingredient', 'value' => 500, 'unit' => 'mg']],
            'package_unit' => 'tablet',
        ];
    }
}
