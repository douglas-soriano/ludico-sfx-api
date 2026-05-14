<?php

namespace App\Services\Auth;

use App\DataTransferObjects\Auth\CreateApiTokenData;
use App\DataTransferObjects\Auth\LoginData;
use App\Models\User;
use App\Services\Auth\Interfaces\AuthTokenServiceInterface;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken;

class AuthTokenService implements AuthTokenServiceInterface
{
    private const LOGIN_TOKEN_TTL_HOURS = 12;

    public function login(LoginData $data): NewAccessToken
    {
        $user = User::query()->where('email', $data->email)->first();

        if (! $user || ! Hash::check($data->password, $user->password)) {
            throw new AuthenticationException('Invalid credentials.');
        }

        return $user->createToken(
            name: $data->deviceName,
            abilities: [self::ABILITY_TOKENS_MANAGE],
            expiresAt: now()->addHours(self::LOGIN_TOKEN_TTL_HOURS),
        );
    }

    public function createApiToken(User $user, CreateApiTokenData $data): NewAccessToken
    {
        return $user->createToken(
            name: $data->name,
            abilities: [self::ABILITY_SFX_READ],
            expiresAt: $data->expiresAt,
        );
    }

    /**
     * @return Collection<int, PersonalAccessToken>
     */
    public function tokens(User $user): Collection
    {
        return $user->tokens()
            ->latest('id')
            ->get();
    }

    public function revokeToken(User $user, int $tokenId): bool
    {
        return (bool) $user->tokens()
            ->whereKey($tokenId)
            ->delete();
    }
}
