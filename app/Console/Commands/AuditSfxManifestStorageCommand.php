<?php

namespace App\Console\Commands;

use App\DataTransferObjects\Sfx\SfxManifestStorageAuditResult;
use App\Services\Sfx\Interfaces\SfxManifestStorageAuditorInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Throwable;

class AuditSfxManifestStorageCommand extends Command
{
    protected $signature = 'sfx:audit-manifest-storage
        {manifest : Path to SFX manifest JSON}
        {--only=all : Which files to audit: originals, previews, waveforms, all}
        {--limit= : Maximum manifest items to process}
        {--missing-output=storage/app/sfx-missing-storage-objects.json : JSON output path for missing objects}';

    protected $description = 'Audit R2 objects referenced by an SFX manifest without uploading, downloading, or writing to the database.';

    public function handle(SfxManifestStorageAuditorInterface $auditor): int
    {
        $manifest = $this->resolvePath((string) $this->argument('manifest'));
        $only = $this->resolveOnly((string) $this->option('only'));
        $limit = $this->resolveLimit($this->option('limit'));
        $missingOutput = $this->resolvePath((string) $this->option('missing-output'));
        $progressBar = null;

        try {
            $this->components->info('Auditing SFX manifest storage objects...');

            $progressBar = $this->output->createProgressBar($this->resolveProgressMax($manifest, $limit));
            $progressBar->start();

            $result = $auditor->audit(
                manifestPath: $manifest,
                limit: $limit,
                only: $only,
                onItemProcessed: function () use (&$progressBar): void {
                    if ($progressBar !== null) {
                        $progressBar->advance();
                    }
                },
            );

            $progressBar->finish();
            $this->newLine(2);

            if ($result->summary['objects_missing'] > 0) {
                $this->writeMissingOutput(
                    result: $result,
                    missingOutput: $missingOutput,
                );
            }

            $this->components->info('SFX manifest storage audit complete.');
            $this->components->twoColumnDetail('Manifest', $result->manifestPath);
            $this->components->twoColumnDetail('Items processed', (string) $result->summary['items_processed']);
            $this->components->twoColumnDetail('Objects expected', (string) $result->summary['objects_expected']);
            $this->components->twoColumnDetail('Objects existing', (string) $result->summary['objects_existing']);
            $this->components->twoColumnDetail('Objects missing', (string) $result->summary['objects_missing']);
            $this->components->twoColumnDetail('Skipped oversized originals', (string) $result->summary['skipped_oversized_originals']);
            $this->components->twoColumnDetail('Failed checks', (string) $result->summary['failed_checks']);
            $this->components->twoColumnDetail('Only', $result->only);
            $this->components->twoColumnDetail('Missing output', $missingOutput);

            return self::SUCCESS;
        } catch (Throwable $e) {
            if ($progressBar !== null) {
                $progressBar->clear();
                $this->newLine();
            }

            $this->components->error($e->getMessage());

            return self::FAILURE;
        }
    }

    private function resolvePath(string $path): string
    {
        if ($path === '') {
            throw new RuntimeException('Path cannot be empty.');
        }

        if (str_starts_with($path, DIRECTORY_SEPARATOR)) {
            return $path;
        }

        return base_path($path);
    }

    private function resolveOnly(string $only): string
    {
        if (! in_array($only, ['originals', 'previews', 'waveforms', 'all'], true)) {
            throw new RuntimeException('The --only option must be one of: originals, previews, waveforms, all.');
        }

        return $only;
    }

    private function resolveLimit(mixed $limit): ?int
    {
        if ($limit === null || $limit === '') {
            return null;
        }

        if (! is_numeric($limit) || (int) $limit < 1) {
            throw new RuntimeException('The --limit option must be a positive integer.');
        }

        return (int) $limit;
    }

    private function resolveProgressMax(string $manifest, ?int $limit): int
    {
        $contents = file_get_contents($manifest);
        if ($contents === false) {
            throw new RuntimeException('Manifest JSON could not be read.');
        }

        $decoded = json_decode($contents, true);
        if (! is_array($decoded) || ! isset($decoded['items']) || ! is_array($decoded['items'])) {
            throw new RuntimeException('Manifest JSON must contain an items array.');
        }

        $count = count($decoded['items']);

        return $limit === null ? $count : min($count, $limit);
    }

    private function writeMissingOutput(SfxManifestStorageAuditResult $result, string $missingOutput): void
    {
        File::ensureDirectoryExists(dirname($missingOutput));
        File::put($missingOutput, json_encode([
            'generated_at' => now()->toIso8601String(),
            'manifest' => $result->manifestPath,
            'summary' => [
                'objects_missing' => $result->summary['objects_missing'],
            ],
            'missing' => $result->missing,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}
