<?php

namespace App\Services\Sfx;

use App\DataTransferObjects\Sfx\SfxManifestGenerationResult;
use App\Services\Sfx\Interfaces\SfxManifestGeneratorInterface;
use DateTimeImmutable;
use DateTimeInterface;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

class SfxManifestGenerator implements SfxManifestGeneratorInterface
{
    private const SUPPORTED_EXTENSIONS = [
        'aac',
        'aif',
        'aiff',
        'flac',
        'm4a',
        'mp3',
        'ogg',
        'wav',
    ];

    public function generate(
        string $sourceRoot,
        string $outputPath,
        ?int $limit = null,
        ?callable $onFilesDiscovered = null,
        ?callable $onItemProcessed = null,
    ): SfxManifestGenerationResult {
        $realSourceRoot = realpath($sourceRoot);

        if ($realSourceRoot === false || ! is_dir($realSourceRoot)) {
            throw new RuntimeException('Source path must be an existing directory.');
        }

        $files = $this->discoverSupportedFiles($realSourceRoot, $limit);

        if ($onFilesDiscovered !== null) {
            $onFilesDiscovered(count($files['supported']), $files['skipped_unsupported']);
        }

        $items = [];
        $skippedUnreadable = 0;
        $skippedFailedHash = 0;
        $processed = 0;

        foreach ($files['supported'] as $index => $file) {
            if (! is_readable($file['absolute_path'])) {
                $skippedUnreadable++;

                continue;
            }

            $sha256 = hash_file('sha256', $file['absolute_path']);
            if ($sha256 === false) {
                $skippedFailedHash++;

                continue;
            }

            $externalId = sprintf('sfx_%06d', $index + 1);

            $items[] = [
                'external_id' => $externalId,
                'original_relative_path' => $file['relative_path'],
                'filename' => $file['filename'],
                'extension' => $file['extension'],
                'size_bytes' => filesize($file['absolute_path']),
                'sha256' => $sha256,
                'original_storage_key' => sprintf(
                    'originals/%s/%s.%s',
                    $file['extension'],
                    $externalId,
                    $file['extension'],
                ),
            ];

            $processed++;

            if ($onItemProcessed !== null) {
                $onItemProcessed($processed, $file['relative_path']);
            }
        }

        $generatedAt = (new DateTimeImmutable)->format(DateTimeInterface::ATOM);
        $manifest = [
            'generated_at' => $generatedAt,
            'source_root' => $realSourceRoot,
            'total' => count($items),
            'items' => $items,
        ];

        $this->writeManifest($outputPath, $manifest);

        return new SfxManifestGenerationResult(
            manifestPath: $outputPath,
            sourceRoot: $realSourceRoot,
            generatedAt: $generatedAt,
            total: count($items),
            skippedUnsupported: $files['skipped_unsupported'],
            skippedUnreadable: $skippedUnreadable,
            skippedFailedHash: $skippedFailedHash,
        );
    }

    /**
     * @return array{
     *     supported: array<int, array{absolute_path: string, relative_path: string, filename: string, extension: string}>,
     *     skipped_unsupported: int
     * }
     */
    private function discoverSupportedFiles(string $sourceRoot, ?int $limit): array
    {
        $supported = [];
        $skippedUnsupported = 0;
        $rootLength = strlen($sourceRoot) + 1;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($sourceRoot, RecursiveDirectoryIterator::SKIP_DOTS),
        );

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }

            $absolutePath = $file->getPathname();
            $relativePath = $this->normalizePath(substr($absolutePath, $rootLength));
            $extension = strtolower($file->getExtension());

            if (! in_array($extension, self::SUPPORTED_EXTENSIONS, true)) {
                $skippedUnsupported++;

                continue;
            }

            $supported[] = [
                'absolute_path' => $absolutePath,
                'relative_path' => $relativePath,
                'filename' => $file->getFilename(),
                'extension' => $extension,
            ];
        }

        usort(
            $supported,
            fn (array $left, array $right): int => strcmp($left['relative_path'], $right['relative_path']),
        );

        if ($limit !== null) {
            $supported = array_slice($supported, 0, $limit);
        }

        return [
            'supported' => $supported,
            'skipped_unsupported' => $skippedUnsupported,
        ];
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
            throw new RuntimeException('Manifest JSON could not be encoded.');
        }

        if (file_put_contents($outputPath, $json.PHP_EOL) === false) {
            throw new RuntimeException('Manifest file could not be written.');
        }
    }

    private function normalizePath(string $path): string
    {
        return str_replace('\\', '/', $path);
    }
}
