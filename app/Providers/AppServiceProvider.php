<?php

namespace App\Providers;

use App\Services\Auth\AuthTokenService;
use App\Services\Auth\Interfaces\AuthTokenServiceInterface;
use App\Services\Sfx\Interfaces\SfxCatalogManifestGeneratorInterface;
use App\Services\Sfx\Interfaces\SfxCatalogManifestItemBuilderInterface;
use App\Services\Sfx\Interfaces\SfxLibrarySearchInterface;
use App\Services\Sfx\Interfaces\SfxManifestGeneratorInterface;
use App\Services\Sfx\Interfaces\SfxManifestImporterInterface;
use App\Services\Sfx\Interfaces\SfxManifestStorageAuditorInterface;
use App\Services\Sfx\Interfaces\SfxManifestUploaderInterface;
use App\Services\Sfx\SfxCatalogManifestGenerator;
use App\Services\Sfx\SfxCatalogManifestItemBuilder;
use App\Services\Sfx\SfxLibrarySearch;
use App\Services\Sfx\SfxManifestGenerator;
use App\Services\Sfx\SfxManifestImporter;
use App\Services\Sfx\SfxManifestStorageAuditor;
use App\Services\Sfx\SfxManifestUploader;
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
        $this->app->bind(AuthTokenServiceInterface::class, AuthTokenService::class);
        $this->app->bind(StorageHealthCheckerInterface::class, R2StorageHealthChecker::class);
        $this->app->bind(SfxCatalogManifestGeneratorInterface::class, SfxCatalogManifestGenerator::class);
        $this->app->bind(SfxCatalogManifestItemBuilderInterface::class, SfxCatalogManifestItemBuilder::class);
        $this->app->bind(SfxLibrarySearchInterface::class, SfxLibrarySearch::class);
        $this->app->bind(SfxManifestGeneratorInterface::class, SfxManifestGenerator::class);
        $this->app->bind(SfxManifestImporterInterface::class, SfxManifestImporter::class);
        $this->app->bind(SfxManifestStorageAuditorInterface::class, SfxManifestStorageAuditor::class);
        $this->app->bind(SfxManifestUploaderInterface::class, SfxManifestUploader::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
