<?php

namespace App\Services\Sfx\Interfaces;

use App\DataTransferObjects\Sfx\SfxLibrarySearchData;
use App\Models\SfxAsset;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface SfxLibrarySearchInterface
{
    /**
     * @return LengthAwarePaginator<int, SfxAsset>
     */
    public function search(SfxLibrarySearchData $data): LengthAwarePaginator;
}
