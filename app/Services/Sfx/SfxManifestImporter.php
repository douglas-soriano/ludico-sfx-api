<?php

namespace App\Services\Sfx;

use App\DataTransferObjects\Sfx\SfxManifestImportResult;
use App\Models\SfxAsset;
use App\Services\Sfx\Interfaces\SfxManifestImporterInterface;
use RuntimeException;
use Throwable;

class SfxManifestImporter implements SfxManifestImporterInterface
{
    private const FIELDS = [
        'external_id',
        'title_pt',
        'description_pt',
        'search_terms_pt',
        'canonical_category',
        'subcategory',
        'mood',
        'scene_fit',
        'audio_type',
        'duration_seconds',
        'intensity',
        'embedding_text_pt',
        'source',
        'license',
        'filename',
        'folder',
        'current_category',
        'sample_rate',
        'channels',
        'codec_name',
        'sample_rate_probe',
        'channels_probe',
        'bit_rate_probe',
        'duration_seconds_probe',
        'size_mb',
        'original_relative_path',
        'preview_mp3_path',
        'preview_ogg_path',
        'waveform_json_path',
        'original_storage_key',
        'preview_mp3_storage_key',
        'preview_ogg_storage_key',
        'waveform_storage_key',
        'original_exists',
        'preview_mp3_exists',
        'preview_ogg_exists',
        'waveform_exists',
        'original_size_bytes',
        'original_sha256',
        'original_upload_eligible',
        'original_skip_reason',
        'max_original_size_bytes',
    ];

    private const FLOAT_FIELDS = [
        'duration_seconds',
        'duration_seconds_probe',
        'size_mb',
    ];

    private const INTEGER_FIELDS = [
        'sample_rate',
        'channels',
        'sample_rate_probe',
        'channels_probe',
        'bit_rate_probe',
        'original_size_bytes',
        'max_original_size_bytes',
    ];

    private const BOOLEAN_FIELDS = [
        'original_exists',
        'preview_mp3_exists',
        'preview_ogg_exists',
        'waveform_exists',
        'original_upload_eligible',
    ];

    public function import(
        string $manifestPath,
        ?int $limit = null,
        bool $dryRun = false,
        bool $force = false,
        ?callable $onItemProcessed = null,
    ): SfxManifestImportResult {
        $items = $this->manifestItems(
            items: $this->readManifest($manifestPath)['items'],
            limit: $limit,
        );
        $summary = $this->initialSummary(
            dryRun: $dryRun,
            force: $force,
        );

        foreach ($items as $item) {
            $summary['items_read']++;

            try {
                $data = $this->assetData($item);
                $asset = SfxAsset::query()
                    ->where('external_id', $data['external_id'])
                    ->first();

                if ($asset === null) {
                    if (! $dryRun) {
                        SfxAsset::query()->create($data);
                    }

                    $summary['imported']++;
                } elseif ($force || $this->hasChanges($asset, $data)) {
                    // When embedding text changes, the stored vector is stale; null it so
                    // the next embed batch recomputes it for the updated content.
                    if ($asset->embedding_text_hash !== ($data['embedding_text_hash'] ?? null)) {
                        $data['embedding_vector'] = null;
                    }

                    if (! $dryRun) {
                        $asset->fill($data);
                        $asset->save();
                    }

                    $summary['updated']++;
                } else {
                    $summary['skipped']++;
                }
            } catch (Throwable) {
                $summary['failed']++;
            }

            if ($onItemProcessed !== null) {
                $onItemProcessed($summary['items_read'], $summary);
            }
        }

        return new SfxManifestImportResult(
            manifestPath: $manifestPath,
            dryRun: $dryRun,
            force: $force,
            summary: $summary,
        );
    }

    /**
     * @return array{items: array<int, array<string, mixed>>}
     */
    private function readManifest(string $manifestPath): array
    {
        $realManifestPath = realpath($manifestPath);
        if ($realManifestPath === false || ! is_file($realManifestPath)) {
            throw new RuntimeException('Manifest path must be an existing JSON file.');
        }

        $contents = file_get_contents($realManifestPath);
        if ($contents === false) {
            throw new RuntimeException('Manifest JSON could not be read.');
        }

        $manifest = json_decode($contents, true);
        if (! is_array($manifest) || ! isset($manifest['items']) || ! is_array($manifest['items'])) {
            throw new RuntimeException('Manifest JSON must contain an items array.');
        }

        return [
            'items' => $manifest['items'],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function manifestItems(array $items, ?int $limit): array
    {
        return array_slice($items, 0, $limit);
    }

    /**
     * @return array<string, int|bool>
     */
    private function initialSummary(bool $dryRun, bool $force): array
    {
        return [
            'items_read' => 0,
            'imported' => 0,
            'updated' => 0,
            'skipped' => 0,
            'failed' => 0,
            'dry_run' => $dryRun,
            'force' => $force,
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function assetData(array $item): array
    {
        $externalId = (string) ($item['external_id'] ?? '');
        if ($externalId === '') {
            throw new RuntimeException('Manifest item is missing required external_id.');
        }

        $data = [];

        foreach (self::FIELDS as $field) {
            $data[$field] = $this->castValue(
                field: $field,
                value: $item[$field] ?? null,
            );
        }

        $data['external_id'] = $externalId;

        $embeddingText = (string) ($data['embedding_text_pt'] ?? '');
        $data['embedding_text_hash'] = $embeddingText !== '' ? hash('sha256', $embeddingText) : null;

        return $data;
    }

    private function castValue(string $field, mixed $value): mixed
    {
        if ($value === '') {
            return null;
        }

        if (in_array($field, self::BOOLEAN_FIELDS, true)) {
            return $value === true;
        }

        if ($value === null) {
            return null;
        }

        if (in_array($field, self::INTEGER_FIELDS, true)) {
            return (int) $value;
        }

        if (in_array($field, self::FLOAT_FIELDS, true)) {
            return (float) $value;
        }

        return (string) $value;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function hasChanges(SfxAsset $asset, array $data): bool
    {
        $candidate = $asset->replicate();
        $candidate->setRawAttributes($asset->getAttributes(), true);
        $candidate->fill($data);

        return $candidate->isDirty(array_keys($data));
    }
}
