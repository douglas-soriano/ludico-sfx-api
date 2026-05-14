<?php

namespace App\Services\Sfx;

use App\DataTransferObjects\Sfx\SfxManifestStorageAuditResult;
use App\Services\Sfx\Interfaces\SfxManifestStorageAuditorInterface;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Filesystem\FilesystemManager;
use RuntimeException;
use Throwable;

class SfxManifestStorageAuditor implements SfxManifestStorageAuditorInterface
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

    public function audit(
        string $manifestPath,
        ?int $limit = null,
        string $only = 'all',
        ?callable $onItemProcessed = null,
    ): SfxManifestStorageAuditResult {
        $manifest = $this->readManifest($manifestPath);

        if (! in_array($only, self::ONLY_OPTIONS, true)) {
            throw new RuntimeException('The --only option must be one of: originals, previews, waveforms, all.');
        }

        $disk = $this->filesystem->disk(self::DISK);
        $summary = $this->initialSummary($only);
        $missing = [];

        foreach (array_slice($manifest['items'], 0, $limit) as $item) {
            $summary['items_processed']++;

            foreach ($this->auditCandidates($item, $only) as $candidate) {
                $this->handleCandidate(
                    candidate: $candidate,
                    disk: $disk,
                    summary: $summary,
                    missing: $missing,
                );
            }

            if ($onItemProcessed !== null) {
                $onItemProcessed($summary['items_processed'], $summary);
            }
        }

        return new SfxManifestStorageAuditResult(
            manifestPath: $manifestPath,
            only: $only,
            summary: $summary,
            missing: $missing,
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
     * @return array<string, int|string>
     */
    private function initialSummary(string $only): array
    {
        return [
            'items_processed' => 0,
            'objects_expected' => 0,
            'objects_existing' => 0,
            'objects_missing' => 0,
            'skipped_oversized_originals' => 0,
            'failed_checks' => 0,
            'only' => $only,
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<int, array{external_id: string, type: string, storage_key: string, should_check: bool}>
     */
    private function auditCandidates(array $item, string $only): array
    {
        $externalId = (string) ($item['external_id'] ?? '');
        $candidates = [];

        if ($only === 'originals' || $only === 'all') {
            $candidates[] = [
                'external_id' => $externalId,
                'type' => 'original',
                'storage_key' => (string) ($item['original_storage_key'] ?? ''),
                'should_check' => ($item['original_upload_eligible'] ?? null) === true,
            ];
        }

        if ($only === 'previews' || $only === 'all') {
            $candidates[] = [
                'external_id' => $externalId,
                'type' => 'preview_mp3',
                'storage_key' => (string) ($item['preview_mp3_storage_key'] ?? ''),
                'should_check' => true,
            ];
            $candidates[] = [
                'external_id' => $externalId,
                'type' => 'preview_ogg',
                'storage_key' => (string) ($item['preview_ogg_storage_key'] ?? ''),
                'should_check' => true,
            ];
        }

        if ($only === 'waveforms' || $only === 'all') {
            $candidates[] = [
                'external_id' => $externalId,
                'type' => 'waveform',
                'storage_key' => (string) ($item['waveform_storage_key'] ?? ''),
                'should_check' => true,
            ];
        }

        return $candidates;
    }

    /**
     * @param  array{external_id: string, type: string, storage_key: string, should_check: bool}  $candidate
     * @param  array<string, int|string>  $summary
     * @param  array<int, array{external_id: string, type: string, storage_key: string}>  $missing
     */
    private function handleCandidate(
        array $candidate,
        FilesystemAdapter $disk,
        array &$summary,
        array &$missing,
    ): void {
        if (! $candidate['should_check']) {
            $summary['skipped_oversized_originals']++;

            return;
        }

        $summary['objects_expected']++;

        if ($candidate['storage_key'] === '') {
            $summary['failed_checks']++;

            return;
        }

        try {
            if ($disk->exists($candidate['storage_key'])) {
                $summary['objects_existing']++;

                return;
            }

            $summary['objects_missing']++;
            $missing[] = [
                'external_id' => $candidate['external_id'],
                'type' => $candidate['type'],
                'storage_key' => $candidate['storage_key'],
            ];
        } catch (Throwable) {
            $summary['failed_checks']++;
        }
    }
}
