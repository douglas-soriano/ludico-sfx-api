<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sfx_assets', function (Blueprint $table) {
            $table->id();
            $table->string('external_id')->unique();

            $table->string('title_pt')->nullable();
            $table->text('description_pt')->nullable();
            $table->text('search_terms_pt')->nullable();
            $table->string('canonical_category')->nullable()->index();
            $table->string('subcategory')->nullable()->index();
            $table->string('mood')->nullable()->index();
            $table->string('scene_fit')->nullable();
            $table->string('audio_type')->nullable()->index();
            $table->decimal('duration_seconds', 10, 3)->nullable();
            $table->string('intensity')->nullable();
            $table->text('embedding_text_pt')->nullable();

            $table->string('filename')->nullable();
            $table->string('folder')->nullable();
            $table->string('current_category')->nullable();

            $table->unsignedInteger('sample_rate')->nullable();
            $table->unsignedSmallInteger('channels')->nullable();
            $table->string('codec_name')->nullable();
            $table->unsignedInteger('sample_rate_probe')->nullable();
            $table->unsignedSmallInteger('channels_probe')->nullable();
            $table->unsignedInteger('bit_rate_probe')->nullable();
            $table->decimal('duration_seconds_probe', 10, 3)->nullable();
            $table->decimal('size_mb', 10, 3)->nullable();

            $table->text('original_relative_path')->nullable();
            $table->text('preview_mp3_path')->nullable();
            $table->text('preview_ogg_path')->nullable();
            $table->text('waveform_json_path')->nullable();

            $table->text('original_storage_key')->nullable();
            $table->text('preview_mp3_storage_key')->nullable();
            $table->text('preview_ogg_storage_key')->nullable();
            $table->text('waveform_storage_key')->nullable();

            $table->boolean('original_exists')->default(false);
            $table->boolean('preview_mp3_exists')->default(false);
            $table->boolean('preview_ogg_exists')->default(false);
            $table->boolean('waveform_exists')->default(false);

            $table->unsignedBigInteger('original_size_bytes')->nullable();
            $table->string('original_sha256', 64)->nullable();
            $table->boolean('original_upload_eligible')->default(false);
            $table->string('original_skip_reason')->nullable();
            $table->unsignedBigInteger('max_original_size_bytes')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sfx_assets');
    }
};
