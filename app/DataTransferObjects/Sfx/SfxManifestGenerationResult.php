<?php

namespace App\DataTransferObjects\Sfx;

readonly class SfxManifestGenerationResult
{
    public function __construct(
        public string $manifestPath,
        public string $sourceRoot,
        public string $generatedAt,
        public int $total,
        public int $skippedUnsupported,
        public int $skippedUnreadable,
        public int $skippedFailedHash,
    ) {}
}
