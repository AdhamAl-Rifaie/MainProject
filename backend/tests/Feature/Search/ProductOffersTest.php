<?php

namespace Tests\Feature\Search;

use App\Domain\Catalog\Models\CatalogProduct;
use App\Domain\Listings\Models\PharmacyProduct;
use App\Models\Pharmacy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductOffersTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_compare_exact_variant_prices_and_distances_across_pages(): void
    {
        $product = CatalogProduct::factory()->published()->create();
        $near = $this->pharmacy(['latitude' => 30.970632, 'longitude' => 31.166902]);
        $far = $this->pharmacy(['latitude' => 30.980632, 'longitude' => 31.166902]);
        $unknown = $this->pharmacy();
        $nearOffer = $this->listing($product, $near, '60.50');
        $farOffer = $this->listing($product, $far, '55.25');
        $unknownOffer = $this->listing($product, $unknown, '30.00');
        $url = $this->offersUrl($product);
        $origin = 'latitude=30.970632&longitude=31.166902';

        $this->getJson("$url?$origin")
            ->assertOk()
            ->assertJsonPath('data.0.id', $unknownOffer->id)
            ->assertJsonPath('data.0.distance_km', null)
            ->assertJsonPath('data.1.id', $farOffer->id)
            ->assertJsonPath('data.1.price', '55.25')
            ->assertJsonPath('data.1.currency', 'EGP')
            ->assertJsonPath('data.1.distance_km', 1.112)
            ->assertJsonPath('data.2.id', $nearOffer->id)
            ->assertJsonPath('data.2.distance_km', 0);

        $response = $this->getJson("$url?$origin&sort=distance&per_page=1")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.id', $nearOffer->id)
            ->assertJsonStructure(['data' => [['pharmacy' => ['id', 'name', 'address', 'city']]]]);
        $this->assertStringContainsString('sort=distance', $response->json('links.next'));

        $this->getJson("$url?$origin&sort=distance&per_page=1&page=2")
            ->assertOk()
            ->assertJsonPath('data.0.id', $farOffer->id);
        $this->getJson("$url?$origin&sort=distance&per_page=1&page=3")
            ->assertOk()
            ->assertJsonPath('data.0.id', $unknownOffer->id)
            ->assertJsonPath('links.next', null);

        $this->getJson($url)->assertOk()->assertJsonPath('data.1.distance_km', null);
    }

    public function test_discovery_excludes_private_data_and_ineligible_offers(): void
    {
        $product = CatalogProduct::factory()->published()->create();
        $otherPack = CatalogProduct::factory()->published()->create([
            'name' => $product->name,
            'package_quantity' => 2,
        ]);
        $eligible = $this->pharmacy(['email' => 'private@example.test']);
        $offer = $this->listing($product, $eligible, '60.50');
        $this->listing($otherPack, $eligible, '1.00');
        $this->listing($product, $this->pharmacy(), '2.00', PharmacyProduct::INACTIVE);
        $this->listing($product, $this->pharmacy(['status' => Pharmacy::SUSPENDED]), '3.00');
        $this->listing($product, $this->pharmacy(['status' => Pharmacy::PENDING]), '3.00');
        $this->listing($product, $this->pharmacy(['platform_verified_at' => null]), '4.00');
        $archived = $this->pharmacy();
        $this->listing($product, $archived, '5.00');
        $archived->delete();

        $this->getJson($this->offersUrl($product))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $offer->id)
            ->assertJsonPath('data.0.catalog_product_id', $product->id)
            ->assertJsonMissingPath('data.0.local_name')
            ->assertJsonMissingPath('data.0.local_sku')
            ->assertJsonMissingPath('data.0.pharmacy.email')
            ->assertJsonMissingPath('data.0.pharmacy.platform_verified_at');
        $this->getJson('/api/v1/pharmacy/listings')->assertUnauthorized();
    }

    public function test_offer_list_validates_sorting_and_location_and_only_resolves_published_variants(): void
    {
        $draft = CatalogProduct::factory()->create();
        $product = CatalogProduct::factory()->published()->create();
        $url = $this->offersUrl($product);

        $this->getJson($this->offersUrl($draft))->assertNotFound();
        $this->getJson('/api/v1/catalog/products/999999/offers')->assertNotFound();
        $this->getJson($url)->assertOk()->assertJsonPath('data', []);
        $this->getJson("$url?sort=distance")
            ->assertUnprocessable()->assertJsonValidationErrors(['latitude', 'longitude']);
        $this->getJson("$url?latitude=30")
            ->assertUnprocessable()->assertJsonValidationErrors(['longitude']);
        $this->getJson("$url?sort=name&latitude=91&longitude=-181&per_page=51&page=0")
            ->assertUnprocessable()->assertJsonValidationErrors(['sort', 'latitude', 'longitude', 'per_page', 'page']);
    }

    private function pharmacy(array $attributes = []): Pharmacy
    {
        return Pharmacy::factory()->create($attributes + [
            'status' => Pharmacy::ACTIVE,
            'platform_verified_at' => now(),
            'city' => 'El Mahalla El Kubra',
        ]);
    }

    private function listing(
        CatalogProduct $product,
        Pharmacy $pharmacy,
        string $price,
        string $status = PharmacyProduct::ACTIVE,
    ): PharmacyProduct {
        return $pharmacy->pharmacyProducts()->create([
            'catalog_product_id' => $product->id,
            'price' => $price,
            'listing_status' => $status,
            'local_name' => 'Private local name',
            'local_sku' => 'PRIVATE-SKU',
        ]);
    }

    private function offersUrl(CatalogProduct $product): string
    {
        return "/api/v1/catalog/products/{$product->id}/offers";
    }
}
