<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'external_id',
    'title_pt',
    'description_pt',
    'search_terms_pt',
    'canonical_category',
    'subcategory',
    'mood',
    'scene_fit',
    'audio_type',
    'duration_seconds',
    'intensity',
    'embedding_text_pt',
    'embedding_text_hash',
    'embedding_vector',
    'filename',
    'folder',
    'current_category',
    'sample_rate',
    'channels',
    'codec_name',
    'sample_rate_probe',
    'channels_probe',
    'bit_rate_probe',
    'duration_seconds_probe',
    'size_mb',
    'original_relative_path',
    'preview_mp3_path',
    'preview_ogg_path',
    'waveform_json_path',
    'original_storage_key',
    'preview_mp3_storage_key',
    'preview_ogg_storage_key',
    'waveform_storage_key',
    'original_exists',
    'preview_mp3_exists',
    'preview_ogg_exists',
    'waveform_exists',
    'original_size_bytes',
    'original_sha256',
    'original_upload_eligible',
    'original_skip_reason',
    'max_original_size_bytes',
    'source',
    'license',
])]
class SfxAsset extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_seconds' => 'float',
            'size_mb' => 'float',
            'duration_seconds_probe' => 'float',
            'original_size_bytes' => 'integer',
            'max_original_size_bytes' => 'integer',
            'sample_rate' => 'integer',
            'channels' => 'integer',
            'sample_rate_probe' => 'integer',
            'channels_probe' => 'integer',
            'bit_rate_probe' => 'integer',
            'original_exists' => 'boolean',
            'preview_mp3_exists' => 'boolean',
            'preview_ogg_exists' => 'boolean',
            'waveform_exists' => 'boolean',
            'original_upload_eligible' => 'boolean',
        ];
    }
}
