<?php

namespace App\DataTransferObjects\Sfx;

readonly class SfxManifestImportResult
{
    /**
     * @param  array<string, int|bool>  $summary
     */
    public function __construct(
        public string $manifestPath,
        public bool $dryRun,
        public bool $force,
        public array $summary,
    ) {}
}
