<?php

namespace App\Services\Sfx\Interfaces;

interface TextEmbeddingProviderInterface
{
    /**
     * @return array<int, float>|null
     */
    public function embed(string $text): ?array;
}
