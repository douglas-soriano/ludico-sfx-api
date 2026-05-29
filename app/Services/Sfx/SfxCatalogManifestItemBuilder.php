<?php

namespace App\Services\Sfx;

use App\Services\Sfx\Interfaces\SfxCatalogManifestItemBuilderInterface;
use RuntimeException;

class SfxCatalogManifestItemBuilder implements SfxCatalogManifestItemBuilderInterface
{
    private const METADATA_FIELDS = [
        'title_pt',
        'description_pt',
        'search_terms_pt',
        'canonical_category',
        'subcategory',
        'mood',
        'scene_fit',
        'audio_type',
        'duration_seconds',
        'intensity',
        'embedding_text_pt',
        'source',
        'license',
        'filename',
        'folder',
        'current_category',
        'sample_rate',
        'channels',
        'codec_name',
        'sample_rate_probe',
        'channels_probe',
        'bit_rate_probe',
        'duration_seconds_probe',
        'size_mb',
    ];

    /**
     * @param  array<string, string>  $record
     * @param  array<string, int>  $summary
     * @return array<string, mixed>
     */
    public function build(array $record, string $libraryRoot, array &$summary, int $maxOriginalSizeBytes): array
    {
        $externalId = $record['id'] ?? '';
        if ($externalId === '') {
            throw new RuntimeException('Catalog row is missing required id.');
        }

        $originalRelativePath = $this->manifestPath(
            path: $record['original_relative_path'] ?? $record['relative_path'] ?? '',
            libraryRoot: $libraryRoot,
            absoluteFallback: $record['original_absolute_path'] ?? '',
        );
        $previewMp3Path = $this->manifestPath(
            path: $record['preview_mp3_path'] ?? '',
            libraryRoot: $libraryRoot,
        );
        $previewOggPath = $this->manifestPath(
            path: $record['preview_ogg_path'] ?? '',
            libraryRoot: $libraryRoot,
        );
        $waveformJsonPath = $this->manifestPath(
            path: $record['waveform_json_path'] ?? '',
            libraryRoot: $libraryRoot,
        );

        $originalAbsolutePath = $this->resolvePath($originalRelativePath, $libraryRoot);
        $previewMp3AbsolutePath = $this->resolvePath($previewMp3Path, $libraryRoot);
        $previewOggAbsolutePath = $this->resolvePath($previewOggPath, $libraryRoot);
        $waveformAbsolutePath = $this->resolvePath($waveformJsonPath, $libraryRoot);

        $originalExists = $originalAbsolutePath !== null && is_file($originalAbsolutePath);
        $previewMp3Exists = $previewMp3AbsolutePath !== null && is_file($previewMp3AbsolutePath);
        $previewOggExists = $previewOggAbsolutePath !== null && is_file($previewOggAbsolutePath);
        $waveformExists = $waveformAbsolutePath !== null && is_file($waveformAbsolutePath);
        $missingFiles = [];

        if (! $originalExists) {
            $summary['missing_originals']++;
            $missingFiles[] = 'original';
        }

        if (! $previewMp3Exists) {
            $summary['missing_previews_mp3']++;
            $missingFiles[] = 'preview_mp3';
        }

        if (! $previewOggExists) {
            $summary['missing_previews_ogg']++;
            $missingFiles[] = 'preview_ogg';
        }

        if (! $waveformExists) {
            $summary['missing_waveforms']++;
            $missingFiles[] = 'waveform';
        }

        $originalSizeBytes = $originalExists ? filesize((string) $originalAbsolutePath) : null;
        $originalSha256 = $originalExists ? hash_file('sha256', (string) $originalAbsolutePath) : null;
        $originalUploadEligible = $originalExists && $originalSizeBytes !== false && $originalSizeBytes <= $maxOriginalSizeBytes;
        $originalSkipReason = $this->originalSkipReason(
            originalExists: $originalExists,
            originalSizeBytes: $originalSizeBytes,
            maxOriginalSizeBytes: $maxOriginalSizeBytes,
        );

        if ($originalUploadEligible) {
            $summary['originals_upload_eligible']++;
        }

        if ($originalSkipReason === 'original_file_exceeds_max_size') {
            $summary['originals_skipped_oversized']++;
        }

        $extension = strtolower(pathinfo($originalRelativePath, PATHINFO_EXTENSION));
        $storageId = $this->storageSafeId($externalId);

        return array_merge(
            [
                'external_id' => $externalId,
            ],
            $this->metadata($record),
            [
                'original_relative_path' => $originalRelativePath,
                'preview_mp3_path' => $previewMp3Path,
                'preview_ogg_path' => $previewOggPath,
                'waveform_json_path' => $waveformJsonPath,
                'original_exists' => $originalExists,
                'preview_mp3_exists' => $previewMp3Exists,
                'preview_ogg_exists' => $previewOggExists,
                'waveform_exists' => $waveformExists,
                'missing_files' => $missingFiles,
                'original_size_bytes' => $originalSizeBytes,
                'original_sha256' => $originalSha256,
                'original_upload_eligible' => $originalUploadEligible,
                'original_skip_reason' => $originalSkipReason,
                'max_original_size_bytes' => $maxOriginalSizeBytes,
                'original_storage_key' => sprintf('originals/%s/%s.%s', $extension, $storageId, $extension),
                'preview_mp3_storage_key' => sprintf('previews/mp3/%s.mp3', $storageId),
                'preview_ogg_storage_key' => sprintf('previews/ogg/%s.ogg', $storageId),
                'waveform_storage_key' => sprintf('waveforms/%s.json', $storageId),
            ],
        );
    }

