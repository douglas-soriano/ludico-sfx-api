<?php

namespace App\DataTransferObjects\Sfx;

readonly class SfxCatalogManifestGenerationResult
{
    /**
     * @param  array<string, int>  $summary
     */
    public function __construct(
        public string $manifestPath,
        public string $catalogPath,
        public string $libraryRoot,
        public string $generatedAt,
        public int $total,
        public array $summary,
    ) {}
}
