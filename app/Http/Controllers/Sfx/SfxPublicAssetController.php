<?php

namespace App\Http\Controllers\Sfx;

use App\Http\Controllers\Controller;
use App\Services\Sfx\Interfaces\SfxPublicAssetStreamerInterface;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SfxPublicAssetController extends Controller
{
    public function __construct(
        private readonly SfxPublicAssetStreamerInterface $assetStreamer,
    ) {}

    public function previewMp3(string $path): StreamedResponse
    {
        return $this->assetStreamer->stream(
            storageKey: 'previews/mp3/'.$path,
            contentType: 'audio/mpeg',
        );
    }

    public function previewOgg(string $path): StreamedResponse
    {
        return $this->assetStreamer->stream(
            storageKey: 'previews/ogg/'.$path,
            contentType: 'audio/ogg',
        );
    }

    public function waveform(string $path): StreamedResponse
    {
        return $this->assetStreamer->stream(
            storageKey: 'waveforms/'.$path,
            contentType: 'application/json',
        );
    }
}
