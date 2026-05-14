<?php

namespace App\Services\Sfx;

use App\DataTransferObjects\Sfx\SfxLibrarySearchData;
use App\Models\SfxAsset;
use App\Services\Sfx\Interfaces\SfxLibrarySearchInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class SfxLibrarySearch implements SfxLibrarySearchInterface
{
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
        return SfxAsset::query()
            ->when($data->category, fn (Builder $query) => $query->where('canonical_category', $data->category))
            ->when($data->mood, fn (Builder $query) => $query->where('mood', $data->mood))
            ->when($data->audioType, fn (Builder $query) => $query->where('audio_type', $data->audioType))
            ->when($data->q, fn (Builder $query) => $this->applyTextSearch(
                query: $query,
                searchTerm: $data->q,
            ))
            ->orderBy('external_id')
            ->paginate(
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
}
