<?php

namespace Tests\Feature;

use App\Services\DatabaseBackupService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DatabaseSqliteAndBackupTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempDir = storage_path('framework/testing/sqlite-backup-'.uniqid());
        File::ensureDirectoryExists($this->tempDir);
    }

    protected function tearDown(): void
    {
        DB::purge('sqlite_file_test');
        File::deleteDirectory($this->tempDir);

        parent::tearDown();
    }

    public function test_sqlite_connection_enforces_wal_and_concurrency_pragmas(): void
    {
        $dbPath = $this->tempDir.DIRECTORY_SEPARATOR.'school.sqlite';
        File::put($dbPath, '');

        Config::set('database.connections.sqlite_file_test', array_merge(
            config('database.connections.sqlite'),
            ['database' => $dbPath],
        ));

        $connection = DB::connection('sqlite_file_test');
        $connection->statement('CREATE TABLE sanity_checks (id INTEGER PRIMARY KEY, label TEXT)');
        $connection->insert('INSERT INTO sanity_checks (label) VALUES (?)', ['ok']);

        $journalMode = strtolower((string) $connection->selectOne('PRAGMA journal_mode')->journal_mode);
        $foreignKeys = (int) $connection->selectOne('PRAGMA foreign_keys')->foreign_keys;
        $busyTimeout = (int) $connection->selectOne('PRAGMA busy_timeout')->timeout;
        $synchronous = (int) $connection->selectOne('PRAGMA synchronous')->synchronous;

        $this->assertSame('wal', $journalMode);
        $this->assertSame(1, $foreignKeys);
        $this->assertSame(5000, $busyTimeout);
        $this->assertSame(1, $synchronous); // 1 = NORMAL in SQLite
    }

    public function test_database_backup_service_creates_valid_backup_and_prunes_old_files(): void
    {
        $dbPath = $this->tempDir.DIRECTORY_SEPARATOR.'school.sqlite';
        $backupDir = $this->tempDir.DIRECTORY_SEPARATOR.'backups';
        File::put($dbPath, '');

        Config::set('database.connections.sqlite_file_test', array_merge(
            config('database.connections.sqlite'),
            ['database' => $dbPath],
        ));

        $connection = DB::connection('sqlite_file_test');
        $connection->statement('CREATE TABLE items (id INTEGER PRIMARY KEY, name TEXT)');
        $connection->insert('INSERT INTO items (name) VALUES (?)', ['MADRA']);

        $service = app(DatabaseBackupService::class);

        $first = $service->backup('pre-migrate', 'sqlite_file_test', $backupDir, keepLatest: 2);
        usleep(10_000);
        $second = $service->backup('pre-migrate', 'sqlite_file_test', $backupDir, keepLatest: 2);
        usleep(10_000);
        $third = $service->backup('pre-migrate', 'sqlite_file_test', $backupDir, keepLatest: 2);

        $this->assertNotNull($first);
        $this->assertNotNull($second);
        $this->assertNotNull($third);
        $this->assertFileExists($third);
        $this->assertGreaterThan(0, File::size($third));

        // Retention keepLatest=2 must prune the oldest backup
        $this->assertCount(2, File::files($backupDir));
        $this->assertFileDoesNotExist($first);
    }

    public function test_database_backup_service_returns_null_for_in_memory_database(): void
    {
        $service = app(DatabaseBackupService::class);

        $this->assertNull($service->backup('test', 'sqlite'));
    }
}
