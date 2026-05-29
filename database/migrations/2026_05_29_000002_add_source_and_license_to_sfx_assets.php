<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sfx_assets', function (Blueprint $table): void {
            $table->string('source')->nullable()->after('original_sha256');
            $table->string('license')->nullable()->after('source');
        });
    }

    public function down(): void
    {
        Schema::table('sfx_assets', function (Blueprint $table): void {
            $table->dropColumn(['source', 'license']);
        });
    }
};
