<?php

namespace App\Services\Sfx\Interfaces;

use App\DataTransferObjects\Sfx\SfxManifestUploadResult;

interface SfxManifestUploaderInterface
{
    /**
     * @param  callable(int $processed, array<string, int|bool|string> $summary): void|null  $onItemProcessed
     */
    public function upload(
        string $manifestPath,
        string $libraryRoot,
        ?int $limit = null,
        string $only = 'all',
        bool $dryRun = false,
        bool $force = false,
        ?string $missingInputPath = null,
        ?callable $onItemProcessed = null,
    ): SfxManifestUploadResult;
}
