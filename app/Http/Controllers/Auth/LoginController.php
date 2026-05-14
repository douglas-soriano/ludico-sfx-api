<?php

namespace App\Http\Controllers\Auth;

use App\DataTransferObjects\Auth\LoginData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\Auth\LoginTokenResource;
use App\Services\Auth\Interfaces\AuthTokenServiceInterface;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class LoginController extends Controller
{
    public function __construct(
        private readonly AuthTokenServiceInterface $authTokenService,
    ) {}

    public function __invoke(LoginRequest $request): JsonResponse
    {
        try {
            $token = $this->authTokenService->login(LoginData::fromRequest($request));

            return response()->json([
                'data' => LoginTokenResource::make($token)->toArray($request),
            ]);
        } catch (AuthenticationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 401);
        } catch (Throwable $e) {
            Log::error('[LoginController] Failed to login user', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Unable to login.',
            ], 500);
        }
    }
}
