<?php

namespace Tests\Feature\Console;

use App\Models\SfxAsset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportSfxManifestCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $basePath;

    private string $manifestPath;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('r2');

        $this->basePath = storage_path('framework/testing/sfx-import-manifest-'.uniqid());
        $this->manifestPath = $this->basePath.'/manifest.json';

        File::ensureDirectoryExists($this->basePath);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->basePath);

        parent::tearDown();
    }

    public function test_imports_valid_manifest(): void
    {
        $this->writeManifest([
            $this->item('sfx_one'),
        ]);

        $this->artisan('sfx:import-manifest', [
            'manifest' => $this->manifestPath,
        ])
            ->expectsOutputToContain('Items read')
            ->expectsOutputToContain('Imported')
            ->assertSuccessful();

        $asset = SfxAsset::query()->where('external_id', 'sfx_one')->firstOrFail();

        $this->assertSame('Título sfx_one', $asset->title_pt);
        $this->assertSame('ambience', $asset->audio_type);
        $this->assertSame(12.345, $asset->duration_seconds);
        $this->assertTrue($asset->original_exists);
        $this->assertTrue($asset->original_upload_eligible);
    }

    public function test_upserts_by_external_id(): void
    {
        SfxAsset::query()->create($this->item('sfx_one', [
            'title_pt' => 'Título antigo',
        ]));
        $this->writeManifest([
            $this->item('sfx_one', [
                'title_pt' => 'Título novo',
            ]),
        ]);

        $this->artisan('sfx:import-manifest', [
            'manifest' => $this->manifestPath,
        ])->assertSuccessful();

        $this->assertSame(1, SfxAsset::query()->where('external_id', 'sfx_one')->count());
        $this->assertDatabaseHas('sfx_assets', [
            'external_id' => 'sfx_one',
            'title_pt' => 'Título novo',
        ]);
    }

    public function test_respects_limit_option(): void
    {
        $this->writeManifest([
            $this->item('sfx_one'),
            $this->item('sfx_two'),
        ]);

        $this->artisan('sfx:import-manifest', [
            'manifest' => $this->manifestPath,
            '--limit' => 1,
        ])->assertSuccessful();

        $this->assertDatabaseHas('sfx_assets', [
            'external_id' => 'sfx_one',
        ]);
        $this->assertDatabaseMissing('sfx_assets', [
            'external_id' => 'sfx_two',
        ]);
    }

    public function test_dry_run_does_not_write_to_database(): void
    {
        $this->writeManifest([
            $this->item('sfx_one'),
        ]);

        $this->artisan('sfx:import-manifest', [
            'manifest' => $this->manifestPath,
            '--dry-run' => true,
        ])->assertSuccessful();

        $this->assertDatabaseCount('sfx_assets', 0);
    }

    public function test_persists_storage_keys(): void
    {
        $this->writeManifest([
            $this->item('sfx_one'),
        ]);

        $this->artisan('sfx:import-manifest', [
            'manifest' => $this->manifestPath,
        ])->assertSuccessful();

        $this->assertDatabaseHas('sfx_assets', [
            'external_id' => 'sfx_one',
            'original_storage_key' => 'originals/wav/sfx_one.wav',
            'preview_mp3_storage_key' => 'previews/mp3/sfx_one.mp3',
            'preview_ogg_storage_key' => 'previews/ogg/sfx_one.ogg',
            'waveform_storage_key' => 'waveforms/sfx_one.json',
        ]);
    }

    public function test_persists_original_upload_eligible(): void
    {
        $this->writeManifest([
            $this->item('sfx_one', [
                'original_upload_eligible' => false,
            ]),
        ]);

        $this->artisan('sfx:import-manifest', [
            'manifest' => $this->manifestPath,
        ])->assertSuccessful();

        $asset = SfxAsset::query()->where('external_id', 'sfx_one')->firstOrFail();

        $this->assertFalse($asset->original_upload_eligible);
    }

    public function test_persists_oversized_with_skip_reason(): void
    {
        $this->writeManifest([
            $this->item('sfx_big', [
                'original_upload_eligible' => false,
                'original_skip_reason' => 'original_file_exceeds_max_size',
            ]),
        ]);

        $this->artisan('sfx:import-manifest', [
            'manifest' => $this->manifestPath,
        ])->assertSuccessful();

        $this->assertDatabaseHas('sfx_assets', [
            'external_id' => 'sfx_big',
            'original_upload_eligible' => false,
            'original_skip_reason' => 'original_file_exceeds_max_size',
        ]);
    }

    public function test_does_not_duplicate_items_when_run_again(): void
    {
        $this->writeManifest([
            $this->item('sfx_one'),
        ]);

        $this->artisan('sfx:import-manifest', [
            'manifest' => $this->manifestPath,
        ])->assertSuccessful();
        $this->artisan('sfx:import-manifest', [
            'manifest' => $this->manifestPath,
        ])->assertSuccessful();

        $this->assertSame(1, SfxAsset::query()->where('external_id', 'sfx_one')->count());
    }

    public function test_does_not_upload_or_download_files(): void
    {
        $this->writeManifest([
            $this->item('sfx_one'),
        ]);

        $this->artisan('sfx:import-manifest', [
            'manifest' => $this->manifestPath,
        ])->assertSuccessful();

        Storage::disk('r2')->assertMissing('originals/wav/sfx_one.wav');
        Storage::disk('r2')->assertMissing('previews/mp3/sfx_one.mp3');
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function writeManifest(array $items): void
    {
        File::put($this->manifestPath, json_encode([
            'generated_at' => '2026-05-14T12:00:00+00:00',
            'total' => count($items),
            'items' => $items,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function item(string $externalId, array $overrides = []): array
    {
        return array_merge([
            'external_id' => $externalId,
            'title_pt' => 'Título '.$externalId,
            'description_pt' => 'Descrição '.$externalId,
            'search_terms_pt' => 'busca, efeito, '.$externalId,
            'canonical_category' => 'ambience',
            'subcategory' => 'city',
            'mood' => 'cotidiano',
            'scene_fit' => 'background',
            'audio_type' => 'ambience',
            'duration_seconds' => 12.345,
            'intensity' => 'média',
            'embedding_text_pt' => 'Texto para busca '.$externalId,
            'filename' => $externalId.'.wav',
            'folder' => 'raw_keep/city',
            'current_category' => 'city',
            'sample_rate' => 48000,
            'channels' => 2,
            'codec_name' => 'pcm_s24le',
            'sample_rate_probe' => 48000,
            'channels_probe' => 2,
            'bit_rate_probe' => 2304000,
            'duration_seconds_probe' => 12.345,
            'size_mb' => 3.456,
            'original_relative_path' => sprintf('originals/city/%s.wav', $externalId),
            'preview_mp3_path' => sprintf('previews/mp3/%s.mp3', $externalId),
            'preview_ogg_path' => sprintf('previews/ogg/%s.ogg', $externalId),
            'waveform_json_path' => sprintf('waveforms/%s.json', $externalId),
            'original_storage_key' => sprintf('originals/wav/%s.wav', $externalId),
            'preview_mp3_storage_key' => sprintf('previews/mp3/%s.mp3', $externalId),
            'preview_ogg_storage_key' => sprintf('previews/ogg/%s.ogg', $externalId),
            'waveform_storage_key' => sprintf('waveforms/%s.json', $externalId),
            'original_exists' => true,
            'preview_mp3_exists' => true,
            'preview_ogg_exists' => true,
            'waveform_exists' => true,
            'original_size_bytes' => 123456,
            'original_sha256' => str_repeat('a', 64),
            'original_upload_eligible' => true,
            'original_skip_reason' => null,
            'max_original_size_bytes' => 322122547,
        ], $overrides);
    }
}
