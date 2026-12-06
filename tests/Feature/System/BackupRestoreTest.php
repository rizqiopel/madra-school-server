<?php

namespace Tests\Feature\System;

use App\Models\User;
use App\Services\BackupRestoreService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use Tests\TestCase;

class BackupRestoreTest extends TestCase
{
    use RefreshDatabase;

    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempDir = storage_path('framework/testing/backup-restore-'.uniqid());
        File::ensureDirectoryExists($this->tempDir);
    }

    protected function tearDown(): void
    {
        DB::purge('sqlite_restore_test');
        File::deleteDirectory($this->tempDir);

        parent::tearDown();
    }

    public function test_create_archive_and_restore_recovers_deleted_rows_with_safety_backup(): void
    {
        $dbPath = $this->tempDir.DIRECTORY_SEPARATOR.'school.sqlite';
        $backupDir = $this->tempDir.DIRECTORY_SEPARATOR.'backups';
        File::put($dbPath, '');

        Config::set('database.connections.sqlite_restore_test', array_merge(
            config('database.connections.sqlite'),
            ['database' => $dbPath],
        ));

        $conn = DB::connection('sqlite_restore_test');
        $conn->statement('CREATE TABLE notes (id INTEGER PRIMARY KEY, body TEXT)');
        $conn->insert('INSERT INTO notes (body) VALUES (?)', ['Data Penting Sekolah']);

        $service = app(BackupRestoreService::class);
        $archive = $service->createArchive('test', 'sqlite_restore_test', $backupDir);

        $this->assertFileExists($archive['path']);
        $this->assertSame('zip', $service->validateBackupFile($archive['path']));

        // Simulate accidental data deletion
        $conn->delete('DELETE FROM notes');
        $this->assertSame(0, (int) $conn->selectOne('SELECT COUNT(*) as total FROM notes')->total);

        // Restore from archive
        $result = $service->restoreFromArchive(
            sourcePath: $archive['path'],
            connectionName: 'sqlite_restore_test',
            backupDirectory: $backupDir,
            runMigrations: false,
        );

        $this->assertNotNull($result['safety_backup']);
        $this->assertFileExists($result['safety_backup']);

        $restoredRow = DB::connection('sqlite_restore_test')->selectOne('SELECT body FROM notes LIMIT 1');
        $this->assertSame('Data Penting Sekolah', $restoredRow->body);
    }

    public function test_validate_backup_file_rejects_corrupt_or_invalid_files(): void
    {
        $badFile = $this->tempDir.DIRECTORY_SEPARATOR.'invalid.zip';
        File::put($badFile, 'bukan file zip atau sqlite');

        $service = app(BackupRestoreService::class);

        $this->expectException(InvalidArgumentException::class);
        $service->validateBackupFile($badFile);
    }

    public function test_backup_panel_is_restricted_to_admin_and_rejects_invalid_upload(): void
    {
        $admin = User::factory()->admin()->create();
        $guru = User::factory()->guru()->create();

        $this->actingAs($guru)->get(route('system.backups.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('system.backups.index'))->assertOk();

        $fakeFile = UploadedFile::fake()->createWithContent('corrupt.zip', 'not-a-valid-backup');

        $this->actingAs($admin)
            ->post(route('system.backups.restore'), ['backup_file' => $fakeFile])
            ->assertRedirect(route('system.backups.index'))
            ->assertSessionHas('error');
    }
}
