<?php

namespace App\DataTransferObjects\Auth;

use App\Http\Requests\Web\LoginWebRequest;

readonly class WebLoginData
{
    public function __construct(
        public string $email,
        public string $password,
        public bool $remember,
    ) {}

    public static function fromRequest(LoginWebRequest $request): self
    {
        return new self(
            email: (string) $request->validated('email'),
            password: (string) $request->validated('password'),
            remember: (bool) ($request->validated('remember') ?? false),
        );
    }
}
