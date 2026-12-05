<?php

namespace App\Services;

use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class DatabaseBackupService
{
    /**
     * Create a consistent SQLite backup file after flushing the WAL journal.
     */
    public function backup(
        string $reason = 'manual',
        ?string $connectionName = null,
        ?string $backupDirectory = null,
        int $keepLatest = 15,
    ): ?string {
        $connectionName ??= (string) config('database.default', 'sqlite');
        $driver = config("database.connections.{$connectionName}.driver");
        $databasePath = config("database.connections.{$connectionName}.database");

        if ($driver !== 'sqlite' || ! is_string($databasePath) || $databasePath === '' || $databasePath === ':memory:') {
            return null;
        }

        if (! File::exists($databasePath) || File::size($databasePath) === 0) {
            return null;
        }

        $targetDirectory = $backupDirectory ?? storage_path('app/private/backups');
        File::ensureDirectoryExists($targetDirectory);

        DB::connection($connectionName)->statement('PRAGMA wal_checkpoint(TRUNCATE)');

        $safeReason = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $reason) ?: 'backup';
        $timestamp = now()->format('Ymd_His_u');
        $destination = rtrim($targetDirectory, DIRECTORY_SEPARATOR)
            .DIRECTORY_SEPARATOR
            ."madra-{$safeReason}-{$timestamp}.sqlite";

        if (! File::copy($databasePath, $destination)) {
            throw new RuntimeException("Gagal menyalin database SQLite ke [{$destination}].");
        }

        if ($keepLatest > 0) {
            $this->prune($keepLatest, $targetDirectory);
        }

        return $destination;
    }

    /**
     * Check whether there are pending database migrations to run.
     */
    public function hasPendingMigrations(?string $connectionName = null): bool
    {
        /** @var Migrator $migrator */
        $migrator = app('migrator');
        $connectionName ??= (string) config('database.default', 'sqlite');

        $migrator->setConnection($connectionName);

        $paths = array_merge([$this->defaultMigrationPath()], $migrator->paths());
        $files = $migrator->getMigrationFiles($paths);

        if ($files === []) {
            return false;
        }

        if (! $migrator->repositoryExists()) {
            return true;
        }

        $ran = $migrator->getRepository()->getRan();

        return array_diff(array_keys($files), $ran) !== [];
    }

    /**
     * Remove old backup files beyond the retention limit.
     */
    public function prune(int $keepLatest = 15, ?string $backupDirectory = null): int
    {
        $targetDirectory = $backupDirectory ?? storage_path('app/private/backups');

        if (! File::isDirectory($targetDirectory)) {
            return 0;
        }

        $files = collect(File::files($targetDirectory))
            ->filter(fn (\SplFileInfo $file): bool => $file->getExtension() === 'sqlite')
            ->sortByDesc(fn (\SplFileInfo $file): string => $file->getFilename())
            ->values();

        if ($files->count() <= $keepLatest) {
            return 0;
        }

        $deleted = 0;

        foreach ($files->slice($keepLatest) as $oldFile) {
            if (File::delete($oldFile->getPathname())) {
                $deleted++;
            }
        }

        return $deleted;
    }

    protected function defaultMigrationPath(): string
    {
        return database_path('migrations');
    }
}
