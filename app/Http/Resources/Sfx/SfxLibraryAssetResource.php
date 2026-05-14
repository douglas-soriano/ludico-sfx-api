<?php

namespace App\Http\Resources\Sfx;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class SfxLibraryAssetResource extends JsonResource
{
    private const TEMPORARY_URL_TTL_MINUTES = 15;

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
            'preview_mp3_url' => $this->temporaryUrl($this->preview_mp3_storage_key),
            'preview_ogg_url' => $this->temporaryUrl($this->preview_ogg_storage_key),
            'waveform_json_url' => $this->temporaryUrl($this->waveform_storage_key),
        ];
    }

    private function temporaryUrl(?string $storageKey): ?string
    {
        if (blank($storageKey)) {
            return null;
        }

        return Storage::disk('r2')->temporaryUrl(
            path: $storageKey,
            expiration: now()->addMinutes(self::TEMPORARY_URL_TTL_MINUTES),
        );
    }
}
