<?php

namespace App\DataTransferObjects\Auth;

use App\Http\Requests\Auth\CreateApiTokenRequest;
use Carbon\CarbonImmutable;

readonly class CreateApiTokenData
{
    public function __construct(
        public string $name,
        public ?CarbonImmutable $expiresAt,
    ) {}

    public static function fromRequest(CreateApiTokenRequest $request): self
    {
        $expiresAt = $request->validated('expires_at');

        return new self(
            name: (string) ($request->validated('name') ?? 'Ludico SFX API token'),
            expiresAt: $expiresAt ? CarbonImmutable::parse($expiresAt) : null,
        );
    }
}
