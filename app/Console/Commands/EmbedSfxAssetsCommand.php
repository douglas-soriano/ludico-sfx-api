<?php

namespace App\Console\Commands;

use App\Services\Sfx\Interfaces\SfxAssetEmbeddingServiceInterface;
use Illuminate\Console\Command;
use RuntimeException;
use Throwable;

class EmbedSfxAssetsCommand extends Command
{
    protected $signature = 'sfx:embed-assets
        {--limit= : Maximum assets to embed}
        {--dry-run : Count eligible assets without writing embeddings}
        {--force : Recompute embeddings for assets that already have vectors}';

    protected $description = 'Generate semantic search embeddings for imported SFX assets.';

    public function handle(SfxAssetEmbeddingServiceInterface $embeddingService): int
    {
        $limit = $this->resolveLimit($this->option('limit'));
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');
        $progressBar = null;

        try {
            $this->components->info('Embedding SFX assets...');

            $progressBar = $this->output->createProgressBar($limit ?? 0);
            $progressBar->start();

            $result = $embeddingService->embed(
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

            $this->components->info('SFX asset embedding complete.');
            $this->components->twoColumnDetail('Assets read', (string) $result->summary['assets_read']);
            $this->components->twoColumnDetail('Embedded', (string) $result->summary['embedded']);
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
