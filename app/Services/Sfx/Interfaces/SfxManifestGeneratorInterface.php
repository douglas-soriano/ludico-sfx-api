<?php

namespace App\Services\Sfx\Interfaces;

use App\DataTransferObjects\Sfx\SfxManifestGenerationResult;

interface SfxManifestGeneratorInterface
{
    /**
     * @param  callable(int $total, int $skippedUnsupported): void|null  $onFilesDiscovered
     * @param  callable(int $processed, string $relativePath): void|null  $onItemProcessed
     */
    public function generate(
        string $sourceRoot,
        string $outputPath,
        ?int $limit = null,
        ?callable $onFilesDiscovered = null,
        ?callable $onItemProcessed = null,
    ): SfxManifestGenerationResult;
}
