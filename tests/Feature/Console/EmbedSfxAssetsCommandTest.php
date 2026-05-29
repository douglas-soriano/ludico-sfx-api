<?php

namespace Tests\Feature\Console;

use App\Models\SfxAsset;
use App\Services\Sfx\Interfaces\TextEmbeddingProviderInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmbedSfxAssetsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_embeds_assets_with_embedding_text(): void
    {
        $this->fakeEmbeddingProvider([0.12, 0.34, 0.56]);
        $asset = $this->createAsset('sfx_one');

        $this->artisan('sfx:embed-assets')
            ->expectsOutputToContain('Assets read')
            ->expectsOutputToContain('Embedded')
            ->assertSuccessful();

        $asset->refresh();

        $this->assertSame('[0.12,0.34,0.56]', $asset->embedding_vector);
    }

    public function test_dry_run_does_not_write_embedding_vector(): void
    {
        $this->fakeEmbeddingProvider([0.12, 0.34, 0.56]);
        $asset = $this->createAsset('sfx_one');

        $this->artisan('sfx:embed-assets', [
            '--dry-run' => true,
        ])->assertSuccessful();

        $asset->refresh();

        $this->assertNull($asset->embedding_vector);
    }

    public function test_skips_assets_without_embedding_provider(): void
    {
        $this->createAsset('sfx_one');

        $this->artisan('sfx:embed-assets')
            ->expectsOutputToContain('Skipped')
            ->assertSuccessful();

        $this->assertDatabaseHas('sfx_assets', [
            'external_id' => 'sfx_one',
            'embedding_vector' => null,
        ]);
    }

    public function test_respects_limit_option(): void
    {
        $this->fakeEmbeddingProvider([0.1, 0.2, 0.3]);
        $this->createAsset('sfx_one');
        $this->createAsset('sfx_two');

        $this->artisan('sfx:embed-assets', [
            '--limit' => 1,
        ])->assertSuccessful();

        $this->assertSame(1, SfxAsset::query()->whereNotNull('embedding_vector')->count());
    }

    /**
     * @param  array<int, float>  $embedding
     */
    private function fakeEmbeddingProvider(array $embedding): void
    {
        $this->app->bind(TextEmbeddingProviderInterface::class, fn () => new class($embedding) implements TextEmbeddingProviderInterface
        {
            /**
             * @param  array<int, float>  $embedding
             */
            public function __construct(private readonly array $embedding) {}

            public function embed(string $text, int $timeout = 30): ?array
            {
                return $this->embedding;
            }
        });
    }

    private function createAsset(string $externalId): SfxAsset
    {
        return SfxAsset::query()->create([
            'external_id' => $externalId,
            'title_pt' => 'Título '.$externalId,
            'embedding_text_pt' => 'Texto de busca semântica '.$externalId,
        ]);
    }
}
