<?php

namespace App\Services\Sfx;

use App\Services\Sfx\Interfaces\TextEmbeddingProviderInterface;

class NullTextEmbeddingProvider implements TextEmbeddingProviderInterface
{
    public function embed(string $text, int $timeout = 30): ?array
    {
        return null;
    }
}
