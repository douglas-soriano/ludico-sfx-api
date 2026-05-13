<?php

namespace App\Services\Storage;

use App\Services\Storage\Interfaces\StorageHealthCheckerInterface;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class R2StorageHealthChecker implements StorageHealthCheckerInterface
{
    private const DISK = 'r2';

    private const TEST_CONTENT = 'Ludico SFX R2 healthcheck';

    public function __construct(
        private readonly FilesystemManager $filesystem,
    ) {
    }

    /**
     * @return array<string, bool|string|null>
     */
    public function check(): array
    {
        $checkedAt = now()->toISOString();
        $bucket = config('filesystems.disks.r2.bucket');
        $key = sprintf('healthchecks/storage-health-%s.txt', Str::uuid()->toString());
        $created = false;
        $deleted = false;
        $disk = null;

        try {
            $disk = $this->filesystem->disk(self::DISK);

            $write = (bool) $disk->put($key, self::TEST_CONTENT);
            if (! $write) {
                throw new RuntimeException('R2 healthcheck file could not be written.');
            }

            $created = true;
            $exists = (bool) $disk->exists($key);
            if (! $exists) {
                throw new RuntimeException('R2 healthcheck file was written but could not be found.');
            }

            $temporaryUrl = filled($disk->temporaryUrl($key, now()->addMinutes(5)));
            if (! $temporaryUrl) {
                throw new RuntimeException('R2 healthcheck temporary URL could not be generated.');
            }

            $deleted = (bool) $disk->delete($key);
            if (! $deleted) {
                throw new RuntimeException('R2 healthcheck file could not be deleted.');
            }

            return [
                'status' => 'ok',
                'storage' => self::DISK,
                'bucket' => $bucket,
                'write' => $write,
                'exists' => $exists,
                'temporary_url' => $temporaryUrl,
                'delete' => $deleted,
                'checked_at' => $checkedAt,
            ];
        } catch (Throwable $e) {
            return [
                'status' => 'error',
                'storage' => self::DISK,
                'message' => $e->getMessage(),
                'checked_at' => $checkedAt,
            ];
        } finally {
            if ($created && ! $deleted && $disk instanceof FilesystemAdapter) {
                $this->cleanupHealthcheckFile(
                    disk: $disk,
                    key: $key,
                );
            }
        }
    }

    private function cleanupHealthcheckFile(FilesystemAdapter $disk, string $key): void
    {
        try {
            if ($disk->exists($key)) {
                $disk->delete($key);
            }
        } catch (Throwable $e) {
            Log::warning('[R2StorageHealthChecker] Failed to clean up healthcheck file', [
                'key' => $key,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
