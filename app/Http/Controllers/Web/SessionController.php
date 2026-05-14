<?php

namespace App\Http\Controllers\Web;

use App\DataTransferObjects\Auth\WebLoginData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\LoginWebRequest;
use App\Services\Auth\Interfaces\WebSessionServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function __construct(
        private readonly WebSessionServiceInterface $sessionService,
    ) {}

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginWebRequest $request): RedirectResponse
    {
        if (! $this->sessionService->login(WebLoginData::fromRequest($request))) {
            return back()
                ->withErrors(['email' => 'Credenciais inválidas.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->sessionService->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
