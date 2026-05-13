<?php

namespace App\Services\Sfx;

use App\DataTransferObjects\Sfx\SfxCatalogManifestGenerationResult;
use App\Services\Sfx\Interfaces\SfxCatalogManifestGeneratorInterface;
use App\Services\Sfx\Interfaces\SfxCatalogManifestItemBuilderInterface;
use DateTimeImmutable;
use DateTimeInterface;
use RuntimeException;

class SfxCatalogManifestGenerator implements SfxCatalogManifestGeneratorInterface
{
    private const DEFAULT_MAX_ORIGINAL_SIZE_BYTES = 322122547;

    public function __construct(
        private readonly SfxCatalogManifestItemBuilderInterface $itemBuilder,
    ) {}

    public function generate(
        string $catalogPath,
        string $libraryRoot,
        string $outputPath,
        ?int $limit = null,
        int $maxOriginalSizeBytes = self::DEFAULT_MAX_ORIGINAL_SIZE_BYTES,
        string $processingStatus = 'ok',
        ?callable $onItemIncluded = null,
    ): SfxCatalogManifestGenerationResult {
        $realCatalogPath = realpath($catalogPath);
        $realLibraryRoot = realpath($libraryRoot);

        if ($realCatalogPath === false || ! is_file($realCatalogPath)) {
            throw new RuntimeException('Catalog path must be an existing CSV file.');
        }

        if ($realLibraryRoot === false || ! is_dir($realLibraryRoot)) {
            throw new RuntimeException('Library root must be an existing directory.');
        }

        $handle = fopen($realCatalogPath, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Catalog CSV could not be opened.');
        }

        $items = [];
        $summary = [
            'rows_read' => 0,
            'rows_skipped_by_status' => 0,
            'items_included' => 0,
            'missing_originals' => 0,
            'missing_previews_mp3' => 0,
            'missing_previews_ogg' => 0,
            'missing_waveforms' => 0,
            'originals_upload_eligible' => 0,
            'originals_skipped_oversized' => 0,
            'max_original_size_bytes' => $maxOriginalSizeBytes,
        ];

        try {
            $header = fgetcsv($handle);
            if ($header === false) {
                throw new RuntimeException('Catalog CSV must contain a header row.');
            }

            $header = array_map(fn (string $column): string => trim($column), $header);

            while (($row = fgetcsv($handle)) !== false) {
                $summary['rows_read']++;
                $record = $this->combineRow($header, $row);

                if (($record['processing_status'] ?? '') !== $processingStatus) {
                    $summary['rows_skipped_by_status']++;

                    continue;
                }

                $item = $this->itemBuilder->build(
                    record: $record,
                    libraryRoot: $realLibraryRoot,
                    summary: $summary,
                    maxOriginalSizeBytes: $maxOriginalSizeBytes,
                );
                $items[] = $item;
                $summary['items_included']++;

                if ($onItemIncluded !== null) {
                    $onItemIncluded($summary['items_included'], $summary);
                }

                if ($limit !== null && $summary['items_included'] >= $limit) {
                    break;
                }
            }
        } finally {
            fclose($handle);
        }

        $generatedAt = (new DateTimeImmutable)->format(DateTimeInterface::ATOM);
        $manifest = [
            'generated_at' => $generatedAt,
            'catalog_path' => $realCatalogPath,
            'library_root' => $realLibraryRoot,
            'total' => count($items),
            'filters' => [
                'processing_status' => $processingStatus,
            ],
            'items' => $items,
            'summary' => $summary,
        ];

        $this->writeManifest($outputPath, $manifest);

        return new SfxCatalogManifestGenerationResult(
            manifestPath: $outputPath,
            catalogPath: $realCatalogPath,
            libraryRoot: $realLibraryRoot,
            generatedAt: $generatedAt,
            total: count($items),
            summary: $summary,
        );
    }

    /**
     * @param  array<int, string>  $header
     * @param  array<int, string|null>  $row
     * @return array<string, string>
     */
    private function combineRow(array $header, array $row): array
    {
        $record = [];

        foreach ($header as $index => $column) {
            $record[$column] = trim((string) ($row[$index] ?? ''));
        }

        return $record;
    }

    /**
     * @param  array<string, mixed>  $manifest
     */
    private function writeManifest(string $outputPath, array $manifest): void
    {
        $directory = dirname($outputPath);

        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new RuntimeException('Manifest output directory could not be created.');
        }

        $json = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new RuntimeException('Catalog manifest JSON could not be encoded.');
        }

        if (file_put_contents($outputPath, $json.PHP_EOL) === false) {
            throw new RuntimeException('Catalog manifest file could not be written.');
        }
    }
}
