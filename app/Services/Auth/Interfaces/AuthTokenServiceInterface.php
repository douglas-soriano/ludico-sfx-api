<?php

namespace App\Services\Auth\Interfaces;

use App\DataTransferObjects\Auth\CreateApiTokenData;
use App\DataTransferObjects\Auth\LoginData;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken;

interface AuthTokenServiceInterface
{
    public const ABILITY_TOKENS_MANAGE = 'tokens:manage';

    public const ABILITY_SFX_READ = 'sfx:read';

    public function login(LoginData $data): NewAccessToken;

    public function createApiToken(User $user, CreateApiTokenData $data): NewAccessToken;

    /**
     * @return Collection<int, PersonalAccessToken>
     */
    public function tokens(User $user): Collection;

    public function revokeToken(User $user, int $tokenId): bool;
}
