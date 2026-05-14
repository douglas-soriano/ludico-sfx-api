<?php

use App\Http\Controllers\Health\StorageHealthController;
use App\Http\Controllers\Sfx\SfxLibraryController;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'success' => true,
        'service' => 'ludico-sfx-api',
        'timestamp' => now()->toISOString(),
    ]);
});

Route::get('/storage/health', StorageHealthController::class);

Route::middleware('auth:sanctum')->get('/sfx/library', SfxLibraryController::class);
