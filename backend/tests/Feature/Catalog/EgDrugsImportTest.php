<?php

namespace Tests\Feature\Catalog;

use App\Domain\Imports\Actions\StageEgDrugs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class EgDrugsImportTest extends TestCase
{
    use RefreshDatabase;

    private const REVISION = '0123456789012345678901234567890123456789';

    public function test_snapshot_import_retries_preserve_source_strings_and_preview_image(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'eg-drugs-');
        try {
            $source = $this->sourceRecord(1);
            file_put_contents($path, json_encode([$source], JSON_THROW_ON_ERROR));
            $importer = app(StageEgDrugs::class);
            $this->assertSame(1, $importer->import($path, self::REVISION));
            $first = DB::table('eg_drug_candidates')->first();
            $this->assertSame(1, $importer->import($path, self::REVISION));
            $staged = DB::table('eg_drug_candidates')->first();

            $this->assertSame($first->preview_image, $staged->preview_image);
            $this->assertContains($staged->preview_image, [1, 2, 3, 4, 5]);
            $this->assertSame($source, json_decode($staged->source_record, true));
            $this->assertSame($source['uses'], $staged->uses);
            $this->assertSame($source['units'], $staged->units);
            $this->assertDatabaseCount('eg_drug_candidates', 1);
            $this->assertDatabaseCount('catalog_products', 0);
            $this->assertDatabaseCount('product_barcodes', 0);
            $this->get('/catalog/import-preview')->assertNotFound();
            $this->getJson('/api/v1/catalog/staged-preview')->assertNotFound();
            $this->app->instance('env', 'local');
            $this->getJson('/api/v1/catalog/staged-preview')->assertOk()
                ->assertJsonPath('data.0.arabic_name', $source['arabic'])
                ->assertJsonPath('data.0.company', $source['company'])
                ->assertJsonMissingPath('data.0.barcode')
                ->assertJsonMissingPath('data.0.uses');
            $this->getJson('/api/v1/catalog/staged-preview?q='.urlencode($source['arabic']))
                ->assertOk()->assertJsonCount(1, 'data');
            $this->getJson('/api/v1/catalog/staged-preview?q=nonexistent')->assertOk()->assertJsonCount(0, 'data');
            $this->get('/catalog/import-preview')->assertOk()->assertSee('Synthetic, example')
                ->assertSee('مثال')->assertSee('Placeholder image')->assertSee("medicine-{$staged->preview_image}.jpg");
        } finally {
            unlink($path);
        }
    }

    public function test_migration_backfills_existing_staged_rows(): void
    {
        $migration = require database_path('migrations/2026_11_24_020000_add_uses_and_units_to_eg_drug_candidates.php');
        $migration->down();
        $source = $this->sourceRecord(1);
        DB::table('eg_drug_candidates')->insert([
            'source_id' => 1,
            'source_revision' => self::REVISION,
            'name' => $source['name'],
            'arabic_name' => $source['arabic'],
            'company' => $source['company'],
            'source_record' => json_encode($source, JSON_THROW_ON_ERROR),
            'preview_image' => 1,
        ]);

        $migration->up();

        $this->assertDatabaseHas('eg_drug_candidates', [
            'source_id' => 1,
            'uses' => $source['uses'],
            'units' => $source['units'],
        ]);
    }

    public function test_malformed_rows_roll_back_batches_already_written(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'eg-drugs-');
        try {
            $rows = array_map($this->sourceRecord(...), range(1, 100));
            $rows[] = ['barcode' => 123] + $this->sourceRecord(101);
            file_put_contents($path, json_encode($rows, JSON_THROW_ON_ERROR));

            $this->assertThrows(fn () => app(StageEgDrugs::class)->import($path, self::REVISION), RuntimeException::class);
            $this->assertDatabaseCount('eg_drug_candidates', 0);
        } finally {
            unlink($path);
        }
    }

    private function sourceRecord(int $id): array
    {
        return [
            'id' => $id,
            'name' => 'Synthetic, example',
            'arabic' => 'مثال',
            'active' => 'Synthetic ingredient',
            'company' => 'Demo',
            'price' => '',
            'oldprice' => '',
            'barcode' => '000123',
            'barcode_valid' => '1',
            'slug' => 'test',
            'units' => '1',
            'description' => '',
            'uses' => 'Synthetic source note',
            'extra_source_field' => 'Preserved',
        ];
    }
}
