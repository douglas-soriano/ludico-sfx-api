<?php

namespace App\Services\Sfx;

use App\DataTransferObjects\Sfx\SfxLibrarySearchData;
use App\Models\SfxAsset;
use App\Services\Sfx\Interfaces\SfxLibrarySearchInterface;
use App\Services\Sfx\Interfaces\TextEmbeddingProviderInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SfxLibrarySearch implements SfxLibrarySearchInterface
{
    public function __construct(
        private readonly TextEmbeddingProviderInterface $embeddingProvider,
    ) {}

    /**
     * @var array<int, string>
     */
    private const SEARCH_COLUMNS = [
        'title_pt',
        'description_pt',
        'search_terms_pt',
        'mood',
        'scene_fit',
        'embedding_text_pt',
        'filename',
        'canonical_category',
        'subcategory',
    ];

    /**
     * @return LengthAwarePaginator<int, SfxAsset>
     */
    public function search(SfxLibrarySearchData $data): LengthAwarePaginator
    {
        $query = SfxAsset::query()
            ->when($data->category, fn (Builder $query) => $query->where('canonical_category', $data->category))
            ->when($data->mood, fn (Builder $query) => $query->where('mood', $data->mood))
            ->when($data->audioType, fn (Builder $query) => $query->where('audio_type', $data->audioType));

        if ($data->q && $this->shouldUseSemanticSearch($data)) {
            $this->applySemanticSearch(
                query: $query,
                searchTerm: $data->q,
                includeTextFallback: $data->searchMode === 'hybrid',
            );
        } elseif ($data->q) {
            $this->applyTextSearch(
                query: $query,
                searchTerm: $data->q,
            );
        }

        return $query->orderBy('external_id')->paginate(
            perPage: $data->perPage,
            page: $data->page,
        );
    }

    private function applyTextSearch(Builder $query, string $searchTerm): void
    {
        $likeTerm = '%'.$searchTerm.'%';

        $query->where(function (Builder $query) use ($likeTerm): void {
            foreach (self::SEARCH_COLUMNS as $index => $column) {
                if ($index === 0) {
                    $query->whereLike($column, $likeTerm);

                    continue;
                }

                $query->orWhereLike($column, $likeTerm);
            }
        });
    }

    private function shouldUseSemanticSearch(SfxLibrarySearchData $data): bool
    {
        return in_array($data->searchMode, ['semantic', 'hybrid'], true)
            && DB::getDriverName() === 'pgsql';
    }

    private function applySemanticSearch(Builder $query, string $searchTerm, bool $includeTextFallback): void
    {
        try {
            $embedding = $this->queryEmbedding($searchTerm);
        } catch (\Throwable) {
            // Embedding provider unavailable; degrade to text search transparently.
            $this->applyTextSearch(query: $query, searchTerm: $searchTerm);

            return;
        }

        if ($embedding === null) {
            $this->applyTextSearch(query: $query, searchTerm: $searchTerm);

            return;
        }

        $vector = SfxVector::literal($embedding);

        if ($includeTextFallback) {
            $query->where(function (Builder $query) use ($searchTerm): void {
                $query->whereNotNull('embedding_vector')
                    ->orWhere(function (Builder $query) use ($searchTerm): void {
                        $this->applyTextSearch(
                            query: $query,
                            searchTerm: $searchTerm,
                        );
                    });
            })
                ->orderByRaw('CASE WHEN embedding_vector IS NULL THEN 1 ELSE 0 END')
                ->orderByRaw('embedding_vector <=> ?::vector', [$vector]);

            return;
        }

        $query->whereNotNull('embedding_vector')
            ->orderByRaw('embedding_vector <=> ?::vector', [$vector]);
    }

    private function queryEmbedding(string $searchTerm): ?array
    {
        $cacheKey = 'sfx:qemb:'.sha1(config('sfx.embeddings.model').':'.$searchTerm);

        return Cache::remember(
            $cacheKey,
            now()->addDays(7),
            fn () => $this->embeddingProvider->embed($searchTerm, timeout: 5),
        );
    }
}
