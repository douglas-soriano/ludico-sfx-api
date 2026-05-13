<?php

namespace App\Console\Commands;

use App\Services\Sfx\Interfaces\SfxCatalogManifestGeneratorInterface;
use Illuminate\Console\Command;
use RuntimeException;
use Throwable;

class GenerateSfxCatalogManifestCommand extends Command
{
    private const DEFAULT_MAX_ORIGINAL_SIZE_BYTES = 322122547;

    protected $signature = 'sfx:generate-catalog-manifest
        {catalog : Path to catalog_runtime.csv}
        {--library-root= : Local SFX library root directory}
        {--output=storage/app/sfx-catalog-manifest.json : Manifest JSON output path}
        {--limit= : Maximum catalog items to include}
        {--max-original-size-bytes= : Maximum original file size eligible for initial upload}
        {--max-original-size-mb= : Maximum original file size eligible for initial upload, in MiB}';

    protected $description = 'Generate a CSV-backed SFX catalog manifest without uploading files or writing to the database.';

    public function handle(SfxCatalogManifestGeneratorInterface $generator): int
    {
        $catalog = (string) $this->argument('catalog');
        $libraryRoot = $this->resolveLibraryRoot((string) $this->option('library-root'), $catalog);
        $output = $this->resolveOutputPath((string) $this->option('output'));
        $limit = $this->resolveLimit($this->option('limit'));
        $maxOriginalSizeBytes = $this->resolveMaxOriginalSizeBytes(
            bytes: $this->option('max-original-size-bytes'),
            megabytes: $this->option('max-original-size-mb'),
        );
        $progressBar = null;

        try {
            $this->components->info('Reading SFX catalog CSV...');

            $progressBar = $this->output->createProgressBar($limit ?? 0);
            $progressBar->start();

            $result = $generator->generate(
                catalogPath: $catalog,
                libraryRoot: $libraryRoot,
                outputPath: $output,
                limit: $limit,
                maxOriginalSizeBytes: $maxOriginalSizeBytes,
                onItemIncluded: function () use (&$progressBar): void {
                    if ($progressBar !== null) {
                        $progressBar->advance();
                    }
                },
            );

            $progressBar->finish();
            $this->newLine(2);

            $this->components->info('SFX catalog manifest generated.');
            $this->components->twoColumnDetail('Manifest', $result->manifestPath);
            $this->components->twoColumnDetail('Catalog', $result->catalogPath);
            $this->components->twoColumnDetail('Library root', $result->libraryRoot);
            $this->components->twoColumnDetail('Items', (string) $result->total);
            $this->components->twoColumnDetail('Max original size bytes', (string) $result->summary['max_original_size_bytes']);
            $this->components->twoColumnDetail('Originals upload eligible', (string) $result->summary['originals_upload_eligible']);
            $this->components->twoColumnDetail('Originals skipped oversized', (string) $result->summary['originals_skipped_oversized']);
            $this->components->twoColumnDetail('Missing originals', (string) $result->summary['missing_originals']);
            $this->components->twoColumnDetail('Missing preview MP3', (string) $result->summary['missing_previews_mp3']);
            $this->components->twoColumnDetail('Missing preview OGG', (string) $result->summary['missing_previews_ogg']);
            $this->components->twoColumnDetail('Missing waveforms', (string) $result->summary['missing_waveforms']);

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

    private function resolveLibraryRoot(string $libraryRoot, string $catalog): string
    {
        if ($libraryRoot !== '') {
            return $libraryRoot;
        }

        return dirname($catalog);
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

    private function resolveMaxOriginalSizeBytes(mixed $bytes, mixed $megabytes): int
    {
        if ($bytes !== null && $bytes !== '') {
            if (! is_numeric($bytes) || (int) $bytes < 1) {
                throw new RuntimeException('The --max-original-size-bytes option must be a positive integer.');
            }

            return (int) $bytes;
        }

        if ($megabytes !== null && $megabytes !== '') {
            if (! is_numeric($megabytes) || (float) $megabytes <= 0) {
                throw new RuntimeException('The --max-original-size-mb option must be a positive number.');
            }

            return (int) floor((float) $megabytes * 1024 * 1024);
        }

        return self::DEFAULT_MAX_ORIGINAL_SIZE_BYTES;
    }
}
