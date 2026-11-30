<?php

namespace Tests\Feature\Search;

use App\Domain\Catalog\Models\CatalogProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LocalCatalogSearchTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/catalog/local-search';

    public function test_local_search_pages_published_and_imported_matches_with_separate_identities(): void
    {
        $published = CatalogProduct::factory()->published()->create(['name' => 'Example demo']);
        CatalogProduct::factory()->create(['name' => 'Example draft']);
        DB::table('eg_drug_candidates')->insert([
            'source_id' => $published->id,
            'source_revision' => str_repeat('0', 40),
            'name' => 'Example imported medicine',
            'arabic_name' => 'مثال دواء',
            'company' => 'Import Manufacturer',
            'source_record' => '{"barcode":"0012345","uses":"private metadata"}',
            'preview_image' => 2,
        ]);

        $this->getJson(self::URL.'?q=example')->assertNotFound();
        $this->app->instance('env', 'local');
        $response = $this->getJson(self::URL.'?q=example&per_page=1')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.source', 'published')
            ->assertJsonPath('data.0.product.id', $published->id)
            ->assertJsonPath('data.0.product.name', 'Example demo')
            ->assertJsonCount(1, 'data');
        $this->assertStringContainsString('q=example', $response->json('links.next'));

        $this->getJson(self::URL.'?q=example&per_page=1&page=2')
            ->assertOk()
            ->assertJsonPath('data.0.source', 'imported')
            ->assertJsonPath('data.0.product.id', $published->id)
            ->assertJsonPath('data.0.product.arabic_name', 'مثال دواء')
            ->assertJsonPath('links.next', null)
            ->assertJsonMissingPath('data.0.product.barcode')
            ->assertJsonMissingPath('data.0.product.source_record')
            ->assertJsonMissingPath('data.0.product.uses');

        foreach (['مثال', 'Import Manufacturer'] as $term) {
            $this->getJson(self::URL.'?'.http_build_query(['q' => $term]))
                ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.source', 'imported');
        }

        $this->getJson('/api/v1/catalog/products?q=example')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $published->id);
    }

    public function test_local_search_validates_query_and_page_size(): void
    {
        $this->app->instance('env', 'local');
        $this->getJson(self::URL.'?q='.str_repeat('x', 101).'&page=0&per_page=101')
            ->assertUnprocessable()->assertJsonValidationErrors(['q', 'page', 'per_page']);
    }
}
