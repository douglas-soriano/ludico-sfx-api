<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS vector');
            DB::statement('ALTER TABLE sfx_assets ADD COLUMN IF NOT EXISTS embedding_vector vector(1536)');
            DB::statement('CREATE INDEX IF NOT EXISTS sfx_assets_embedding_vector_idx ON sfx_assets USING ivfflat (embedding_vector vector_cosine_ops)');

            return;
        }

        Schema::table('sfx_assets', function (Blueprint $table): void {
            $table->text('embedding_vector')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS sfx_assets_embedding_vector_idx');
            DB::statement('ALTER TABLE sfx_assets DROP COLUMN IF EXISTS embedding_vector');

            return;
        }

        Schema::table('sfx_assets', function (Blueprint $table): void {
            $table->dropColumn('embedding_vector');
        });
    }
};
