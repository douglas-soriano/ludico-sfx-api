<?php

namespace App\Services\Sfx\Interfaces;

use App\DataTransferObjects\Sfx\SfxManifestImportResult;

interface SfxManifestImporterInterface
{
    /**
     * @param  callable(int $processed, array<string, int|bool> $summary): void|null  $onItemProcessed
     */
    public function import(
        string $manifestPath,
        ?int $limit = null,
        bool $dryRun = false,
        bool $force = false,
        ?callable $onItemProcessed = null,
    ): SfxManifestImportResult;
}
