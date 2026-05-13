<?php

namespace Tests\Feature\Console;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class GenerateSfxCatalogManifestCommandTest extends TestCase
{
    private string $libraryRoot;

    private string $catalogPath;

    private string $outputPath;

    protected function setUp(): void
    {
        parent::setUp();

        $basePath = storage_path('framework/testing/sfx-catalog-manifest-'.uniqid());
        $this->libraryRoot = $basePath.'/library';
        $this->catalogPath = $this->libraryRoot.'/catalog_runtime.csv';
        $this->outputPath = $basePath.'/manifest.json';

        File::makeDirectory($this->libraryRoot, 0755, true);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(dirname($this->libraryRoot));

        parent::tearDown();
    }

    public function test_generates_catalog_manifest_from_csv(): void
    {
        $this->writeFile('originals/restaurant_bar/chair.wav', 'chair audio');
        $this->writeFile('previews/mp3/restaurant_bar/chair.mp3', 'mp3 preview');
        $this->writeFile('previews/ogg/restaurant_bar/chair.ogg', 'ogg preview');
        $this->writeFile('waveforms/restaurant_bar/chair.json', '{"peaks":[0.1]}');

        $this->writeCatalog([
            $this->row([
                'id' => 'sfx_000123',
                'title_pt' => 'Cadeira arrastando',
                'description_pt' => 'Uma cadeira sendo puxada no bar.',
                'search_terms_pt' => 'cadeira, bar, arrastar',
                'canonical_category' => 'restaurant_bar',
                'subcategory' => 'chairs',
                'mood' => 'casual',
                'scene_fit' => 'restaurant',
                'audio_type' => 'event',
                'duration_seconds' => '12.3',
                'intensity' => 'medium',
                'embedding_text_pt' => 'cadeira arrastando em restaurante',
                'original_relative_path' => 'originals/restaurant_bar/chair.wav',
                'preview_mp3_path' => 'previews/mp3/restaurant_bar/chair.mp3',
                'preview_ogg_path' => 'previews/ogg/restaurant_bar/chair.ogg',
                'waveform_json_path' => 'waveforms/restaurant_bar/chair.json',
                'processing_status' => 'ok',
            ]),
        ]);

        $this->artisan('sfx:generate-catalog-manifest', [
            'catalog' => $this->catalogPath,
            '--library-root' => $this->libraryRoot,
            '--output' => $this->outputPath,
        ])->assertSuccessful();

        $manifest = $this->readManifest();
        $item = $manifest['items'][0];

        $this->assertArrayHasKey('generated_at', $manifest);
        $this->assertSame(realpath($this->catalogPath), $manifest['catalog_path']);
        $this->assertSame(realpath($this->libraryRoot), $manifest['library_root']);
        $this->assertSame(1, $manifest['total']);
        $this->assertSame(['processing_status' => 'ok'], $manifest['filters']);

        $this->assertSame('sfx_000123', $item['external_id']);
        $this->assertSame('Cadeira arrastando', $item['title_pt']);
        $this->assertSame('restaurant_bar', $item['canonical_category']);
        $this->assertSame('event', $item['audio_type']);
        $this->assertSame(12.3, $item['duration_seconds']);
        $this->assertSame('originals/restaurant_bar/chair.wav', $item['original_relative_path']);
        $this->assertSame('previews/mp3/restaurant_bar/chair.mp3', $item['preview_mp3_path']);
        $this->assertTrue($item['original_exists']);
        $this->assertTrue($item['preview_mp3_exists']);
        $this->assertTrue($item['preview_ogg_exists']);
        $this->assertTrue($item['waveform_exists']);
        $this->assertSame([], $item['missing_files']);
        $this->assertSame(11, $item['original_size_bytes']);
        $this->assertSame(hash('sha256', 'chair audio'), $item['original_sha256']);
        $this->assertTrue($item['original_upload_eligible']);
        $this->assertNull($item['original_skip_reason']);
        $this->assertSame(322122547, $item['max_original_size_bytes']);
        $this->assertSame('originals/wav/sfx_000123.wav', $item['original_storage_key']);
        $this->assertSame('previews/mp3/sfx_000123.mp3', $item['preview_mp3_storage_key']);
        $this->assertSame('previews/ogg/sfx_000123.ogg', $item['preview_ogg_storage_key']);
        $this->assertSame('waveforms/sfx_000123.json', $item['waveform_storage_key']);
        $this->assertSame(1, $manifest['summary']['rows_read']);
        $this->assertSame(1, $manifest['summary']['items_included']);
        $this->assertSame(0, $manifest['summary']['missing_originals']);
        $this->assertSame(1, $manifest['summary']['originals_upload_eligible']);
        $this->assertSame(0, $manifest['summary']['originals_skipped_oversized']);
        $this->assertSame(322122547, $manifest['summary']['max_original_size_bytes']);
    }