    /**
     * @param  array<string, string>  $record
     * @return array<string, int|float|string|null>
     */
    private function metadata(array $record): array
    {
        $metadata = [];

        foreach (self::METADATA_FIELDS as $field) {
            $metadata[$field] = $this->castMetadataValue($field, $record[$field] ?? '');
        }

        return $metadata;
    }

    private function originalSkipReason(bool $originalExists, int|false|null $originalSizeBytes, int $maxOriginalSizeBytes): ?string
    {
        if (! $originalExists) {
            return 'original_file_missing';
        }

        if ($originalSizeBytes === false || $originalSizeBytes === null) {
            return 'original_file_size_unavailable';
        }

        if ($originalSizeBytes > $maxOriginalSizeBytes) {
            return 'original_file_exceeds_max_size';
        }

        return null;
    }

    private function castMetadataValue(string $field, string $value): int|float|string|null
    {
        if ($value === '') {
            return null;
        }

        if (in_array($field, ['duration_seconds', 'duration_seconds_probe', 'size_mb'], true)) {
            return (float) $value;
        }

        if (in_array($field, ['sample_rate', 'channels', 'sample_rate_probe', 'channels_probe', 'bit_rate_probe'], true)) {
            return (int) $value;
        }

        return $value;
    }

    private function manifestPath(string $path, string $libraryRoot, string $absoluteFallback = ''): string
    {
        $candidate = $path !== '' ? $path : $absoluteFallback;
        if ($candidate === '') {
            return '';
        }

        $candidate = $this->normalizePath($candidate);
        $normalizedRoot = rtrim($this->normalizePath($libraryRoot), '/').'/';

        if (str_starts_with($candidate, $normalizedRoot)) {
            return substr($candidate, strlen($normalizedRoot));
        }

        return ltrim($candidate, '/');
    }

    private function resolvePath(string $path, string $libraryRoot): ?string
    {
        if ($path === '') {
            return null;
        }

        if ($this->isAbsolutePath($path)) {
            return $path;
        }

        return rtrim($libraryRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path);
    }

    private function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\\/]/', $path) === 1;
    }

    private function storageSafeId(string $externalId): string
    {
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '_', $externalId);
        $safe = trim((string) $safe, '._-');

        if ($safe === '') {
            throw new RuntimeException('Catalog row id cannot be converted into a safe storage key segment.');
        }

        return $safe;
    }

    private function normalizePath(string $path): string
    {
        return str_replace('\\', '/', $path);
    }
}
