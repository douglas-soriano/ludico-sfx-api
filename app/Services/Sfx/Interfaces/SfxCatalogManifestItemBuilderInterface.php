<?php

namespace App\Services\Sfx\Interfaces;

interface SfxCatalogManifestItemBuilderInterface
{
    /**
     * @param  array<string, string>  $record
     * @param  array<string, int>  $summary
     * @return array<string, mixed>
     */
    public function build(array $record, string $libraryRoot, array &$summary, int $maxOriginalSizeBytes): array;
}
