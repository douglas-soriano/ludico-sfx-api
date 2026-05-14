<?php

namespace App\Services\Auth;

use App\DataTransferObjects\Auth\WebLoginData;
use App\Services\Auth\Interfaces\WebSessionServiceInterface;
use Illuminate\Support\Facades\Auth;

class WebSessionService implements WebSessionServiceInterface
{
    public function login(WebLoginData $data): bool
    {
        return Auth::attempt([
            'email' => $data->email,
            'password' => $data->password,
        ], $data->remember);
    }

    public function logout(): void
    {
        Auth::logout();
    }
}
