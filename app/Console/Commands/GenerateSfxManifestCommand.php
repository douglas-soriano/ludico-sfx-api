<?php

namespace App\Console\Commands;

use App\Services\Sfx\Interfaces\SfxManifestGeneratorInterface;
use Illuminate\Console\Command;
use RuntimeException;
use Throwable;

class GenerateSfxManifestCommand extends Command
{
    protected $signature = 'sfx:generate-manifest
        {source : Local SFX library directory}
        {--output=storage/app/sfx-manifest.json : Manifest JSON output path}
        {--limit= : Maximum supported audio files to include}';

    protected $description = 'Generate a local SFX library manifest without uploading files or writing to the database.';

    public function handle(SfxManifestGeneratorInterface $generator): int
    {
        $source = (string) $this->argument('source');
        $output = $this->resolveOutputPath((string) $this->option('output'));
        $limit = $this->resolveLimit($this->option('limit'));
        $progressBar = null;

        try {
            $this->components->info('Scanning local SFX library...');

            $result = $generator->generate(
                sourceRoot: $source,
                outputPath: $output,
                limit: $limit,
                onFilesDiscovered: function (int $total, int $skippedUnsupported) use (&$progressBar): void {
                    $this->components->twoColumnDetail('Supported audio files', (string) $total);
                    $this->components->twoColumnDetail('Skipped unsupported files', (string) $skippedUnsupported);

                    $progressBar = $this->output->createProgressBar($total);
                    $progressBar->start();
                },
                onItemProcessed: function () use (&$progressBar): void {
                    if ($progressBar !== null) {
                        $progressBar->advance();
                    }
                },
            );

            if ($progressBar !== null) {
                $progressBar->finish();
                $this->newLine(2);
            }

            $this->components->info('SFX manifest generated.');
            $this->components->twoColumnDetail('Manifest', $result->manifestPath);
            $this->components->twoColumnDetail('Source root', $result->sourceRoot);
            $this->components->twoColumnDetail('Items', (string) $result->total);
            $this->components->twoColumnDetail('Skipped unreadable', (string) $result->skippedUnreadable);
            $this->components->twoColumnDetail('Skipped hash failures', (string) $result->skippedFailedHash);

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

    private function resolveOutputPath(string $output): string
    {
        if ($output === '') {
            throw new RuntimeException('Output path cannot be empty.');
        }

        if (str_starts_with($output, DIRECTORY_SEPARATOR)) {
            return $output;
        }

        return base_path($output);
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
