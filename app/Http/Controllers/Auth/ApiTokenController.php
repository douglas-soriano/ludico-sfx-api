<?php

namespace App\Http\Controllers\Auth;

use App\DataTransferObjects\Auth\CreateApiTokenData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\CreateApiTokenRequest;
use App\Http\Resources\Auth\ApiTokenResource;
use App\Http\Resources\Auth\CreatedApiTokenResource;
use App\Http\Traits\ApiResponse;
use App\Services\Auth\Interfaces\AuthTokenServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class ApiTokenController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AuthTokenServiceInterface $authTokenService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        return $this->success(
            ApiTokenResource::collection($this->authTokenService->tokens($request->user()))->toArray($request),
        );
    }

    public function store(CreateApiTokenRequest $request): JsonResponse
    {
        try {
            $token = $this->authTokenService->createApiToken(
                user: $request->user(),
                data: CreateApiTokenData::fromRequest($request),
            );

            return $this->success(
                data: CreatedApiTokenResource::make($token)->toArray($request),
                status: 201,
            );
        } catch (Throwable $e) {
            Log::error('[ApiTokenController] Failed to create API token', [
                'user_id' => $request->user()?->id,
                'message' => $e->getMessage(),
            ]);

            return $this->error('Unable to create API token.');
        }
    }

    public function destroy(Request $request, int $token): JsonResponse
    {
        $deleted = $this->authTokenService->revokeToken(
            user: $request->user(),
            tokenId: $token,
        );

        if (! $deleted) {
            return $this->error('Token not found.', 404);
        }

        return $this->noContent();
    }
}
