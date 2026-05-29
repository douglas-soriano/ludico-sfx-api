<?php

namespace App\Http\Controllers\Sfx;

use App\DataTransferObjects\Sfx\SfxLibrarySearchData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sfx\ListSfxLibraryRequest;
use App\Http\Resources\Sfx\SfxLibraryAssetResource;
use App\Http\Traits\ApiResponse;
use App\Services\Sfx\Interfaces\SfxLibrarySearchInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class SfxLibraryController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly SfxLibrarySearchInterface $librarySearch,
    ) {}

    public function __invoke(ListSfxLibraryRequest $request): JsonResponse
    {
        try {
            $assets = $this->librarySearch->search(SfxLibrarySearchData::fromRequest($request));

            return $this->list(
                data: SfxLibraryAssetResource::collection($assets->getCollection())->toArray($request),
                meta: [
                    'total' => $assets->total(),
                    'per_page' => $assets->perPage(),
                    'current_page' => $assets->currentPage(),
                    'last_page' => $assets->lastPage(),
                ],
            );
        } catch (Throwable $e) {
            Log::error('[SfxLibraryController] Failed to list SFX library', [
                'message' => $e->getMessage(),
            ]);

            return $this->error('Unable to list SFX library.');
        }
    }
}
