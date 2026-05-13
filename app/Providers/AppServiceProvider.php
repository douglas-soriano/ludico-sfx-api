<?php

namespace App\Providers;

use App\Services\Sfx\Interfaces\SfxCatalogManifestGeneratorInterface;
use App\Services\Sfx\Interfaces\SfxCatalogManifestItemBuilderInterface;
use App\Services\Sfx\Interfaces\SfxManifestGeneratorInterface;
use App\Services\Sfx\SfxCatalogManifestGenerator;
use App\Services\Sfx\SfxCatalogManifestItemBuilder;
use App\Services\Sfx\SfxManifestGenerator;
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
        $this->app->bind(SfxCatalogManifestGeneratorInterface::class, SfxCatalogManifestGenerator::class);
        $this->app->bind(SfxCatalogManifestItemBuilderInterface::class, SfxCatalogManifestItemBuilder::class);
        $this->app->bind(SfxManifestGeneratorInterface::class, SfxManifestGenerator::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
