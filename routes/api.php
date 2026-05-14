<?php

use App\Http\Controllers\Auth\ApiTokenController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\MeController;
use App\Http\Controllers\Health\StorageHealthController;
use App\Http\Controllers\Sfx\SfxLibraryController;
use App\Services\Auth\Interfaces\AuthTokenServiceInterface;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'success' => true,
        'service' => 'ludico-sfx-api',
        'timestamp' => now()->toISOString(),
    ]);
});

Route::get('/storage/health', StorageHealthController::class);

Route::post('/auth/login', LoginController::class)->middleware('throttle:sfx-login');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/auth/me', MeController::class);

    Route::middleware([
        'abilities:'.AuthTokenServiceInterface::ABILITY_TOKENS_MANAGE,
        'throttle:sfx-token-management',
    ])->group(function (): void {
        Route::get('/auth/tokens', [ApiTokenController::class, 'index']);
        Route::post('/auth/tokens', [ApiTokenController::class, 'store']);
        Route::delete('/auth/tokens/{token}', [ApiTokenController::class, 'destroy']);
    });
});

Route::middleware([
    'auth:sanctum',
    'abilities:'.AuthTokenServiceInterface::ABILITY_SFX_READ,
    'throttle:sfx-library',
])->get('/sfx/library', SfxLibraryController::class);
