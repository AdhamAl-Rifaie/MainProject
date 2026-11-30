<?php

namespace Tests\Feature\Listings;

use App\Domain\Catalog\Models\CatalogProduct;
use App\Domain\Catalog\Models\Category;
use App\Domain\Listings\Models\PharmacyProduct;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PharmacyListingsTest extends TestCase
{
    use RefreshDatabase;

    private const LISTINGS = '/api/v1/pharmacy/listings';

    public function test_owner_can_create_list_retrieve_update_change_status_and_delete_a_listing(): void
    {
        [$owner, $pharmacy] = $this->eligibleOwner();
        $catalogProduct = CatalogProduct::factory()->published()->create();
        $this->actingAs($owner, 'sanctum');

        $response = $this->postJson(self::LISTINGS, [
            'catalog_product_id' => $catalogProduct->id,
            'price' => 125.50,
            'local_name' => 'Local pharmacy name',
            'local_sku' => 'LOCAL-001',
        ])->assertCreated()->assertJsonPath('listing.catalog_product_id', $catalogProduct->id)
            ->assertJsonPath('listing.price', '125.50')
            ->assertJsonPath('listing.listing_status', PharmacyProduct::ACTIVE);

        $listingId = $response->json('listing.id');
        $this->getJson(self::LISTINGS)->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $listingId);
        $this->getJson(self::LISTINGS.'/'.$listingId)->assertOk()
            ->assertJsonPath('data.catalog_product.id', $catalogProduct->id);
        $this->patchJson(self::LISTINGS.'/'.$listingId, [
            'price' => 130,
            'local_name' => null,
            'local_sku' => 'LOCAL-002',
        ])->assertOk()->assertJsonPath('listing.price', '130.00');
        $this->patchJson(self::LISTINGS.'/'.$listingId.'/status', [
            'listing_status' => PharmacyProduct::INACTIVE,
        ])->assertOk()->assertJsonPath('listing.listing_status', PharmacyProduct::INACTIVE);
        $this->deleteJson(self::LISTINGS.'/'.$listingId)->assertOk();
        $this->assertDatabaseMissing('pharmacy_products', ['id' => $listingId]);
        $this->assertDatabaseHas('catalog_products', ['id' => $catalogProduct->id]);
        $this->assertDatabaseHas('pharmacies', ['id' => $pharmacy->id]);
    }

    public function test_duplicate_creation_is_prevented(): void
    {
        [$owner, $pharmacy] = $this->eligibleOwner();
        $catalogProduct = CatalogProduct::factory()->published()->create();
        $this->actingAs($owner, 'sanctum');
        $payload = ['catalog_product_id' => $catalogProduct->id, 'price' => 10];

        $this->postJson(self::LISTINGS, $payload)->assertCreated();
        $this->postJson(self::LISTINGS, $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('catalog_product_id');
        $this->assertDatabaseCount('pharmacy_products', 1);
    }

    public function test_staff_can_create_a_private_medicine_and_listing_without_a_catalog_id(): void
    {
        [, $pharmacy] = $this->eligibleOwner();
        $staff = User::factory()->create(['role' => User::ROLE_STAFF]);
        $pharmacy->users()->attach($staff, ['role' => User::ROLE_STAFF]);
        $category = Category::create(['name' => 'Medicines', 'product_type' => CatalogProduct::MEDICINE]);
        $payload = [
            'medicine' => ['name' => 'Example 20 mg · 10 tablets', 'category_id' => $category->id, 'manufacturer' => 'Example Labs'],
            'price' => 35.5,
            'local_sku' => 'NEW-001',
        ];
        $this->actingAs($staff, 'sanctum');

        $response = $this->postJson(self::LISTINGS, $payload)->assertCreated()
            ->assertJsonPath('listing.catalog_product.status', CatalogProduct::DRAFT)
            ->assertJsonPath('listing.listing_status', PharmacyProduct::INACTIVE)
            ->assertJsonPath('listing.pharmacy_id', $pharmacy->id)
            ->assertJsonPath('listing.price', '35.50')
            ->assertJsonPath('listing.local_sku', 'NEW-001');
        $listingId = $response->json('listing.id');
        $productId = $response->json('listing.catalog_product_id');

        $this->getJson(self::LISTINGS)->assertOk()->assertJsonPath('data.0.id', $listingId);
        $this->getJson('/api/v1/catalog/products/'.$productId)->assertNotFound();
        $this->getJson('/api/v1/pharmacies/'.$pharmacy->id.'/products')->assertOk()->assertJsonCount(0, 'data');
        $this->patchJson(self::LISTINGS.'/'.$listingId.'/status', [
            'listing_status' => PharmacyProduct::ACTIVE,
        ])->assertUnprocessable()->assertJsonValidationErrors('listing_status');
        $this->postJson(self::LISTINGS, $payload)->assertUnprocessable()->assertJsonValidationErrors('medicine.name');
        $this->assertDatabaseCount('catalog_products', 1);
        $this->assertDatabaseCount('pharmacy_products', 1);
        $this->assertDatabaseHas('catalog_products', [
            'id' => $productId,
            'category_id' => $category->id,
            'manufacturer' => 'Example Labs',
            'first_published_at' => null,
        ]);
    }

    public function test_manual_medicine_creation_requires_valid_fields_and_pharmacy_membership(): void
    {
        [$owner, $pharmacy] = $this->eligibleOwner();
        $category = Category::create(['name' => 'Medicines', 'product_type' => CatalogProduct::MEDICINE]);
        $cosmetics = Category::create(['name' => 'Cosmetics', 'product_type' => CatalogProduct::COSMETIC]);
        $existing = CatalogProduct::factory()->published()->create();
        $payload = ['medicine' => ['name' => 'Example', 'category_id' => $category->id], 'price' => 10];
        $headers = ['X-Pharmacy-ID' => (string) $pharmacy->id];
        $this->actingAs(User::factory()->create(['role' => User::ROLE_DEVELOPER]), 'sanctum');
        $this->postJson(self::LISTINGS, $payload, $headers)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_OWNER]), 'sanctum');
        $this->postJson(self::LISTINGS, $payload, $headers)->assertForbidden();

        $this->actingAs($owner, 'sanctum');
        $this->postJson(self::LISTINGS, ['price' => 10])->assertUnprocessable()
            ->assertJsonValidationErrors(['catalog_product_id', 'medicine']);
        $this->postJson(self::LISTINGS, $payload + ['catalog_product_id' => $existing->id])->assertUnprocessable()
            ->assertJsonValidationErrors('catalog_product_id');
        $this->postJson(self::LISTINGS, [
            'medicine' => ['name' => ' ', 'category_id' => $cosmetics->id],
            'price' => 10,
        ])->assertUnprocessable()->assertJsonValidationErrors(['medicine.name', 'medicine.category_id']);
        $this->postJson(self::LISTINGS, array_replace_recursive($payload, [
            'medicine' => ['status' => CatalogProduct::PUBLISHED],
        ]))->assertUnprocessable()->assertJsonValidationErrors('medicine');
        $this->assertDatabaseCount('catalog_products', 1);
        $this->assertDatabaseCount('pharmacy_products', 0);
    }

    public function test_cross_tenant_access_and_multi_pharmacy_selection_are_enforced(): void
    {
        [$owner, $first] = $this->eligibleOwner();
        $second = Pharmacy::factory()->create([
            'status' => Pharmacy::ACTIVE,
            'platform_verified_at' => now(),
        ]);
        $second->users()->attach($owner, ['role' => User::ROLE_STAFF]);
        $catalogProduct = CatalogProduct::factory()->published()->create();
        $outsideListing = $second->pharmacyProducts()->create([
            'catalog_product_id' => $catalogProduct->id,
            'price' => 20,
            'listing_status' => PharmacyProduct::ACTIVE,
        ]);

        $this->actingAs($owner, 'sanctum');
        $this->getJson(self::LISTINGS)->assertUnprocessable()
            ->assertJsonPath('message', 'Select a pharmacy with the X-Pharmacy-ID header.');
        $this->getJson(self::LISTINGS.'/'.$outsideListing->id, [
            'X-Pharmacy-ID' => (string) $first->id,
        ])->assertNotFound();
        $this->patchJson(self::LISTINGS.'/'.$outsideListing->id, ['price' => 21], [
            'X-Pharmacy-ID' => (string) $first->id,
        ])->assertNotFound();
        $this->deleteJson(self::LISTINGS.'/'.$outsideListing->id, [], [
            'X-Pharmacy-ID' => (string) $second->id,
        ])->assertOk();
    }

    public function test_pending_suspended_and_unapproved_pharmacies_cannot_manage_listings(): void
    {
        [$owner, $pharmacy] = $this->eligibleOwner();
        $catalogProduct = CatalogProduct::factory()->published()->create();
        $this->actingAs($owner, 'sanctum');

        $pharmacy->forceFill([
            'status' => Pharmacy::PENDING,
            'platform_verified_at' => now(),
        ])->save();
        $this->postJson(self::LISTINGS, [
            'catalog_product_id' => $catalogProduct->id,
            'price' => 10,
        ])->assertForbidden();

        $pharmacy->forceFill([
            'status' => Pharmacy::ACTIVE,
            'platform_verified_at' => null,
        ])->save();
        $this->postJson(self::LISTINGS, [
            'catalog_product_id' => $catalogProduct->id,
            'price' => 10,
        ], ['X-Pharmacy-ID' => (string) $pharmacy->id])->assertForbidden();

        $pharmacy->forceFill([
            'status' => Pharmacy::SUSPENDED,
            'platform_verified_at' => now(),
        ])->save();
        $this->getJson(self::LISTINGS)->assertForbidden();

        $pharmacy->delete();
        $this->getJson(self::LISTINGS)->assertForbidden();
    }

    public function test_draft_and_missing_catalog_variants_are_rejected_and_legacy_products_remain_usable(): void
    {
        [$owner, $pharmacy] = $this->eligibleOwner();
        $draft = CatalogProduct::factory()->create();
        $this->actingAs($owner, 'sanctum');

        $this->postJson(self::LISTINGS, [
            'catalog_product_id' => $draft->id,
            'price' => 10,
        ])->assertUnprocessable();
        $this->postJson(self::LISTINGS, [
            'catalog_product_id' => 999999,
            'price' => 10,
        ])->assertUnprocessable()->assertJsonValidationErrors('catalog_product_id');

        $legacy = $pharmacy->products()->create([
            'name' => 'Legacy product',
            'price' => 50,
            'quantity' => 3,
        ]);
        $this->getJson('/api/v1/products')->assertOk()->assertJsonCount(1, 'products');
        $this->deleteJson(self::LISTINGS.'/999999')->assertNotFound();
        $this->assertDatabaseHas('products', ['id' => $legacy->id, 'name' => 'Legacy product']);
    }

    public function test_validation_authorization_and_database_constraints_are_enforced(): void
    {
        $catalogProduct = CatalogProduct::factory()->published()->create();
        $this->postJson(self::LISTINGS, [
            'catalog_product_id' => $catalogProduct->id,
            'price' => 10,
        ])->assertUnauthorized();

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $this->actingAs($customer, 'sanctum');
        $this->getJson(self::LISTINGS)->assertForbidden();

        [$owner, $pharmacy] = $this->eligibleOwner();
        $this->actingAs($owner, 'sanctum');
        $this->postJson(self::LISTINGS, [
            'catalog_product_id' => $catalogProduct->id,
            'price' => -1,
            'listing_status' => PharmacyProduct::INACTIVE,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['price', 'listing_status']);

        $this->postJson(self::LISTINGS, [
            'catalog_product_id' => $catalogProduct->id,
            'price' => 10,
            'local_name' => str_repeat('x', 256),
        ])->assertUnprocessable()->assertJsonValidationErrors('local_name');

        $this->assertThrows(
            fn () => DB::transaction(fn () => DB::table('pharmacy_products')->insert([
                'pharmacy_id' => $pharmacy->id,
                'catalog_product_id' => 999999,
                'price' => 10,
                'listing_status' => PharmacyProduct::ACTIVE,
                'created_at' => now(),
                'updated_at' => now(),
            ])),
            QueryException::class,
        );
    }

    private function eligibleOwner(): array
    {
        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);
        $pharmacy = Pharmacy::factory()->create([
            'status' => Pharmacy::ACTIVE,
            'platform_verified_at' => now(),
        ]);
        $pharmacy->users()->attach($owner, ['role' => User::ROLE_OWNER]);

        return [$owner, $pharmacy];
    }
}
