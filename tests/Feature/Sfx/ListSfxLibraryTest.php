<?php

namespace Tests\Feature\Sfx;

use App\Services\Sfx\Interfaces\TextEmbeddingProviderInterface;
use RuntimeException;

class ListSfxLibraryTest extends SfxTestCase
{
    public function test_requires_token(): void
    {
        $this->app['auth']->guard('sanctum')->forgetUser();

        $this->getJson('/api/sfx/library')
            ->assertUnauthorized();
    }

    public function test_returns_paginated_library_items(): void
    {
        $this->createAsset('sfx_one');
        $this->createAsset('sfx_two');

        $this->getJson('/api/sfx/library?per_page=1')
            ->assertOk()
            ->assertJsonPath('data.0.id', 'sfx_one')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonCount(1, 'data');
    }

    public function test_searches_by_q(): void
    {
        $this->createAsset('sfx_rain', [
            'title_pt' => 'Chuva forte no telhado',
            'description_pt' => 'Ambiente externo',
        ]);
        $this->createAsset('sfx_door', [
            'title_pt' => 'Porta abrindo',
            'description_pt' => 'Interior silencioso',
        ]);

        $this->getJson('/api/sfx/library?q=chuva')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', 'sfx_rain');
    }

    public function test_accepts_semantic_search_mode_with_text_fallback_when_vector_search_is_unavailable(): void
    {
        $this->createAsset('sfx_rain', [
            'title_pt' => 'Chuva forte no telhado',
        ]);
        $this->createAsset('sfx_door', [
            'title_pt' => 'Porta abrindo',
        ]);

        $this->getJson('/api/sfx/library?q=chuva&search_mode=semantic')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', 'sfx_rain');
    }

    public function test_rejects_unknown_search_mode(): void
    {
        $this->getJson('/api/sfx/library?search_mode=creative')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['search_mode']);
    }

    public function test_filters_by_category(): void
    {
        $this->createAsset('sfx_city', ['canonical_category' => 'ambience']);
        $this->createAsset('sfx_spell', ['canonical_category' => 'magic']);

        $this->getJson('/api/sfx/library?category=magic')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', 'sfx_spell');
    }

    public function test_filters_by_mood(): void
    {
        $this->createAsset('sfx_calm', ['mood' => 'calmo']);
        $this->createAsset('sfx_tense', ['mood' => 'tenso']);

        $this->getJson('/api/sfx/library?mood=tenso')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', 'sfx_tense');
    }

    public function test_filters_by_audio_type(): void
    {
        $this->createAsset('sfx_ambience', ['audio_type' => 'ambience']);
        $this->createAsset('sfx_impact', ['audio_type' => 'sfx']);

        $this->getJson('/api/sfx/library?audio_type=sfx')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', 'sfx_impact');
    }

    public function test_per_page_accepts_maximum_limit(): void
    {
        $this->createAsset('sfx_one');

        $this->getJson('/api/sfx/library?per_page=100')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 100);
    }

    public function test_per_page_rejects_values_above_maximum_limit(): void
    {
        $this->getJson('/api/sfx/library?per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page']);
    }

    public function test_response_includes_permanent_preview_and_waveform_urls(): void
    {
        $this->createAsset('sfx_one');

        $response = $this->getJson('/api/sfx/library')
            ->assertOk();

        $urls = [
            $response->json('data.0.preview_mp3_url'),
            $response->json('data.0.preview_ogg_url'),
            $response->json('data.0.waveform_json_url'),
        ];

        $this->assertSame('https://sounds.useludico.test/previews/mp3/sfx_one.mp3', $urls[0]);
        $this->assertSame('https://sounds.useludico.test/previews/ogg/sfx_one.ogg', $urls[1]);
        $this->assertSame('https://sounds.useludico.test/waveforms/sfx_one.json', $urls[2]);

        foreach ($urls as $url) {
            $this->assertStringNotContainsString('expiration=', $url);
            $this->assertStringNotContainsString('X-Amz-Expires=', $url);
            $this->assertStringNotContainsString('X-Amz-Signature=', $url);
            $this->assertStringNotContainsString('cloudflarestorage.com', $url);
        }
    }

    public function test_empty_storage_keys_return_null_urls(): void
    {
        $this->createAsset('sfx_one', [
            'preview_mp3_storage_key' => null,
            'preview_ogg_storage_key' => '',
            'waveform_storage_key' => null,
        ]);

        $this->getJson('/api/sfx/library')
            ->assertOk()
            ->assertJsonPath('data.0.preview_mp3_url', null)
            ->assertJsonPath('data.0.preview_ogg_url', null)
            ->assertJsonPath('data.0.waveform_json_url', null);
    }

    public function test_uses_external_id_as_public_id_and_does_not_expose_original_url(): void
    {
        $this->createAsset('sfx_one');

        $response = $this->getJson('/api/sfx/library')
            ->assertOk()
            ->assertJsonPath('data.0.id', 'sfx_one')
            ->assertJsonMissingPath('data.0.original_url')
            ->assertJsonMissingPath('data.0.original_download_url')
            ->assertJsonMissingPath('data.0.original_storage_key');

        $this->assertArrayNotHasKey('original_url', $response->json('data.0'));
    }

    public function test_response_has_standard_envelope(): void
    {
        $this->createAsset('sfx_one');

        $this->getJson('/api/sfx/library')
            ->assertOk()
            ->assertJsonPath('status', 200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.last_page', 1);
    }

    public function test_semantic_search_falls_back_to_text_when_embedding_provider_throws(): void
    {
        $this->mock(TextEmbeddingProviderInterface::class, function ($mock): void {
            $mock->shouldReceive('embed')->andThrow(new RuntimeException('OpenAI unavailable'));
        });

        $this->createAsset('sfx_rain', ['title_pt' => 'Chuva forte no telhado']);
        $this->createAsset('sfx_door', ['title_pt' => 'Porta abrindo']);

        $this->getJson('/api/sfx/library?q=chuva&search_mode=semantic')
            ->assertOk()
            ->assertJsonPath('status', 200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', 'sfx_rain');
    }

    public function test_throttles_library_requests(): void
    {
        config()->set('sfx.rate_limits.library_per_minute', 1);
        $this->createAsset('sfx_one');

        $this->getJson('/api/sfx/library')
            ->assertOk();

        $this->getJson('/api/sfx/library')
            ->assertTooManyRequests();
    }
}
