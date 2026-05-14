<?php

namespace App\Services\Auth\Interfaces;

use App\DataTransferObjects\Auth\WebLoginData;

interface WebSessionServiceInterface
{
    public function login(WebLoginData $data): bool;

    public function logout(): void;
}
