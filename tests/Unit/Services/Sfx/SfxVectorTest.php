<?php

namespace Tests\Unit\Services\Sfx;

use App\Services\Sfx\SfxVector;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class SfxVectorTest extends TestCase
{
    public function test_formats_pgvector_literal(): void
    {
        $this->assertSame('[0.1,1.23456789,-2]', SfxVector::literal([0.1, 1.234567891, -2]));
    }

    public function test_rejects_empty_vector(): void
    {
        $this->expectException(InvalidArgumentException::class);

        SfxVector::literal([]);
    }
}
