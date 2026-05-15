<?php

namespace App\Services\Sfx;

use App\Services\Sfx\Interfaces\SfxPublicAssetStreamerInterface;
use Illuminate\Filesystem\FilesystemManager;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class SfxPublicAssetStreamer implements SfxPublicAssetStreamerInterface
{
    private const DISK = 'r2';

    public function __construct(
        private readonly FilesystemManager $filesystem,
    ) {}

    public function stream(string $storageKey, string $contentType): StreamedResponse
    {
        $this->ensurePublicAssetKey($storageKey);

        $disk = $this->filesystem->disk(self::DISK);
        if (! $disk->exists($storageKey)) {
            throw new NotFoundHttpException('SFX asset not found.');
        }

        $stream = $disk->readStream($storageKey);
        if ($stream === false) {
            throw new NotFoundHttpException('SFX asset not found.');
        }

        return response()->stream(
            callback: function () use ($stream): void {
                fpassthru($stream);

                if (is_resource($stream)) {
                    fclose($stream);
                }
            },
            status: 200,
            headers: [
                'Content-Type' => $contentType,
                'Cache-Control' => 'public, max-age=31536000, immutable',
            ],
        );
    }

    private function ensurePublicAssetKey(string $storageKey): void
    {
        if (
            str_contains($storageKey, '..')
            || str_starts_with($storageKey, '/')
            || ! preg_match('#\A(previews/(mp3|ogg)|waveforms)/[A-Za-z0-9._/-]+\.(mp3|ogg|json)\z#', $storageKey)
        ) {
            throw new NotFoundHttpException('SFX asset not found.');
        }
    }
}
