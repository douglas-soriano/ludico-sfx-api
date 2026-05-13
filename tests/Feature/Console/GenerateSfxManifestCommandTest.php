<?php

namespace Tests\Feature\Console;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class GenerateSfxManifestCommandTest extends TestCase
{
    private string $sourceRoot;

    private string $outputPath;

    protected function setUp(): void
    {
        parent::setUp();

        $basePath = storage_path('framework/testing/sfx-manifest-'.uniqid());
        $this->sourceRoot = $basePath.'/library';
        $this->outputPath = $basePath.'/manifest.json';

        File::makeDirectory($this->sourceRoot, 0755, true);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(dirname($this->sourceRoot));

        parent::tearDown();
    }

    public function test_generates_manifest_with_supported_audio_files(): void
    {
        $this->writeFile('Weather/Rain/rain_light.wav', 'rain');
        $this->writeFile('Doors/wood_creak.mp3', 'door');
        $this->writeFile('Docs/readme.txt', 'ignore me');

        $this->artisan('sfx:generate-manifest', [
            'source' => $this->sourceRoot,
            '--output' => $this->outputPath,
        ])->assertSuccessful();

        $manifest = $this->readManifest();

        $this->assertArrayHasKey('generated_at', $manifest);
        $this->assertSame(realpath($this->sourceRoot), $manifest['source_root']);
        $this->assertSame(2, $manifest['total']);
        $this->assertCount(2, $manifest['items']);

        $this->assertSame('sfx_000001', $manifest['items'][0]['external_id']);
        $this->assertSame('Doors/wood_creak.mp3', $manifest['items'][0]['original_relative_path']);
        $this->assertSame('wood_creak.mp3', $manifest['items'][0]['filename']);
        $this->assertSame('mp3', $manifest['items'][0]['extension']);
        $this->assertSame(4, $manifest['items'][0]['size_bytes']);
        $this->assertSame(hash('sha256', 'door'), $manifest['items'][0]['sha256']);
        $this->assertSame('originals/mp3/sfx_000001.mp3', $manifest['items'][0]['original_storage_key']);

        $this->assertSame('sfx_000002', $manifest['items'][1]['external_id']);
        $this->assertSame('Weather/Rain/rain_light.wav', $manifest['items'][1]['original_relative_path']);
        $this->assertSame('originals/wav/sfx_000002.wav', $manifest['items'][1]['original_storage_key']);
    }

    public function test_respects_limit_after_stable_path_sorting(): void
    {
        $this->writeFile('z-last.wav', 'last');
        $this->writeFile('a-first.flac', 'first');
        $this->writeFile('m-middle.ogg', 'middle');

        $this->artisan('sfx:generate-manifest', [
            'source' => $this->sourceRoot,
            '--output' => $this->outputPath,
            '--limit' => 2,
        ])->assertSuccessful();

        $manifest = $this->readManifest();

        $this->assertSame(2, $manifest['total']);
        $this->assertSame('a-first.flac', $manifest['items'][0]['original_relative_path']);
        $this->assertSame('m-middle.ogg', $manifest['items'][1]['original_relative_path']);
        $this->assertSame('sfx_000001', $manifest['items'][0]['external_id']);
        $this->assertSame('sfx_000002', $manifest['items'][1]['external_id']);
    }

    public function test_ignores_unsupported_files(): void
    {
        $this->writeFile('audio.aiff', 'supported');
        $this->writeFile('image.png', 'unsupported');

        $this->artisan('sfx:generate-manifest', [
            'source' => $this->sourceRoot,
            '--output' => $this->outputPath,
        ])->assertSuccessful();

        $manifest = $this->readManifest();

        $this->assertSame(1, $manifest['total']);
        $this->assertSame('audio.aiff', $manifest['items'][0]['original_relative_path']);
        $this->assertSame('aiff', $manifest['items'][0]['extension']);
    }

    private function writeFile(string $relativePath, string $contents): void
    {
        $path = $this->sourceRoot.'/'.$relativePath;

        File::ensureDirectoryExists(dirname($path));
        File::put($path, $contents);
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
