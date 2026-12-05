<?php

namespace Tests\Feature;

use App\Providers\NativeAppServiceProvider;
use App\Services\DatabaseBackupService;
use Illuminate\Support\Facades\Artisan;
use Mockery;
use Tests\TestCase;

class NativeStartupMigrationTest extends TestCase
{
    public function test_startup_skips_backup_and_migration_when_no_pending_migrations(): void
    {
        $backupService = Mockery::mock(DatabaseBackupService::class);
        $backupService->shouldReceive('hasPendingMigrations')->once()->andReturn(false);
        $backupService->shouldNotReceive('backup');

        $provider = new NativeAppServiceProvider;

        $this->assertFalse($provider->runStartupMigrations($backupService));
    }

    public function test_startup_backs_up_before_running_pending_migrations(): void
    {
        $backupService = Mockery::mock(DatabaseBackupService::class);
        $backupService->shouldReceive('hasPendingMigrations')->once()->andReturn(true);
        $backupService->shouldReceive('backup')->once()->with('pre-migrate')->andReturn('/tmp/backup.sqlite');

        Artisan::shouldReceive('call')
            ->once()
            ->with('migrate', ['--force' => true])
            ->andReturn(0);

        $provider = new NativeAppServiceProvider;

        $this->assertTrue($provider->runStartupMigrations($backupService));
    }
}
