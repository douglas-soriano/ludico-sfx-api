<?php

namespace App\Http\Resources\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoginTokenResource extends JsonResource
{
    /**
     * @return array<string, array<string, int|string|null>|string|null>
     */
    public function toArray(Request $request): array
    {
        return [
            'token_type' => 'Bearer',
            'access_token' => $this->plainTextToken,
            'expires_at' => $this->accessToken->expires_at?->toISOString(),
            'abilities' => $this->accessToken->abilities,
            'user' => UserResource::make($this->accessToken->tokenable)->toArray($request),
        ];
    }
}
