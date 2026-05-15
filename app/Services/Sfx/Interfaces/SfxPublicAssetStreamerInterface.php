<?php

namespace App\Services\Sfx\Interfaces;

use Symfony\Component\HttpFoundation\StreamedResponse;

interface SfxPublicAssetStreamerInterface
{
    public function stream(string $storageKey, string $contentType): StreamedResponse;
}
