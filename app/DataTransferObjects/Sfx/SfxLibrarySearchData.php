<?php

namespace App\DataTransferObjects\Sfx;

use App\Http\Requests\Sfx\ListSfxLibraryRequest;

readonly class SfxLibrarySearchData
{
    public function __construct(
        public ?string $q,
        public ?string $category,
        public ?string $mood,
        public ?string $audioType,
        public string $searchMode,
        public int $perPage,
        public int $page,
    ) {}

    public static function fromRequest(ListSfxLibraryRequest $request): self
    {
        return new self(
            q: self::nullableString($request->validated('q')),
            category: self::nullableString($request->validated('category')),
            mood: self::nullableString($request->validated('mood')),
            audioType: self::nullableString($request->validated('audio_type')),
            searchMode: (string) ($request->validated('search_mode') ?? 'text'),
            perPage: (int) ($request->validated('per_page') ?? 20),
            page: (int) ($request->validated('page') ?? 1),
        );
    }

    private static function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
