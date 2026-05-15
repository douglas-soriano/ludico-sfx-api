<?php

namespace Tests\Feature\Sfx;

use Illuminate\Support\Facades\Storage;

class ServePublicSfxAssetTest extends SfxTestCase
{
    public function test_serves_mp3_preview_from_r2_without_authentication(): void
    {
        $this->app['auth']->guard('sanctum')->forgetUser();
        Storage::disk('r2')->put('previews/mp3/sfx_one.mp3', 'mp3 one');

        $response = $this->get('/previews/mp3/sfx_one.mp3')
            ->assertOk()
            ->assertHeader('Content-Type', 'audio/mpeg');

        $this->assertStringContainsString('mp3 one', $response->streamedContent());
    }

    public function test_serves_ogg_preview_from_r2_without_authentication(): void
    {
        $this->app['auth']->guard('sanctum')->forgetUser();
        Storage::disk('r2')->put('previews/ogg/sfx_one.ogg', 'ogg one');

        $response = $this->get('/previews/ogg/sfx_one.ogg')
            ->assertOk()
            ->assertHeader('Content-Type', 'audio/ogg');

        $this->assertStringContainsString('ogg one', $response->streamedContent());
    }

    public function test_serves_waveform_from_r2_without_authentication(): void
    {
        $this->app['auth']->guard('sanctum')->forgetUser();
        Storage::disk('r2')->put('waveforms/sfx_one.json', '{"peaks":[0.2]}');

        $response = $this->get('/waveforms/sfx_one.json')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json');

        $this->assertStringContainsString('{"peaks":[0.2]}', $response->streamedContent());
    }

    public function test_returns_404_when_public_asset_is_missing(): void
    {
        $this->app['auth']->guard('sanctum')->forgetUser();

        $this->get('/previews/mp3/missing.mp3')
            ->assertNotFound();
    }

    public function test_does_not_serve_original_assets_from_public_routes(): void
    {
        $this->app['auth']->guard('sanctum')->forgetUser();
        Storage::disk('r2')->put('originals/wav/sfx_one.wav', 'original one');

        $this->get('/originals/wav/sfx_one.wav')
            ->assertNotFound();
    }
}
