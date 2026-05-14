<?php

namespace App\Http\Controllers\Web;

use App\DataTransferObjects\Auth\CreateApiTokenData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\CreateDashboardTokenRequest;
use App\Services\Auth\Interfaces\AuthTokenServiceInterface;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TokenDashboardController extends Controller
{
    public function __construct(
        private readonly AuthTokenServiceInterface $authTokenService,
    ) {}

    public function index(Request $request): View
    {
        return view('dashboard', [
            'tokens' => $this->authTokenService->tokens($request->user()),
        ]);
    }

    public function store(CreateDashboardTokenRequest $request): RedirectResponse
    {
        $expiresAt = $request->validated('expires_at');
        $token = $this->authTokenService->createApiToken(
            user: $request->user(),
            data: new CreateApiTokenData(
                name: (string) $request->validated('name'),
                expiresAt: $expiresAt ? CarbonImmutable::parse($expiresAt) : null,
            ),
        );

        return redirect()
            ->route('dashboard')
            ->with('created_token', $token->plainTextToken);
    }

    public function destroy(Request $request, int $token): RedirectResponse
    {
        $revoked = $this->authTokenService->revokeToken(
            user: $request->user(),
            tokenId: $token,
        );

        if (! $revoked) {
            abort(404);
        }

        return redirect()
            ->route('dashboard')
            ->with('status', 'Token revogado.');
    }
}
