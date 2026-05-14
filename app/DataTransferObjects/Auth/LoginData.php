<?php

namespace App\DataTransferObjects\Auth;

use App\Http\Requests\Auth\LoginRequest;

readonly class LoginData
{
    public function __construct(
        public string $email,
        public string $password,
        public string $deviceName,
    ) {}

    public static function fromRequest(LoginRequest $request): self
    {
        return new self(
            email: (string) $request->validated('email'),
            password: (string) $request->validated('password'),
            deviceName: (string) ($request->validated('device_name') ?? 'Ludico SFX session'),
        );
    }
}
