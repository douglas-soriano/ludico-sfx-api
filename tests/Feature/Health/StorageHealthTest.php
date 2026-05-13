<?php

namespace Tests\Feature\Health;

use App\Services\Storage\Interfaces\StorageHealthCheckerInterface;
use Tests\TestCase;

class StorageHealthTest extends TestCase
{
    public function test_returns_storage_health_successfully(): void
    {
        $this->app->instance(StorageHealthCheckerInterface::class, new class implements StorageHealthCheckerInterface
        {
            public function check(): array
            {
                return [
                    'status' => 'ok',
                    'storage' => 'r2',
                    'bucket' => 'ludico-sfx',
                    'write' => true,
                    'exists' => true,
                    'temporary_url' => true,
                    'delete' => true,
                    'checked_at' => '2026-05-13T12:00:00.000000Z',
                ];
            }
        });

        $response = $this->getJson('/api/storage/health');

        $response
            ->assertOk()
            ->assertExactJson([
                'status' => 'ok',
                'storage' => 'r2',
                'bucket' => 'ludico-sfx',
                'write' => true,
                'exists' => true,
                'temporary_url' => true,
                'delete' => true,
                'checked_at' => '2026-05-13T12:00:00.000000Z',
            ]);
    }

    public function test_returns_json_error_when_storage_health_fails(): void
    {
        $this->app->instance(StorageHealthCheckerInterface::class, new class implements StorageHealthCheckerInterface
        {
            public function check(): array
            {
                return [
                    'status' => 'error',
                    'storage' => 'r2',
                    'message' => 'R2 healthcheck file could not be written.',
                    'checked_at' => '2026-05-13T12:00:00.000000Z',
                ];
            }
        });

        $response = $this->getJson('/api/storage/health');

        $response
            ->assertStatus(503)
            ->assertExactJson([
                'status' => 'error',
                'storage' => 'r2',
                'message' => 'R2 healthcheck file could not be written.',
                'checked_at' => '2026-05-13T12:00:00.000000Z',
            ]);
    }
}
