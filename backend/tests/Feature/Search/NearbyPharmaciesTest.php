<?php

namespace Tests\Feature\Search;

use App\Domain\Catalog\Models\CatalogProduct;
use App\Domain\Listings\Models\PharmacyProduct;
use App\Models\Pharmacy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NearbyPharmaciesTest extends TestCase
{
    use RefreshDatabase;

    public function test_nearby_lists_eligible_pharmacies_with_active_published_offers_and_photos(): void
    {
        $product = CatalogProduct::factory()->published()->create();
        $second = CatalogProduct::factory()->published()->create();
        $draft = CatalogProduct::factory()->create();
        $far = $this->pharmacy(31.00);
        $near = $this->pharmacy(30.975, ['photo_path' => 'images/pharmacies/delta.jpg']);
        $inactive = $this->pharmacy(30.973);
        $suspended = $this->pharmacy(30.972, ['status' => Pharmacy::SUSPENDED]);
        $withoutLocation = $this->pharmacy(null);
        $this->listing($far, $product);
        $this->listing($near, $product);
        $this->listing($near, $second);
        $this->listing($near, $draft);
        $this->listing($inactive, $product, PharmacyProduct::INACTIVE);
        $this->listing($suspended, $product);
        $this->listing($withoutLocation, $product);

        $this->getJson('/api/v1/pharmacies/nearby?latitude=30.97&longitude=31.17')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $near->id)
            ->assertJsonPath('data.0.active_offers_count', 2)
            ->assertJsonPath('data.0.distance_km', 0.556)
            ->assertJsonPath('data.0.image_url', route('api.v1.pharmacies.photo', $near->id))
            ->assertJsonPath('data.1.id', $far->id)
            ->assertJsonPath('data.1.image_url', null);
        $this->get("/api/v1/pharmacies/{$near->id}/photo", ['Origin' => 'http://127.0.0.1:8091'])
            ->assertOk()->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('Access-Control-Allow-Origin', '*');
        $this->get("/api/v1/pharmacies/{$far->id}/photo")->assertNotFound();
    }

    public function test_nearby_requires_valid_coordinates(): void
    {
        $this->getJson('/api/v1/pharmacies/nearby?latitude=92')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['latitude', 'longitude']);
    }

    private function pharmacy(?float $latitude, array $attributes = []): Pharmacy
    {
        return Pharmacy::factory()->create($attributes + [
            'status' => Pharmacy::ACTIVE,
            'platform_verified_at' => now(),
            'latitude' => $latitude,
            'longitude' => $latitude === null ? null : 31.17,
        ]);
    }

    private function listing(
        Pharmacy $pharmacy,
        CatalogProduct $product,
        string $status = PharmacyProduct::ACTIVE,
    ): void {
        $pharmacy->pharmacyProducts()->create([
            'catalog_product_id' => $product->id,
            'price' => '40.00',
            'listing_status' => $status,
        ]);
    }
}
