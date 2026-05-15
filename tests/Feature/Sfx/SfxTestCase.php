<?php

namespace Tests\Feature\Sfx;

use App\Models\SfxAsset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

abstract class SfxTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('r2');
        config()->set('filesystems.disks.r2.url', 'https://sounds.useludico.test');

        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user, ['sfx:read']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function createAsset(string $externalId, array $overrides = []): SfxAsset
    {
        return SfxAsset::query()->create(array_merge([
            'external_id' => $externalId,
            'title_pt' => 'Título '.$externalId,
            'description_pt' => 'Descrição '.$externalId,
            'search_terms_pt' => 'busca efeito '.$externalId,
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
            'preview_mp3_storage_key' => sprintf('previews/mp3/%s.mp3', $externalId),
            'preview_ogg_storage_key' => sprintf('previews/ogg/%s.ogg', $externalId),
            'waveform_storage_key' => sprintf('waveforms/%s.json', $externalId),
            'original_storage_key' => sprintf('originals/wav/%s.wav', $externalId),
            'preview_mp3_exists' => true,
            'preview_ogg_exists' => true,
            'waveform_exists' => true,
            'original_exists' => true,
            'original_upload_eligible' => true,
        ], $overrides));
    }
}
