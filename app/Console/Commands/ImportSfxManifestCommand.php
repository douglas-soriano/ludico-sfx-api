<?php

namespace App\Console\Commands;

use App\Services\Sfx\Interfaces\SfxManifestImporterInterface;
use Illuminate\Console\Command;
use RuntimeException;
use Throwable;

class ImportSfxManifestCommand extends Command
{
    protected $signature = 'sfx:import-manifest
        {manifest : Path to SFX manifest JSON}
        {--limit= : Maximum manifest items to import}
        {--dry-run : Show what would be imported without writing to the database}
        {--force : Update existing records even when values are unchanged}';

    protected $description = 'Import SFX catalog assets from a manifest into the database without touching storage.';

    public function handle(SfxManifestImporterInterface $importer): int
    {
        $manifest = $this->resolvePath((string) $this->argument('manifest'));
        $limit = $this->resolveLimit($this->option('limit'));
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');
        $progressBar = null;

        try {
            $this->components->info('Importing SFX manifest catalog...');

            $progressBar = $this->output->createProgressBar($limit ?? 0);
            $progressBar->start();

            $result = $importer->import(
                manifestPath: $manifest,
                limit: $limit,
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

            $this->components->info('SFX manifest import complete.');
            $this->components->twoColumnDetail('Manifest', $result->manifestPath);
            $this->components->twoColumnDetail('Items read', (string) $result->summary['items_read']);
            $this->components->twoColumnDetail('Imported', (string) $result->summary['imported']);
            $this->components->twoColumnDetail('Updated', (string) $result->summary['updated']);
            $this->components->twoColumnDetail('Skipped', (string) $result->summary['skipped']);
            $this->components->twoColumnDetail('Failed', (string) $result->summary['failed']);
            $this->components->twoColumnDetail('Dry run', $result->dryRun ? 'true' : 'false');
            $this->components->twoColumnDetail('Force', $result->force ? 'true' : 'false');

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
}
