<?php

namespace Tests\Feature\Console;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadSfxManifestCommandTest extends TestCase
{
    private string $libraryRoot;

    private string $manifestPath;

    private string $missingInputPath;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('r2');

        $basePath = storage_path('framework/testing/sfx-upload-manifest-'.uniqid());
        $this->libraryRoot = $basePath.'/library';
        $this->manifestPath = $basePath.'/manifest.json';
        $this->missingInputPath = $basePath.'/missing.json';

        File::makeDirectory($this->libraryRoot, 0755, true);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(dirname($this->libraryRoot));

        parent::tearDown();
    }

    public function test_uploads_previews_from_manifest(): void
    {
        $this->writeFile('previews/mp3/sfx_one.mp3', 'mp3 one');
        $this->writeFile('previews/ogg/sfx_one.ogg', 'ogg one');
        $this->writeManifest([
            $this->item('sfx_one'),
        ]);

        $this->artisan('sfx:upload-manifest', [
            'manifest' => $this->manifestPath,
            '--library-root' => $this->libraryRoot,
            '--only' => 'previews',
        ])->assertSuccessful();

        Storage::disk('r2')->assertExists('previews/mp3/sfx_one.mp3');
        Storage::disk('r2')->assertExists('previews/ogg/sfx_one.ogg');
        Storage::disk('r2')->assertMissing('originals/wav/sfx_one.wav');
        Storage::disk('r2')->assertMissing('waveforms/sfx_one.json');
    }

    public function test_uploads_waveforms_from_manifest(): void
    {
        $this->writeFile('waveforms/sfx_one.json', '{"peaks":[0.2]}');
        $this->writeManifest([
            $this->item('sfx_one'),
        ]);

        $this->artisan('sfx:upload-manifest', [
            'manifest' => $this->manifestPath,
            '--library-root' => $this->libraryRoot,
            '--only' => 'waveforms',
        ])->assertSuccessful();

        Storage::disk('r2')->assertExists('waveforms/sfx_one.json');
        Storage::disk('r2')->assertMissing('previews/mp3/sfx_one.mp3');
    }

    public function test_uploads_eligible_originals_from_manifest(): void
    {
        $this->writeFile('originals/sfx_one.wav', 'original one');
        $this->writeManifest([
            $this->item('sfx_one'),
        ]);

        $this->artisan('sfx:upload-manifest', [
            'manifest' => $this->manifestPath,
            '--library-root' => $this->libraryRoot,
            '--only' => 'originals',
        ])->assertSuccessful();

        Storage::disk('r2')->assertExists('originals/wav/sfx_one.wav');
        $this->assertSame('original one', Storage::disk('r2')->get('originals/wav/sfx_one.wav'));
    }

    public function test_skips_original_when_not_upload_eligible(): void
    {
        $this->writeFile('originals/sfx_big.wav', 'large original');
        $this->writeFile('previews/mp3/sfx_big.mp3', 'mp3 big');
        $this->writeFile('previews/ogg/sfx_big.ogg', 'ogg big');
        $this->writeManifest([
            $this->item('sfx_big', [
                'original_upload_eligible' => false,
                'original_skip_reason' => 'original_file_exceeds_max_size',
            ]),
        ]);

        $this->artisan('sfx:upload-manifest', [
            'manifest' => $this->manifestPath,
            '--library-root' => $this->libraryRoot,
            '--only' => 'all',
        ])->assertSuccessful();

        Storage::disk('r2')->assertMissing('originals/wav/sfx_big.wav');
        Storage::disk('r2')->assertExists('previews/mp3/sfx_big.mp3');
        Storage::disk('r2')->assertExists('previews/ogg/sfx_big.ogg');
    }

    public function test_skips_existing_object_without_force(): void
    {
        Storage::disk('r2')->put('previews/mp3/sfx_one.mp3', 'existing mp3');
        $this->writeFile('previews/mp3/sfx_one.mp3', 'new mp3');
        $this->writeFile('previews/ogg/sfx_one.ogg', 'new ogg');
        $this->writeManifest([
            $this->item('sfx_one'),
        ]);

        $this->artisan('sfx:upload-manifest', [
            'manifest' => $this->manifestPath,
            '--library-root' => $this->libraryRoot,
            '--only' => 'previews',
        ])->assertSuccessful();

        $this->assertSame('existing mp3', Storage::disk('r2')->get('previews/mp3/sfx_one.mp3'));
        $this->assertSame('new ogg', Storage::disk('r2')->get('previews/ogg/sfx_one.ogg'));
    }

    public function test_reuploads_existing_object_with_force(): void
    {
        Storage::disk('r2')->put('previews/mp3/sfx_one.mp3', 'existing mp3');
        $this->writeFile('previews/mp3/sfx_one.mp3', 'new mp3');
        $this->writeFile('previews/ogg/sfx_one.ogg', 'new ogg');
        $this->writeManifest([
            $this->item('sfx_one'),
        ]);

        $this->artisan('sfx:upload-manifest', [
            'manifest' => $this->manifestPath,
            '--library-root' => $this->libraryRoot,
            '--only' => 'previews',
            '--force' => true,
        ])->assertSuccessful();

        $this->assertSame('new mp3', Storage::disk('r2')->get('previews/mp3/sfx_one.mp3'));
        $this->assertSame('new ogg', Storage::disk('r2')->get('previews/ogg/sfx_one.ogg'));
    }

    public function test_dry_run_does_not_upload_files(): void
    {
        $this->writeFile('previews/mp3/sfx_one.mp3', 'mp3 one');
        $this->writeFile('previews/ogg/sfx_one.ogg', 'ogg one');
        $this->writeManifest([
            $this->item('sfx_one'),
        ]);

        $this->artisan('sfx:upload-manifest', [
            'manifest' => $this->manifestPath,
            '--library-root' => $this->libraryRoot,
            '--only' => 'previews',
            '--dry-run' => true,
        ])->assertSuccessful();

        Storage::disk('r2')->assertMissing('previews/mp3/sfx_one.mp3');
        Storage::disk('r2')->assertMissing('previews/ogg/sfx_one.ogg');
    }

    public function test_limit_controls_items_processed(): void
    {
        $this->writeFile('previews/mp3/sfx_one.mp3', 'mp3 one');
        $this->writeFile('previews/ogg/sfx_one.ogg', 'ogg one');
        $this->writeFile('previews/mp3/sfx_two.mp3', 'mp3 two');
        $this->writeFile('previews/ogg/sfx_two.ogg', 'ogg two');
        $this->writeManifest([
            $this->item('sfx_one'),
            $this->item('sfx_two'),
        ]);

        $this->artisan('sfx:upload-manifest', [
            'manifest' => $this->manifestPath,
            '--library-root' => $this->libraryRoot,
            '--only' => 'previews',
            '--limit' => 1,
        ])->assertSuccessful();

        Storage::disk('r2')->assertExists('previews/mp3/sfx_one.mp3');
        Storage::disk('r2')->assertExists('previews/ogg/sfx_one.ogg');
        Storage::disk('r2')->assertMissing('previews/mp3/sfx_two.mp3');
        Storage::disk('r2')->assertMissing('previews/ogg/sfx_two.ogg');
    }

    public function test_missing_local_files_are_skipped_without_stopping_batch(): void
    {
        $this->writeFile('previews/ogg/sfx_one.ogg', 'ogg one');
        $this->writeManifest([
            $this->item('sfx_one'),
        ]);

        $this->artisan('sfx:upload-manifest', [
            'manifest' => $this->manifestPath,
            '--library-root' => $this->libraryRoot,
            '--only' => 'previews',
        ])->assertSuccessful();

        Storage::disk('r2')->assertMissing('previews/mp3/sfx_one.mp3');
        Storage::disk('r2')->assertExists('previews/ogg/sfx_one.ogg');
    }

    public function test_uploads_only_objects_listed_in_missing_input(): void
    {
        $this->writeFile('originals/sfx_one.wav', 'original one');
        $this->writeFile('originals/sfx_two.wav', 'original two');
        $this->writeFile('previews/mp3/sfx_one.mp3', 'mp3 one');
        $this->writeFile('previews/ogg/sfx_one.ogg', 'ogg one');
        $this->writeManifest([
            $this->item('sfx_one'),
            $this->item('sfx_two'),
        ]);
        $this->writeMissingInput([
            [
                'external_id' => 'sfx_one',
                'type' => 'original',
                'storage_key' => 'originals/wav/sfx_one.wav',
            ],
        ]);

        $this->artisan('sfx:upload-manifest', [
            'manifest' => $this->manifestPath,
            '--library-root' => $this->libraryRoot,
            '--missing-input' => $this->missingInputPath,
        ])->assertSuccessful();

        Storage::disk('r2')->assertExists('originals/wav/sfx_one.wav');
        Storage::disk('r2')->assertMissing('originals/wav/sfx_two.wav');
        Storage::disk('r2')->assertMissing('previews/mp3/sfx_one.mp3');
        Storage::disk('r2')->assertMissing('previews/ogg/sfx_one.ogg');
    }

    public function test_missing_input_still_respects_only_option(): void
    {
        $this->writeFile('originals/sfx_one.wav', 'original one');
        $this->writeFile('previews/mp3/sfx_one.mp3', 'mp3 one');
        $this->writeManifest([
            $this->item('sfx_one'),
        ]);
        $this->writeMissingInput([
            [
                'external_id' => 'sfx_one',
                'type' => 'original',
                'storage_key' => 'originals/wav/sfx_one.wav',
            ],
            [
                'external_id' => 'sfx_one',
                'type' => 'preview_mp3',
                'storage_key' => 'previews/mp3/sfx_one.mp3',
            ],
        ]);

        $this->artisan('sfx:upload-manifest', [
            'manifest' => $this->manifestPath,
            '--library-root' => $this->libraryRoot,
            '--only' => 'originals',
            '--missing-input' => $this->missingInputPath,
        ])->assertSuccessful();

        Storage::disk('r2')->assertExists('originals/wav/sfx_one.wav');
        Storage::disk('r2')->assertMissing('previews/mp3/sfx_one.mp3');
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
     * @param  array<int, array<string, string>>  $missing
     */
    private function writeMissingInput(array $missing): void
    {
        File::put($this->missingInputPath, json_encode([
            'generated_at' => '2026-05-14T15:11:06+00:00',
            'manifest' => $this->manifestPath,
            'summary' => [
                'objects_missing' => count($missing),
            ],
            'missing' => $missing,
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
