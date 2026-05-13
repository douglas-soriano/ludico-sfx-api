<?php

namespace Tests\Unit\Services\Storage;

use App\Services\Storage\R2StorageHealthChecker;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Filesystem\FilesystemManager;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class R2StorageHealthCheckerTest extends TestCase
{
    public function test_checks_r2_storage_and_deletes_healthcheck_file(): void
    {
        config()->set('filesystems.disks.r2.bucket', 'ludico-sfx');

        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('put')
            ->once()
            ->with(Mockery::pattern('/^healthchecks\/storage-health-[a-f0-9-]+\.txt$/'), 'Ludico SFX R2 healthcheck')
            ->andReturn(true);
        $disk->shouldReceive('exists')
            ->once()
            ->andReturn(true);
        $disk->shouldReceive('temporaryUrl')
            ->once()
            ->andReturn('https://example.com/signed-url');
        $disk->shouldReceive('delete')
            ->once()
            ->andReturn(true);

        $filesystem = Mockery::mock(FilesystemManager::class);
        $filesystem->shouldReceive('disk')
            ->once()
            ->with('r2')
            ->andReturn($disk);

        $result = (new R2StorageHealthChecker($filesystem))->check();

        $this->assertSame('ok', $result['status']);
        $this->assertSame('r2', $result['storage']);
        $this->assertSame('ludico-sfx', $result['bucket']);
        $this->assertTrue($result['write']);
        $this->assertTrue($result['exists']);
        $this->assertTrue($result['temporary_url']);
        $this->assertTrue($result['delete']);
        $this->assertArrayHasKey('checked_at', $result);
    }

    public function test_cleans_up_healthcheck_file_when_temporary_url_generation_fails(): void
    {
        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('put')
            ->once()
            ->andReturn(true);
        $disk->shouldReceive('exists')
            ->twice()
            ->andReturn(true);
        $disk->shouldReceive('temporaryUrl')
            ->once()
            ->andThrow(new RuntimeException('Temporary URLs are not supported.'));
        $disk->shouldReceive('delete')
            ->once()
            ->andReturn(true);

        $filesystem = Mockery::mock(FilesystemManager::class);
        $filesystem->shouldReceive('disk')
            ->once()
            ->with('r2')
            ->andReturn($disk);

        $result = (new R2StorageHealthChecker($filesystem))->check();

        $this->assertSame('error', $result['status']);
        $this->assertSame('r2', $result['storage']);
        $this->assertSame('Temporary URLs are not supported.', $result['message']);
        $this->assertArrayHasKey('checked_at', $result);
    }
}
