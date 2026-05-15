<?php

namespace App\Providers;

use App\Services\Auth\AuthTokenService;
use App\Services\Auth\Interfaces\AuthTokenServiceInterface;
use App\Services\Auth\Interfaces\WebSessionServiceInterface;
use App\Services\Auth\WebSessionService;
use App\Services\Sfx\Interfaces\SfxAssetEmbeddingServiceInterface;
use App\Services\Sfx\Interfaces\SfxCatalogManifestGeneratorInterface;
use App\Services\Sfx\Interfaces\SfxCatalogManifestItemBuilderInterface;
use App\Services\Sfx\Interfaces\SfxLibrarySearchInterface;
use App\Services\Sfx\Interfaces\SfxManifestGeneratorInterface;
use App\Services\Sfx\Interfaces\SfxManifestImporterInterface;
use App\Services\Sfx\Interfaces\SfxManifestStorageAuditorInterface;
use App\Services\Sfx\Interfaces\SfxManifestUploaderInterface;
use App\Services\Sfx\Interfaces\SfxPublicAssetStreamerInterface;
use App\Services\Sfx\Interfaces\TextEmbeddingProviderInterface;
use App\Services\Sfx\NullTextEmbeddingProvider;
use App\Services\Sfx\OpenAiTextEmbeddingProvider;
use App\Services\Sfx\SfxAssetEmbeddingService;
use App\Services\Sfx\SfxCatalogManifestGenerator;
use App\Services\Sfx\SfxCatalogManifestItemBuilder;
use App\Services\Sfx\SfxLibrarySearch;
use App\Services\Sfx\SfxManifestGenerator;
use App\Services\Sfx\SfxManifestImporter;
use App\Services\Sfx\SfxManifestStorageAuditor;
use App\Services\Sfx\SfxManifestUploader;
use App\Services\Sfx\SfxPublicAssetStreamer;
use App\Services\Storage\Interfaces\StorageHealthCheckerInterface;
use App\Services\Storage\R2StorageHealthChecker;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AuthTokenServiceInterface::class, AuthTokenService::class);
        $this->app->bind(WebSessionServiceInterface::class, WebSessionService::class);
        $this->app->bind(StorageHealthCheckerInterface::class, R2StorageHealthChecker::class);
        $this->app->bind(TextEmbeddingProviderInterface::class, fn () => config('sfx.embeddings.provider') === 'openai'
            ? new OpenAiTextEmbeddingProvider
            : new NullTextEmbeddingProvider);
        $this->app->bind(SfxAssetEmbeddingServiceInterface::class, SfxAssetEmbeddingService::class);
        $this->app->bind(SfxCatalogManifestGeneratorInterface::class, SfxCatalogManifestGenerator::class);
        $this->app->bind(SfxCatalogManifestItemBuilderInterface::class, SfxCatalogManifestItemBuilder::class);
        $this->app->bind(SfxLibrarySearchInterface::class, SfxLibrarySearch::class);
        $this->app->bind(SfxManifestGeneratorInterface::class, SfxManifestGenerator::class);
        $this->app->bind(SfxManifestImporterInterface::class, SfxManifestImporter::class);
        $this->app->bind(SfxManifestStorageAuditorInterface::class, SfxManifestStorageAuditor::class);
        $this->app->bind(SfxManifestUploaderInterface::class, SfxManifestUploader::class);
        $this->app->bind(SfxPublicAssetStreamerInterface::class, SfxPublicAssetStreamer::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('sfx-login', function (Request $request): Limit {
            $email = (string) $request->input('email', 'anonymous');

            return Limit::perMinute((int) config('sfx.rate_limits.login_per_minute'))
                ->by('login:'.strtolower($email).'|'.$request->ip());
        });

        RateLimiter::for('sfx-token-management', function (Request $request): Limit {
            return Limit::perMinute((int) config('sfx.rate_limits.token_management_per_minute'))
                ->by('token-management:'.$this->requestIdentity($request));
        });

        RateLimiter::for('sfx-library', function (Request $request): Limit {
            return Limit::perMinute((int) config('sfx.rate_limits.library_per_minute'))
                ->by('library:'.$this->requestIdentity($request));
        });
    }

    private function requestIdentity(Request $request): string
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();

        return $user
            ? sprintf('user:%s|token:%s', $user->getAuthIdentifier(), $token?->id ?? 'session')
            : 'ip:'.$request->ip();
    }
}
