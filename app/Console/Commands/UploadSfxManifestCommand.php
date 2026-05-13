<?php

namespace App\Console\Commands;

use App\Services\Sfx\Interfaces\SfxManifestUploaderInterface;
use Illuminate\Console\Command;
use RuntimeException;
use Throwable;

class UploadSfxManifestCommand extends Command
{
    protected $signature = 'sfx:upload-manifest
        {manifest : Path to SFX manifest JSON}
        {--library-root= : Local SFX library root directory}
        {--limit= : Maximum manifest items to process}
        {--dry-run : Show what would be uploaded without writing to R2}
        {--only=all : Which files to upload: originals, previews, waveforms, all}
        {--force : Reupload even when the object already exists}';

    protected $description = 'Upload files referenced by an SFX manifest to R2 without writing to the database or modifying the manifest.';

    public function handle(SfxManifestUploaderInterface $uploader): int
    {
        $manifest = $this->resolvePath((string) $this->argument('manifest'));
        $libraryRoot = $this->resolveLibraryRoot((string) $this->option('library-root'), $manifest);
        $limit = $this->resolveLimit($this->option('limit'));
        $only = $this->resolveOnly((string) $this->option('only'));
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');
        $progressBar = null;

        try {
            $this->components->info('Uploading SFX manifest files...');

            $progressBar = $this->output->createProgressBar($limit ?? 0);
            $progressBar->start();

            $result = $uploader->upload(
                manifestPath: $manifest,
                libraryRoot: $libraryRoot,
                limit: $limit,
                only: $only,
                dryRun: $dryRun,
                force: $force,
                onItemProcessed: function () use (&$progressBar): void {
                    if ($progressBar !== null) {
                        $progressBar->advance();
                    }
                },
            );

            $progressBar->finish();
            $this->newLine(2);

            $this->components->info('SFX manifest upload complete.');
            $this->components->twoColumnDetail('Manifest', $result->manifestPath);
            $this->components->twoColumnDetail('Library root', $result->libraryRoot);
            $this->components->twoColumnDetail('Items processed', (string) $result->summary['items_processed']);
            $this->components->twoColumnDetail('Files attempted', (string) $result->summary['files_attempted']);
            $this->components->twoColumnDetail('Uploaded', (string) $result->summary['uploaded']);
            $this->components->twoColumnDetail('Skipped existing', (string) $result->summary['skipped_existing']);
            $this->components->twoColumnDetail('Skipped oversized originals', (string) $result->summary['skipped_oversized_originals']);
            $this->components->twoColumnDetail('Missing local files', (string) $result->summary['missing_local_files']);
            $this->components->twoColumnDetail('Failed uploads', (string) $result->summary['failed_uploads']);
            $this->components->twoColumnDetail('Dry run', $result->dryRun ? 'true' : 'false');
            $this->components->twoColumnDetail('Only', $result->only);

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
            throw new RuntimeException('Manifest path cannot be empty.');
        }

        if (str_starts_with($path, DIRECTORY_SEPARATOR)) {
            return $path;
        }

        return base_path($path);
    }

    private function resolveLibraryRoot(string $libraryRoot, string $manifest): string
    {
        if ($libraryRoot !== '') {
            return $libraryRoot;
        }

        throw new RuntimeException(sprintf('The --library-root option is required for manifest %s.', $manifest));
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

    private function resolveOnly(string $only): string
    {
        if (! in_array($only, ['originals', 'previews', 'waveforms', 'all'], true)) {
            throw new RuntimeException('The --only option must be one of: originals, previews, waveforms, all.');
        }

        return $only;
    }
}