    public function test_ignores_rows_without_ok_processing_status(): void
    {
        $this->writeFile('originals/ok.wav', 'ok');
        $this->writeCatalog([
            $this->row([
                'id' => 'sfx_ok',
                'original_relative_path' => 'originals/ok.wav',
                'processing_status' => 'ok',
            ]),
            $this->row([
                'id' => 'sfx_failed',
                'original_relative_path' => 'originals/failed.wav',
                'processing_status' => 'error',
            ]),
        ]);

        $this->artisan('sfx:generate-catalog-manifest', [
            'catalog' => $this->catalogPath,
            '--library-root' => $this->libraryRoot,
            '--output' => $this->outputPath,
        ])->assertSuccessful();

        $manifest = $this->readManifest();

        $this->assertSame(1, $manifest['total']);
        $this->assertSame('sfx_ok', $manifest['items'][0]['external_id']);
        $this->assertSame(1, $manifest['summary']['rows_skipped_by_status']);
    }

    public function test_marks_existing_and_missing_files(): void
    {
        $this->writeFile('originals/wind.flac', 'wind');
        $this->writeFile('previews/ogg/wind.ogg', 'ogg');

        $this->writeCatalog([
            $this->row([
                'id' => 'sfx_000777',
                'original_relative_path' => 'originals/wind.flac',
                'preview_mp3_path' => 'previews/mp3/wind.mp3',
                'preview_ogg_path' => 'previews/ogg/wind.ogg',
                'waveform_json_path' => 'waveforms/wind.json',
                'processing_status' => 'ok',
            ]),
        ]);

        $this->artisan('sfx:generate-catalog-manifest', [
            'catalog' => $this->catalogPath,
            '--library-root' => $this->libraryRoot,
            '--output' => $this->outputPath,
        ])->assertSuccessful();

        $manifest = $this->readManifest();
        $item = $manifest['items'][0];

        $this->assertTrue($item['original_exists']);
        $this->assertFalse($item['preview_mp3_exists']);
        $this->assertTrue($item['preview_ogg_exists']);
        $this->assertFalse($item['waveform_exists']);
        $this->assertSame(['preview_mp3', 'waveform'], $item['missing_files']);
        $this->assertSame(0, $manifest['summary']['missing_originals']);
        $this->assertSame(1, $manifest['summary']['missing_previews_mp3']);
        $this->assertSame(0, $manifest['summary']['missing_previews_ogg']);
        $this->assertSame(1, $manifest['summary']['missing_waveforms']);
    }

