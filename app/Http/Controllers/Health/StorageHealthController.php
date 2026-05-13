<?php

namespace App\Http\Controllers\Health;

use App\Http\Controllers\Controller;
use App\Services\Storage\Interfaces\StorageHealthCheckerInterface;
use Illuminate\Http\JsonResponse;
use Throwable;

class StorageHealthController extends Controller
{
    public function __construct(
        private readonly StorageHealthCheckerInterface $storageHealthChecker,
    ) {
    }

    public function __invoke(): JsonResponse
    {
        try {
            $result = $this->storageHealthChecker->check();

            return response()->json(
                data: $result,
                status: $result['status'] === 'ok' ? 200 : 503,
            );
        } catch (Throwable $e) {
            return response()->json([
                'status' => 'error',
                'storage' => 'r2',
                'message' => $e->getMessage(),
                'checked_at' => now()->toISOString(),
            ], 503);
        }
    }
}
