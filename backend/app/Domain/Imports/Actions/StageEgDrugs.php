<?php

namespace App\Domain\Imports\Actions;

use Illuminate\Support\Facades\DB;
use JsonException;
use RuntimeException;
use stdClass;

class StageEgDrugs
{
    private const TEXT_FIELDS = ['name', 'arabic', 'active', 'company', 'price', 'oldprice',
        'barcode', 'barcode_valid', 'slug', 'units', 'description', 'uses'];

    public function import(string $path, string $revision): int
    {
        if (! preg_match('/\A[a-f0-9]{40}\z/', $revision) || ! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('Supply a readable JSON file and its 40-character lowercase Git revision.');
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('Could not read the eg-drugs JSON file.');
        }

        try {
            $records = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', $contents), flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('The eg-drugs file contains invalid JSON.', previous: $exception);
        }
        unset($contents);

        if (! is_array($records) || $records === []) {
            throw new RuntimeException('The eg-drugs export must contain a nonempty JSON array.');
        }

        return DB::transaction(function () use ($records, $revision) {
            $seen = [];
            $batch = [];
            foreach ($records as $index => $source) {
                $record = $this->record($source, $revision, $index + 1);
                if (isset($seen[$record['source_id']])) {
                    throw new RuntimeException("Duplicate source ID {$record['source_id']}.");
                }
                $seen[$record['source_id']] = true;
                $batch[] = $record;

                if (count($batch) === 100) {
                    $this->writeBatch($batch);
                    $batch = [];
                }
            }

            if ($batch !== []) {
                $this->writeBatch($batch);
            }

            return count($seen);
        });
    }

    private function record(mixed $source, string $revision, int $position): array
    {
        if (! $source instanceof stdClass || ! is_int($source->id ?? null) || $source->id < 1) {
            throw new RuntimeException("Invalid source ID in eg-drugs record {$position}.");
        }

        foreach (self::TEXT_FIELDS as $field) {
            if (! is_string($source->{$field} ?? null)) {
                throw new RuntimeException("Expected a string for {$field} in eg-drugs record {$position}.");
            }
        }

        if (trim($source->name) === '') {
            throw new RuntimeException("Missing name in eg-drugs record {$position}.");
        }

        return [
            'source_id' => $source->id,
            'source_revision' => $revision,
            'name' => trim($source->name),
            'arabic_name' => trim($source->arabic),
            'company' => trim($source->company),
            'uses' => $source->uses,
            'units' => $source->units,
            'source_record' => json_encode($source, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'preview_image' => hexdec(substr(hash('sha256', (string) $source->id), 0, 4)) % 5 + 1,
        ];
    }

    private function writeBatch(array $batch): void
    {
        DB::table('eg_drug_candidates')->upsert($batch, ['source_id']);
    }
}
