<?php

use App\Http\Controllers\Web\SessionController;
use App\Http\Controllers\Web\TokenDashboardController;
use Illuminate\Support\Facades\Route;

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
