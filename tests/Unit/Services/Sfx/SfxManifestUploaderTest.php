<?php

namespace Tests\Unit\Services\Sfx;

use App\Services\Sfx\Interfaces\SfxManifestUploaderInterface;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SfxManifestUploaderTest extends TestCase
{
    private string $libraryRoot;

    private string $manifestPath;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('r2');

        $basePath = storage_path('framework/testing/sfx-manifest-uploader-'.uniqid());
        $this->libraryRoot = $basePath.'/library';
        $this->manifestPath = $basePath.'/manifest.json';

        File::makeDirectory($this->libraryRoot, 0755, true);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(dirname($this->libraryRoot));

        parent::tearDown();
    }

    public function test_summary_counts_uploaded_existing_and_limited_items(): void
    {
        Storage::disk('r2')->put('previews/mp3/sfx_one.mp3', 'existing mp3');
        $this->writeFile('previews/mp3/sfx_one.mp3', 'new mp3');
        $this->writeFile('previews/ogg/sfx_one.ogg', 'new ogg');
        $this->writeFile('previews/mp3/sfx_two.mp3', 'mp3 two');
        $this->writeFile('previews/ogg/sfx_two.ogg', 'ogg two');
        $this->writeManifest([
            $this->item('sfx_one'),
            $this->item('sfx_two'),
        ]);

        $result = app(SfxManifestUploaderInterface::class)->upload(
            manifestPath: $this->manifestPath,
            libraryRoot: $this->libraryRoot,
            limit: 1,
            only: 'previews',
        );

        $this->assertSame(1, $result->summary['items_processed']);
        $this->assertSame(2, $result->summary['files_attempted']);
        $this->assertSame(1, $result->summary['uploaded']);
        $this->assertSame(1, $result->summary['skipped_existing']);
        $this->assertSame(0, $result->summary['missing_local_files']);
        $this->assertSame(0, $result->summary['failed_uploads']);
    }

    public function test_summary_counts_oversized_and_missing_originals(): void
    {
        $this->writeFile('originals/sfx_big.wav', 'large original');
        $this->writeManifest([
            $this->item('sfx_big', [
                'original_upload_eligible' => false,
            ]),
            $this->item('sfx_missing'),
        ]);

        $result = app(SfxManifestUploaderInterface::class)->upload(
            manifestPath: $this->manifestPath,
            libraryRoot: $this->libraryRoot,
            only: 'originals',
        );

        $this->assertSame(2, $result->summary['items_processed']);
        $this->assertSame(1, $result->summary['files_attempted']);
        $this->assertSame(0, $result->summary['uploaded']);
        $this->assertSame(1, $result->summary['skipped_oversized_originals']);
        $this->assertSame(1, $result->summary['missing_local_files']);
        $this->assertSame(0, $result->summary['failed_uploads']);
    }

    private function writeFile(string $relativePath, string $contents): void
    {
        $path = $this->libraryRoot.'/'.$relativePath;

        File::ensureDirectoryExists(dirname($path));
        File::put($path, $contents);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function writeManifest(array $items): void
    {
        File::ensureDirectoryExists(dirname($this->manifestPath));
        File::put($this->manifestPath, json_encode([
            'generated_at' => '2026-05-13T12:00:00+00:00',
            'library_root' => $this->libraryRoot,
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
            'original_relative_path' => sprintf('originals/%s.wav', $externalId),
            'preview_mp3_path' => sprintf('previews/mp3/%s.mp3', $externalId),
            'preview_ogg_path' => sprintf('previews/ogg/%s.ogg', $externalId),
            'waveform_json_path' => sprintf('waveforms/%s.json', $externalId),
            'original_upload_eligible' => true,
            'original_storage_key' => sprintf('originals/wav/%s.wav', $externalId),
            'preview_mp3_storage_key' => sprintf('previews/mp3/%s.mp3', $externalId),
            'preview_ogg_storage_key' => sprintf('previews/ogg/%s.ogg', $externalId),
            'waveform_storage_key' => sprintf('waveforms/%s.json', $externalId),
        ], $overrides);
    }
}