    public function test_respects_limit_after_status_filtering(): void
    {
        $this->writeFile('originals/one.wav', 'one');
        $this->writeFile('originals/two.wav', 'two');
        $this->writeFile('originals/three.wav', 'three');
        $this->writeCatalog([
            $this->row([
                'id' => 'sfx_skip',
                'original_relative_path' => 'originals/skip.wav',
                'processing_status' => 'failed',
            ]),
            $this->row([
                'id' => 'sfx_one',
                'original_relative_path' => 'originals/one.wav',
                'processing_status' => 'ok',
            ]),
            $this->row([
                'id' => 'sfx_two',
                'original_relative_path' => 'originals/two.wav',
                'processing_status' => 'ok',
            ]),
            $this->row([
                'id' => 'sfx_three',
                'original_relative_path' => 'originals/three.wav',
                'processing_status' => 'ok',
            ]),
        ]);

        $this->artisan('sfx:generate-catalog-manifest', [
            'catalog' => $this->catalogPath,
            '--library-root' => $this->libraryRoot,
            '--output' => $this->outputPath,
            '--limit' => 2,
        ])->assertSuccessful();

        $manifest = $this->readManifest();

        $this->assertSame(2, $manifest['total']);
        $this->assertSame('sfx_one', $manifest['items'][0]['external_id']);
        $this->assertSame('sfx_two', $manifest['items'][1]['external_id']);
        $this->assertSame(3, $manifest['summary']['rows_read']);
        $this->assertSame(2, $manifest['summary']['items_included']);
    }

    public function test_sanitizes_storage_key_segment_without_changing_external_id(): void
    {
        $this->writeFile('originals/hit.aiff', 'hit');
        $this->writeCatalog([
            $this->row([
                'id' => 'SFX Raw 001/Take A',
                'original_relative_path' => 'originals/hit.aiff',
                'processing_status' => 'ok',
            ]),
        ]);

        $this->artisan('sfx:generate-catalog-manifest', [
            'catalog' => $this->catalogPath,
            '--library-root' => $this->libraryRoot,
            '--output' => $this->outputPath,
        ])->assertSuccessful();

        $item = $this->readManifest()['items'][0];

        $this->assertSame('SFX Raw 001/Take A', $item['external_id']);
        $this->assertSame('originals/aiff/SFX_Raw_001_Take_A.aiff', $item['original_storage_key']);
        $this->assertSame('previews/mp3/SFX_Raw_001_Take_A.mp3', $item['preview_mp3_storage_key']);
    }

    public function test_marks_original_above_default_limit_as_not_upload_eligible(): void
    {
        $this->writeSparseFile('originals/huge.wav', 322122548);
        $this->writeFile('previews/mp3/huge.mp3', 'mp3 preview');
        $this->writeFile('previews/ogg/huge.ogg', 'ogg preview');
        $this->writeFile('waveforms/huge.json', '{"peaks":[0.1]}');
        $this->writeCatalog([
            $this->row([
                'id' => 'sfx_huge',
                'original_relative_path' => 'originals/huge.wav',
                'preview_mp3_path' => 'previews/mp3/huge.mp3',
                'preview_ogg_path' => 'previews/ogg/huge.ogg',
                'waveform_json_path' => 'waveforms/huge.json',
                'processing_status' => 'ok',
            ]),
        ]);

        $this->artisan('sfx:generate-catalog-manifest', [
            'catalog' => $this->catalogPath,
            '--library-root' => $this->libraryRoot,
            '--output' => $this->outputPath,
        ])->assertSuccessful();

        $manifest = $this->readManifest();
        $item = $manifest['items'][0];

        $this->assertTrue($item['original_exists']);
        $this->assertTrue($item['preview_mp3_exists']);
        $this->assertTrue($item['preview_ogg_exists']);
        $this->assertTrue($item['waveform_exists']);
        $this->assertSame(322122548, $item['original_size_bytes']);
        $this->assertIsString($item['original_sha256']);
        $this->assertFalse($item['original_upload_eligible']);
        $this->assertSame('original_file_exceeds_max_size', $item['original_skip_reason']);
        $this->assertSame(322122547, $item['max_original_size_bytes']);
        $this->assertSame('previews/mp3/sfx_huge.mp3', $item['preview_mp3_storage_key']);
        $this->assertSame('previews/ogg/sfx_huge.ogg', $item['preview_ogg_storage_key']);
        $this->assertSame('waveforms/sfx_huge.json', $item['waveform_storage_key']);
        $this->assertSame(0, $manifest['summary']['originals_upload_eligible']);
        $this->assertSame(1, $manifest['summary']['originals_skipped_oversized']);
        $this->assertSame(322122547, $manifest['summary']['max_original_size_bytes']);
    }

