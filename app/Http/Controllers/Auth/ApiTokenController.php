<?php

namespace App\Http\Controllers\Auth;

use App\DataTransferObjects\Auth\CreateApiTokenData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\CreateApiTokenRequest;
use App\Http\Resources\Auth\ApiTokenResource;
use App\Http\Resources\Auth\CreatedApiTokenResource;
use App\Services\Auth\Interfaces\AuthTokenServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ApiTokenController extends Controller
{
    public function __construct(
        private readonly AuthTokenServiceInterface $authTokenService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => ApiTokenResource::collection($this->authTokenService->tokens($request->user()))->toArray($request),
        ]);
    }

    public function store(CreateApiTokenRequest $request): JsonResponse
    {
        try {
            $token = $this->authTokenService->createApiToken(
                user: $request->user(),
                data: CreateApiTokenData::fromRequest($request),
            );

            return response()->json([
                'data' => CreatedApiTokenResource::make($token)->toArray($request),
            ], Response::HTTP_CREATED);
        } catch (Throwable $e) {
            Log::error('[ApiTokenController] Failed to create API token', [
                'user_id' => $request->user()?->id,
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Unable to create API token.',
            ], 500);
        }
    }

    public function destroy(Request $request, int $token): JsonResponse
    {
        $deleted = $this->authTokenService->revokeToken(
            user: $request->user(),
            tokenId: $token,
        );

        if (! $deleted) {
            return response()->json([
                'message' => 'Token not found.',
            ], 404);
        }

        return response()->json(status: Response::HTTP_NO_CONTENT);
    }
}
