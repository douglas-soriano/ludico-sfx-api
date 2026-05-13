<?php

use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'ludico-sfx-api',
        'timestamp' => now()->toISOString(),
    ]);
});

