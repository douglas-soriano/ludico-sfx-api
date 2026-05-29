<?php

namespace App\Http\Resources\Sfx;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use RuntimeException;

class SfxLibraryAssetResource extends JsonResource
{
    /**
     * @return array<string, float|string|null>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->external_id,
            'title_pt' => $this->title_pt,
            'description_pt' => $this->description_pt,
            'canonical_category' => $this->canonical_category,
            'subcategory' => $this->subcategory,
            'mood' => $this->mood,
            'scene_fit' => $this->scene_fit,
            'audio_type' => $this->audio_type,
            'duration_seconds' => $this->duration_seconds,
            'preview_mp3_url' => $this->permanentUrl($this->preview_mp3_storage_key),
            'preview_ogg_url' => $this->permanentUrl($this->preview_ogg_storage_key),
            'waveform_json_url' => $this->permanentUrl($this->waveform_storage_key),
            'source' => $this->source,
            'license' => $this->license,
        ];
    }

    private function permanentUrl(?string $storageKey): ?string
    {
        if (blank($storageKey)) {
            return null;
        }

        $publicBaseUrl = config('filesystems.disks.r2.url');

        if (blank($publicBaseUrl)) {
            throw new RuntimeException('R2_PUBLIC_URL must be configured to expose SFX asset URLs.');
        }

        return rtrim((string) $publicBaseUrl, '/').'/'.ltrim($storageKey, '/');
    }
}
