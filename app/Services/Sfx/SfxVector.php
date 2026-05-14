<?php

namespace App\Services\Sfx;

use InvalidArgumentException;

class SfxVector
{
    /**
     * @param  array<int, float|int>  $vector
     */
    public static function literal(array $vector): string
    {
        if ($vector === []) {
            throw new InvalidArgumentException('Embedding vector cannot be empty.');
        }

        return '['.implode(',', array_map(
            fn (float|int $value): string => rtrim(rtrim(sprintf('%.8F', (float) $value), '0'), '.'),
            $vector,
        )).']';
    }
}
