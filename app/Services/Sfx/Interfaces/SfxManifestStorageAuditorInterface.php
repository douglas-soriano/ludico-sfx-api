<?php

namespace App\Services\Sfx\Interfaces;

use App\DataTransferObjects\Sfx\SfxManifestStorageAuditResult;

interface SfxManifestStorageAuditorInterface
{
    /**
     * @param  callable(int $processed, array<string, int|string> $summary): void|null  $onItemProcessed
     */
    public function audit(
        string $manifestPath,
        ?int $limit = null,
        string $only = 'all',
        ?callable $onItemProcessed = null,
    ): SfxManifestStorageAuditResult;
}
