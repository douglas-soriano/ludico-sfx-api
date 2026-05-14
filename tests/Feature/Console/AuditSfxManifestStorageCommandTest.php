<?php

namespace Tests\Feature\Console;

use App\Services\Sfx\Interfaces\SfxManifestStorageAuditorInterface;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditSfxManifestStorageCommandTest extends TestCase
{
    private string $basePath;

    private string $manifestPath;

    private string $missingOutputPath;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('r2');

        $this->basePath = storage_path('framework/testing/sfx-audit-manifest-'.uniqid());
        $this->manifestPath = $this->basePath.'/manifest.json';
        $this->missingOutputPath = $this->basePath.'/missing.json';

        File::ensureDirectoryExists($this->basePath);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->basePath);

        parent::tearDown();
    }

    public function test_audits_existing_objects_from_manifest(): void
    {
        $this->putAllObjects('sfx_one');
        $this->writeManifest([
            $this->item('sfx_one'),
        ]);

        $this->artisan('sfx:audit-manifest-storage', [
            'manifest' => $this->manifestPath,
            '--missing-output' => $this->missingOutputPath,
        ])
            ->expectsOutputToContain('Items processed')
            ->expectsOutputToContain('Objects expected')
            ->assertSuccessful();

        $result = app(SfxManifestStorageAuditorInterface::class)->audit(
            manifestPath: $this->manifestPath,
        );

        $this->assertSame(1, $result->summary['items_processed']);
        $this->assertSame(4, $result->summary['objects_expected']);
        $this->assertSame(4, $result->summary['objects_existing']);
        $this->assertSame(0, $result->summary['objects_missing']);
        $this->assertFileDoesNotExist($this->missingOutputPath);
    }

    public function test_detects_missing_objects_without_stopping_audit(): void
    {
        Storage::disk('r2')->put('previews/mp3/sfx_one.mp3', 'mp3 one');
        Storage::disk('r2')->put('waveforms/sfx_one.json', '{"peaks":[0.2]}');
        $this->writeManifest([
            $this->item('sfx_one'),
        ]);

        $result = app(SfxManifestStorageAuditorInterface::class)->audit(
            manifestPath: $this->manifestPath,
        );

        $this->assertSame(4, $result->summary['objects_expected']);
        $this->assertSame(2, $result->summary['objects_existing']);
        $this->assertSame(2, $result->summary['objects_missing']);
        $this->assertSame([
            [
                'external_id' => 'sfx_one',
                'type' => 'original',
                'storage_key' => 'originals/wav/sfx_one.wav',
            ],
            [
                'external_id' => 'sfx_one',
                'type' => 'preview_ogg',
                'storage_key' => 'previews/ogg/sfx_one.ogg',
            ],
        ], $result->missing);
    }

    public function test_ignores_oversized_originals(): void
    {
        Storage::disk('r2')->put('previews/mp3/sfx_big.mp3', 'mp3 big');
        Storage::disk('r2')->put('previews/ogg/sfx_big.ogg', 'ogg big');
        Storage::disk('r2')->put('waveforms/sfx_big.json', '{"peaks":[0.2]}');
        $this->writeManifest([
            $this->item('sfx_big', [
                'original_upload_eligible' => false,
                'original_skip_reason' => 'original_file_exceeds_max_size',
            ]),
        ]);

        $result = app(SfxManifestStorageAuditorInterface::class)->audit(
            manifestPath: $this->manifestPath,
        );

        $this->assertSame(3, $result->summary['objects_expected']);
        $this->assertSame(3, $result->summary['objects_existing']);
        $this->assertSame(0, $result->summary['objects_missing']);
        $this->assertSame(1, $result->summary['skipped_oversized_originals']);
    }

    public function test_respects_only_option(): void
    {
        Storage::disk('r2')->put('previews/mp3/sfx_one.mp3', 'mp3 one');
        Storage::disk('r2')->put('previews/ogg/sfx_one.ogg', 'ogg one');
        $this->writeManifest([
            $this->item('sfx_one'),
        ]);

        $result = app(SfxManifestStorageAuditorInterface::class)->audit(
            manifestPath: $this->manifestPath,
            only: 'previews',
        );

        $this->assertSame(2, $result->summary['objects_expected']);
        $this->assertSame(2, $result->summary['objects_existing']);
        $this->assertSame(0, $result->summary['objects_missing']);
        $this->assertSame('previews', $result->summary['only']);
    }

    public function test_respects_limit_option(): void
    {
        $this->putAllObjects('sfx_one');
        $this->writeManifest([
            $this->item('sfx_one'),
            $this->item('sfx_two'),
        ]);

        $result = app(SfxManifestStorageAuditorInterface::class)->audit(
            manifestPath: $this->manifestPath,
            limit: 1,
        );

        $this->assertSame(1, $result->summary['items_processed']);
        $this->assertSame(4, $result->summary['objects_expected']);
        $this->assertSame(4, $result->summary['objects_existing']);
        $this->assertSame(0, $result->summary['objects_missing']);
    }

    public function test_generates_missing_output_file_when_objects_are_missing(): void
    {
        Storage::disk('r2')->put('previews/mp3/sfx_one.mp3', 'mp3 one');
        Storage::disk('r2')->put('previews/ogg/sfx_one.ogg', 'ogg one');
        Storage::disk('r2')->put('waveforms/sfx_one.json', '{"peaks":[0.2]}');
        $this->writeManifest([
            $this->item('sfx_one'),
        ]);

        $this->artisan('sfx:audit-manifest-storage', [
            'manifest' => $this->manifestPath,
            '--missing-output' => $this->missingOutputPath,
        ])->assertSuccessful();

        $this->assertFileExists($this->missingOutputPath);
        $payload = json_decode((string) File::get($this->missingOutputPath), true);

        $this->assertSame($this->manifestPath, $payload['manifest']);
        $this->assertSame(1, $payload['summary']['objects_missing']);
        $this->assertSame([
            [
                'external_id' => 'sfx_one',
                'type' => 'original',
                'storage_key' => 'originals/wav/sfx_one.wav',
            ],
        ], $payload['missing']);
    }

    public function test_does_not_upload_missing_objects(): void
    {
        $this->writeManifest([
            $this->item('sfx_one'),
        ]);

        $this->artisan('sfx:audit-manifest-storage', [
            'manifest' => $this->manifestPath,
            '--missing-output' => $this->missingOutputPath,
        ])->assertSuccessful();

        Storage::disk('r2')->assertMissing('originals/wav/sfx_one.wav');
        Storage::disk('r2')->assertMissing('previews/mp3/sfx_one.mp3');
        Storage::disk('r2')->assertMissing('previews/ogg/sfx_one.ogg');
        Storage::disk('r2')->assertMissing('waveforms/sfx_one.json');
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function writeManifest(array $items): void
    {
        File::put($this->manifestPath, json_encode([
            'generated_at' => '2026-05-13T12:00:00+00:00',
            'total' => count($items),
            'items' => $items,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    private function putAllObjects(string $externalId): void
    {
        Storage::disk('r2')->put(sprintf('originals/wav/%s.wav', $externalId), 'original');
        Storage::disk('r2')->put(sprintf('previews/mp3/%s.mp3', $externalId), 'mp3');
        Storage::disk('r2')->put(sprintf('previews/ogg/%s.ogg', $externalId), 'ogg');
        Storage::disk('r2')->put(sprintf('waveforms/%s.json', $externalId), '{"peaks":[0.2]}');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function item(string $externalId, array $overrides = []): array
    {
        return array_merge([
            'external_id' => $externalId,
            'original_upload_eligible' => true,
            'original_storage_key' => sprintf('originals/wav/%s.wav', $externalId),
            'preview_mp3_storage_key' => sprintf('previews/mp3/%s.mp3', $externalId),
            'preview_ogg_storage_key' => sprintf('previews/ogg/%s.ogg', $externalId),
            'waveform_storage_key' => sprintf('waveforms/%s.json', $externalId),
        ], $overrides);
    }
}
