<?php

namespace App\Http\Controllers\Auth;

use App\DataTransferObjects\Auth\LoginData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\Auth\LoginTokenResource;
use App\Http\Traits\ApiResponse;
use App\Services\Auth\Interfaces\AuthTokenServiceInterface;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class LoginController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AuthTokenServiceInterface $authTokenService,
    ) {}

    public function __invoke(LoginRequest $request): JsonResponse
    {
        try {
            $token = $this->authTokenService->login(LoginData::fromRequest($request));

            return $this->success(LoginTokenResource::make($token)->toArray($request));
        } catch (AuthenticationException $e) {
            return $this->error($e->getMessage(), 401);
        } catch (Throwable $e) {
            Log::error('[LoginController] Failed to login user', [
                'message' => $e->getMessage(),
            ]);

            return $this->error('Unable to login.');
        }
    }
}
