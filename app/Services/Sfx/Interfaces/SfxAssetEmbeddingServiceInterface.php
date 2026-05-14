<?php

namespace App\Services\Sfx\Interfaces;

use App\DataTransferObjects\Sfx\SfxAssetEmbeddingResult;

interface SfxAssetEmbeddingServiceInterface
{
    public function embed(?int $limit = null, bool $dryRun = false, bool $force = false, ?callable $onItemProcessed = null): SfxAssetEmbeddingResult;
}
