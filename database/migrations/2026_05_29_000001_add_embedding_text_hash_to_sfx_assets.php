<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sfx_assets', function (Blueprint $table): void {
            // sha256 hex digest of embedding_text_pt at the time of the last embed run.
            // The importer nulls embedding_vector whenever this hash diverges from the
            // current text, so stale vectors are recomputed on the next embed batch.
            $table->char('embedding_text_hash', 64)->nullable()->after('embedding_text_pt');
        });
    }

    public function down(): void
    {
        Schema::table('sfx_assets', function (Blueprint $table): void {
            $table->dropColumn('embedding_text_hash');
        });
    }
};
