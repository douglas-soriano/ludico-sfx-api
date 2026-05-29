<?php

namespace App\Services\Sfx;

use App\DataTransferObjects\Sfx\SfxAssetEmbeddingResult;
use App\Models\SfxAsset;
use App\Services\Sfx\Interfaces\SfxAssetEmbeddingServiceInterface;
use App\Services\Sfx\Interfaces\TextEmbeddingProviderInterface;

class SfxAssetEmbeddingService implements SfxAssetEmbeddingServiceInterface
{
    public function __construct(
        private readonly TextEmbeddingProviderInterface $embeddingProvider,
    ) {}

    public function embed(?int $limit = null, bool $dryRun = false, bool $force = false, ?callable $onItemProcessed = null): SfxAssetEmbeddingResult
    {
        $summary = [
            'assets_read' => 0,
            'embedded' => 0,
            'skipped' => 0,
            'failed' => 0,
        ];

        $query = SfxAsset::query()
            ->whereNotNull('embedding_text_pt')
            ->where('embedding_text_pt', '!=', '')
            ->orderBy('id');

        if (! $force) {
            $query->whereNull('embedding_vector');
        }

        if ($limit !== null) {
            $query->limit($limit);
        }

        $query->get()->each(function (SfxAsset $asset) use (&$summary, $dryRun, $onItemProcessed): void {
            $summary['assets_read']++;

            try {
                $embedding = $this->embeddingProvider->embed((string) $asset->embedding_text_pt);

                if ($embedding === null) {
                    $summary['skipped']++;

                    return;
                }

                if (! $dryRun) {
                    $asset->forceFill([
                        'embedding_vector' => SfxVector::literal($embedding),
                        'embedding_text_hash' => hash('sha256', (string) $asset->embedding_text_pt),
                    ])->save();
                }

                $summary['embedded']++;
            } catch (\Throwable) {
                $summary['failed']++;
            } finally {
                if ($onItemProcessed !== null) {
                    $onItemProcessed();
                }
            }
        });

        return new SfxAssetEmbeddingResult(
            summary: $summary,
            dryRun: $dryRun,
            force: $force,
        );
    }
}
