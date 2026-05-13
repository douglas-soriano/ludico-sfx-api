<?php

namespace App\Services\Sfx;

use App\DataTransferObjects\Sfx\SfxManifestUploadResult;
use App\Services\Sfx\Interfaces\SfxManifestUploaderInterface;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Filesystem\FilesystemManager;
use RuntimeException;
use Throwable;

class SfxManifestUploader implements SfxManifestUploaderInterface
{
    private const DISK = 'r2';

    private const ONLY_OPTIONS = [
        'originals',
        'previews',
        'waveforms',
        'all',
    ];

    public function __construct(
        private readonly FilesystemManager $filesystem,
    ) {}

    public function upload(
        string $manifestPath,
        string $libraryRoot,
        ?int $limit = null,
        string $only = 'all',
        bool $dryRun = false,
        bool $force = false,
        ?callable $onItemProcessed = null,
    ): SfxManifestUploadResult {
        $manifest = $this->readManifest($manifestPath);
        $realLibraryRoot = realpath($libraryRoot);

        if ($realLibraryRoot === false || ! is_dir($realLibraryRoot)) {
            throw new RuntimeException('Library root must be an existing directory.');
        }

        if (! in_array($only, self::ONLY_OPTIONS, true)) {
            throw new RuntimeException('The --only option must be one of: originals, previews, waveforms, all.');
        }

        $disk = $dryRun ? null : $this->filesystem->disk(self::DISK);
        $summary = $this->initialSummary(
            only: $only,
            dryRun: $dryRun,
        );

        foreach (array_slice($manifest['items'], 0, $limit) as $item) {
            $summary['items_processed']++;

            foreach ($this->uploadCandidates($item, $only) as $candidate) {
                $this->handleCandidate(
                    candidate: $candidate,
                    libraryRoot: $realLibraryRoot,
                    disk: $disk,
                    dryRun: $dryRun,
                    force: $force,
                    summary: $summary,
                );
            }

            if ($onItemProcessed !== null) {
                $onItemProcessed($summary['items_processed'], $summary);
            }
        }

        return new SfxManifestUploadResult(
            manifestPath: $manifestPath,
            libraryRoot: $realLibraryRoot,
            only: $only,
            dryRun: $dryRun,
            force: $force,
            summary: $summary,
        );
    }

    /**
     * @return array{items: array<int, array<string, mixed>>}
     */
    private function readManifest(string $manifestPath): array
    {
        $realManifestPath = realpath($manifestPath);
        if ($realManifestPath === false || ! is_file($realManifestPath)) {
            throw new RuntimeException('Manifest path must be an existing JSON file.');
        }

        $contents = file_get_contents($realManifestPath);
        if ($contents === false) {
            throw new RuntimeException('Manifest JSON could not be read.');
        }

        $manifest = json_decode($contents, true);
        if (! is_array($manifest) || ! isset($manifest['items']) || ! is_array($manifest['items'])) {
            throw new RuntimeException('Manifest JSON must contain an items array.');
        }

        return [
            'items' => $manifest['items'],
        ];
    }

    /**
     * @return array<string, int|bool|string>
     */
    private function initialSummary(string $only, bool $dryRun): array
    {
        return [
            'items_processed' => 0,
            'files_attempted' => 0,
            'uploaded' => 0,
            'skipped_existing' => 0,
            'skipped_oversized_originals' => 0,
            'missing_local_files' => 0,
            'failed_uploads' => 0,
            'dry_run' => $dryRun,
            'only' => $only,
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<int, array{type: string, local_path: string, storage_key: string, upload_eligible: bool}>
     */
    private function uploadCandidates(array $item, string $only): array
    {
        $candidates = [];

        if ($only === 'originals' || $only === 'all') {
            $candidates[] = [
                'type' => 'original',
                'local_path' => (string) ($item['original_relative_path'] ?? ''),
                'storage_key' => (string) ($item['original_storage_key'] ?? ''),
                'upload_eligible' => ($item['original_upload_eligible'] ?? true) === true,
            ];
        }

        if ($only === 'previews' || $only === 'all') {
            $candidates[] = [
                'type' => 'preview_mp3',
                'local_path' => (string) ($item['preview_mp3_path'] ?? ''),
                'storage_key' => (string) ($item['preview_mp3_storage_key'] ?? ''),
                'upload_eligible' => true,
            ];
            $candidates[] = [
                'type' => 'preview_ogg',
                'local_path' => (string) ($item['preview_ogg_path'] ?? ''),
                'storage_key' => (string) ($item['preview_ogg_storage_key'] ?? ''),
                'upload_eligible' => true,
            ];
        }

        if ($only === 'waveforms' || $only === 'all') {
            $candidates[] = [
                'type' => 'waveform',
                'local_path' => (string) ($item['waveform_json_path'] ?? ''),
                'storage_key' => (string) ($item['waveform_storage_key'] ?? ''),
                'upload_eligible' => true,
            ];
        }

        return $candidates;
    }

    /**
     * @param  array{type: string, local_path: string, storage_key: string, upload_eligible: bool}  $candidate
     * @param  array<string, int|bool|string>  $summary
     */
    private function handleCandidate(
        array $candidate,
        string $libraryRoot,
        ?FilesystemAdapter $disk,
        bool $dryRun,
        bool $force,
        array &$summary,
    ): void {
        if (! $candidate['upload_eligible']) {
            $summary['skipped_oversized_originals']++;

            return;
        }

        $summary['files_attempted']++;

        if ($candidate['storage_key'] === '') {
            $summary['failed_uploads']++;

            return;
        }

        try {
            if (! $dryRun && ! $force && $disk?->exists($candidate['storage_key'])) {
                $summary['skipped_existing']++;

                return;
            }

            $localPath = $this->resolveLocalPath(
                libraryRoot: $libraryRoot,
                manifestPath: $candidate['local_path'],
            );

            if ($localPath === null || ! is_file($localPath)) {
                $summary['missing_local_files']++;

                return;
            }

            if ($dryRun) {
                return;
            }

            $this->uploadStream(
                disk: $disk,
                localPath: $localPath,
                storageKey: $candidate['storage_key'],
            );

            $summary['uploaded']++;
        } catch (Throwable) {
            $summary['failed_uploads']++;
        }
    }

    private function resolveLocalPath(string $libraryRoot, string $manifestPath): ?string
    {
        if ($manifestPath === '') {
            return null;
        }

        return rtrim($libraryRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $manifestPath);
    }

    private function uploadStream(?FilesystemAdapter $disk, string $localPath, string $storageKey): void
    {
        if (! $disk instanceof FilesystemAdapter) {
            throw new RuntimeException('R2 disk is not available.');
        }

        $stream = fopen($localPath, 'rb');
        if ($stream === false) {
            throw new RuntimeException('Local file could not be opened for streaming.');
        }

        try {
            if (! $disk->put($storageKey, $stream)) {
                throw new RuntimeException('R2 upload returned false.');
            }
        } finally {
            fclose($stream);
        }
    }
}
