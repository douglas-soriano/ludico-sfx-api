<?php

namespace App\Services\Storage\Interfaces;

interface StorageHealthCheckerInterface
{
    /**
     * @return array<string, bool|string|null>
     */
    public function check(): array;
}
