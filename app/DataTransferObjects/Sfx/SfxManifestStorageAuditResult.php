<?php

namespace App\DataTransferObjects\Sfx;

readonly class SfxManifestStorageAuditResult
{
    /**
     * @param  array<string, int|string>  $summary
     * @param  array<int, array{external_id: string, type: string, storage_key: string}>  $missing
     */
    public function __construct(
        public string $manifestPath,
        public string $only,
        public array $summary,
        public array $missing,
    ) {}
}