    public function test_custom_original_size_limit_controls_upload_eligibility(): void
    {
        $this->writeFile('originals/small.wav', '12345');
        $this->writeFile('originals/large.wav', '123456');
        $this->writeCatalog([
            $this->row([
                'id' => 'sfx_small',
                'original_relative_path' => 'originals/small.wav',
                'processing_status' => 'ok',
            ]),
            $this->row([
                'id' => 'sfx_large',
                'original_relative_path' => 'originals/large.wav',
                'processing_status' => 'ok',
            ]),
        ]);

        $this->artisan('sfx:generate-catalog-manifest', [
            'catalog' => $this->catalogPath,
            '--library-root' => $this->libraryRoot,
            '--output' => $this->outputPath,
            '--max-original-size-bytes' => 5,
        ])->assertSuccessful();

        $manifest = $this->readManifest();

        $this->assertTrue($manifest['items'][0]['original_upload_eligible']);
        $this->assertNull($manifest['items'][0]['original_skip_reason']);
        $this->assertFalse($manifest['items'][1]['original_upload_eligible']);
        $this->assertSame('original_file_exceeds_max_size', $manifest['items'][1]['original_skip_reason']);
        $this->assertSame(1, $manifest['summary']['originals_upload_eligible']);
        $this->assertSame(1, $manifest['summary']['originals_skipped_oversized']);
        $this->assertSame(5, $manifest['summary']['max_original_size_bytes']);
    }

    private function writeFile(string $relativePath, string $contents): void
    {
        $path = $this->libraryRoot.'/'.$relativePath;

        File::ensureDirectoryExists(dirname($path));
        File::put($path, $contents);
    }

    private function writeSparseFile(string $relativePath, int $sizeBytes): void
    {
        $path = $this->libraryRoot.'/'.$relativePath;

        File::ensureDirectoryExists(dirname($path));

        $handle = fopen($path, 'wb');
        $this->assertIsResource($handle);
        $this->assertTrue(ftruncate($handle, $sizeBytes));
        fclose($handle);
    }

    /**
     * @param  array<int, array<string, string>>  $rows
     */
    private function writeCatalog(array $rows): void
    {
        $header = array_keys($this->row());
        $handle = fopen($this->catalogPath, 'wb');

        $this->assertIsResource($handle);
        fputcsv($handle, $header);

        foreach ($rows as $row) {
            fputcsv($handle, array_map(fn (string $field): string => $row[$field] ?? '', $header));
        }

        fclose($handle);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function row(array $overrides = []): array
    {
        return array_merge([
            'id' => '',
            'relative_path' => '',
            'filename' => '',
            'folder' => '',
            'current_category' => '',
            'canonical_category' => '',
            'subcategory' => '',
            'title_pt' => '',
            'description_pt' => '',
            'search_terms_pt' => '',
            'mood' => '',
            'scene_fit' => '',
            'audio_type' => '',
            'duration_seconds' => '',
            'sample_rate' => '',
            'channels' => '',
            'size_mb' => '',
            'ffprobe_error' => '',
            'intensity' => '',
            'embedding_text_pt' => '',
            'source_exists' => '',
            'original_absolute_path' => '',
            'original_relative_path' => '',
            'preview_mp3_path' => '',
            'preview_ogg_path' => '',
            'waveform_json_path' => '',
            'codec_name' => '',
            'sample_rate_probe' => '',
            'channels_probe' => '',
            'bit_rate_probe' => '',
            'duration_seconds_probe' => '',
            'processing_status' => '',
            'processing_error' => '',
        ], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function readManifest(): array
    {
        $this->assertFileExists($this->outputPath);

        return json_decode((string) File::get($this->outputPath), true, flags: JSON_THROW_ON_ERROR);
    }
}
