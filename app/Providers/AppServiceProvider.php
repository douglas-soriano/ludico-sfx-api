<?php

namespace App\Providers;

use App\Services\Storage\Interfaces\StorageHealthCheckerInterface;
use App\Services\Storage\R2StorageHealthChecker;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(StorageHealthCheckerInterface::class, R2StorageHealthChecker::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
