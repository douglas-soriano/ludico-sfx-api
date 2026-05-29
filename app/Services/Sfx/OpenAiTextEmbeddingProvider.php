<?php

namespace App\Services\Sfx;

use App\Services\Sfx\Interfaces\TextEmbeddingProviderInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiTextEmbeddingProvider implements TextEmbeddingProviderInterface
{
    /**
     * @return array<int, float>|null
     */
    public function embed(string $text, int $timeout = 30): ?array
    {
        $apiKey = (string) config('sfx.embeddings.openai_api_key');
        if ($apiKey === '') {
            return null;
        }

        $response = Http::withToken($apiKey)
            ->timeout($timeout)
            ->acceptJson()
            ->post(rtrim((string) config('sfx.embeddings.openai_base_url'), '/').'/embeddings', [
                'model' => config('sfx.embeddings.model'),
                'input' => $text,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Embedding provider request failed.');
        }

        $embedding = $response->json('data.0.embedding');

        return is_array($embedding) ? array_map('floatval', $embedding) : null;
    }
}
