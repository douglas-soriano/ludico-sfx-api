<?php

namespace App\Http\Resources\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CreatedApiTokenResource extends JsonResource
{
    /**
     * @return array<string, array<int, string>|int|string|null>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->accessToken->id,
            'name' => $this->accessToken->name,
            'token_type' => 'Bearer',
            'access_token' => $this->plainTextToken,
            'abilities' => $this->accessToken->abilities,
            'last_used_at' => $this->accessToken->last_used_at?->toISOString(),
            'expires_at' => $this->accessToken->expires_at?->toISOString(),
            'created_at' => $this->accessToken->created_at?->toISOString(),
        ];
    }
}
