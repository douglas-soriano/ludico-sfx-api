<?php

namespace App\DataTransferObjects\Sfx;

readonly class SfxAssetEmbeddingResult
{
    /**
     * @param  array<string, int>  $summary
     */
    public function __construct(
        public array $summary,
        public bool $dryRun,
        public bool $force,
    ) {}
}
