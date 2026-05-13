<?php

namespace App\DataTransferObjects\Sfx;

readonly class SfxManifestUploadResult
{
    /**
     * @param  array<string, int|bool|string>  $summary
     */
    public function __construct(
        public string $manifestPath,
        public string $libraryRoot,
        public string $only,
        public bool $dryRun,
        public bool $force,
        public array $summary,
    ) {}
}
