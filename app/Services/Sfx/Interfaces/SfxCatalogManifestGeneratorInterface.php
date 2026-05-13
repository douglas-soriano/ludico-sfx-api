<?php

namespace App\Services\Sfx\Interfaces;

use App\DataTransferObjects\Sfx\SfxCatalogManifestGenerationResult;

interface SfxCatalogManifestGeneratorInterface
{
    /**
     * @param  callable(int $included, array<string, int> $summary): void|null  $onItemIncluded
     */
    public function generate(
        string $catalogPath,
        string $libraryRoot,
        string $outputPath,
        ?int $limit = null,
        int $maxOriginalSizeBytes = 322122547,
        string $processingStatus = 'ok',
        ?callable $onItemIncluded = null,
    ): SfxCatalogManifestGenerationResult;
}
