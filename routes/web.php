<?php

use App\Http\Controllers\Sfx\SfxPublicAssetController;
use App\Http\Controllers\Web\SessionController;
use App\Http\Controllers\Web\TokenDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/previews/mp3/{path}', [SfxPublicAssetController::class, 'previewMp3'])
    ->where('path', '.*');
Route::get('/previews/ogg/{path}', [SfxPublicAssetController::class, 'previewOgg'])
    ->where('path', '.*');
Route::get('/waveforms/{path}', [SfxPublicAssetController::class, 'waveform'])
    ->where('path', '.*');

Route::middleware('guest')->group(function (): void {
    Route::get('/', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', [TokenDashboardController::class, 'index'])->name('dashboard');
    Route::post('/tokens', [TokenDashboardController::class, 'store'])->name('tokens.store');
    Route::delete('/tokens/{token}', [TokenDashboardController::class, 'destroy'])->name('tokens.destroy');
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
});
