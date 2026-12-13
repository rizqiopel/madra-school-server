<?php

namespace App\Services;

use App\Models\SchoolProfile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use RuntimeException;
use SplFileInfo;
use ZipArchive;

class BackupRestoreService
{
    private const SQLITE_HEADER = "SQLite format 3\0";

    public function __construct(
        private readonly DatabaseBackupService $databaseBackup,
    ) {}

    public function backupDirectory(): string
    {
        $dir = storage_path('app/private/backups');
        File::ensureDirectoryExists($dir);

        return $dir;
    }

    /**
     * Create a consistent ZIP backup containing database.sqlite, uploads/, and manifest.json.
     *
     * @return array{filename: string, path: string, size: int, created_at: string}
     */
    public function createArchive(
        string $reason = 'manual',
        ?string $connectionName = null,
        ?string $targetDirectory = null,
    ): array {
        $connectionName ??= (string) config('database.default', 'sqlite');
        $databasePath = $this->resolveSqlitePath($connectionName);

        if ($databasePath === null) {
            throw new RuntimeException('Backup penuh hanya didukung untuk database SQLite berbasis file.');
        }

        $backupDir = $targetDirectory ?? $this->backupDirectory();
        File::ensureDirectoryExists($backupDir);

        DB::connection($connectionName)->statement('PRAGMA wal_checkpoint(TRUNCATE)');

        $safeReason = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $reason) ?: 'manual';
        $timestamp = now()->format('Ymd_His');
        $filename = "madra-backup-{$safeReason}-{$timestamp}.zip";
        $archivePath = rtrim($backupDir, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$filename;

        $zip = new ZipArchive;
        if ($zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Gagal membuat file arsip backup di [{$archivePath}].");
        }

        $zip->addFile($databasePath, 'database.sqlite');

        $uploadRoots = [
            'uploads/public' => storage_path('app/public/uploads'),
            'uploads/private' => storage_path('app/private/uploads'),
        ];

        $uploadCount = 0;
        foreach ($uploadRoots as $zipPrefix => $diskDir) {
            if (! File::isDirectory($diskDir)) {
                continue;
            }

            foreach (File::allFiles($diskDir) as $file) {
                $relativePath = str_replace('\\', '/', $file->getRelativePathname());
                $zip->addFile($file->getPathname(), "{$zipPrefix}/{$relativePath}");
                $uploadCount++;
            }
        }

        $school = null;
        try {
            $school = SchoolProfile::current();
        } catch (\Throwable) {
            // Optional if table is not present in minimal test setups.
        }

        $manifest = [
            'app' => config('app.name', 'MADRA School Server'),
            'version' => config('nativephp.version', '0.1.0'),
            'reason' => $safeReason,
            'created_at' => now()->toIso8601String(),
            'school_name' => $school?->nama_sekolah,
            'npsn' => $school?->npsn,
            'uploads_count' => $uploadCount,
        ];

        $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}');
        $zip->close();

        return [
            'filename' => $filename,
            'path' => $archivePath,
            'size' => File::size($archivePath),
            'created_at' => now()->toIso8601String(),
        ];
    }

    /**
     * List stored backup archives (.zip and .sqlite) sorted newest first.
     *
     * @return list<array{filename: string, size: int, size_human: string, modified_at: string, type: string}>
     */
    public function listArchives(?string $directory = null): array
    {
        $dir = $directory ?? $this->backupDirectory();

        if (! File::isDirectory($dir)) {
            return [];
        }

        return array_values(collect(File::files($dir))
            ->filter(fn (SplFileInfo $file): bool => in_array(strtolower($file->getExtension()), ['zip', 'sqlite'], true))
            ->sortByDesc(fn (SplFileInfo $file): int => $file->getMTime())
            ->values()
            ->map(function (SplFileInfo $file): array {
                $bytes = (int) $file->getSize();

                return [
                    'filename' => $file->getFilename(),
                    'size' => $bytes,
                    'size_human' => $this->formatBytes($bytes),
                    'modified_at' => date('Y-m-d H:i:s', $file->getMTime()),
                    'type' => strtolower($file->getExtension()),
                ];
            })
            ->all());
    }

    public function resolveStoredBackupPath(string $filename, ?string $directory = null): ?string
    {
        $safeName = basename($filename);
        if ($safeName !== $filename || $safeName === '') {
            return null;
        }

        $path = rtrim($directory ?? $this->backupDirectory(), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$safeName;

        return File::exists($path) ? $path : null;
    }

    public function deleteArchive(string $filename, ?string $directory = null): bool
    {
        $path = $this->resolveStoredBackupPath($filename, $directory);

        if ($path === null) {
            return false;
        }

        return File::delete($path);
    }

    /**
     * Validate that the uploaded/selected file is either a valid SQLite file or a ZIP containing a valid database.sqlite.
     *
     * @return 'zip'|'sqlite'
     */
    public function validateBackupFile(string $filePath): string
    {
        if (! File::exists($filePath) || File::size($filePath) < 16) {
            throw new InvalidArgumentException('File backup tidak ditemukan atau kosong.');
        }

        $header = file_get_contents($filePath, false, null, 0, 16);
        if ($header === self::SQLITE_HEADER) {
            return 'sqlite';
        }

        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            throw new InvalidArgumentException('File backup tidak valid. Gunakan file .zip hasil backup MADRA atau file .sqlite yang valid.');
        }

        $entryStream = $zip->getStream('database.sqlite');
        if ($entryStream === false) {
            $zip->close();

            throw new InvalidArgumentException('Arsip .zip tidak berisi file database.sqlite.');
        }

        $entryHeader = fread($entryStream, 16);
        fclose($entryStream);
        $zip->close();

        if ($entryHeader !== self::SQLITE_HEADER) {
            throw new InvalidArgumentException('File database.sqlite di dalam arsip rusak atau bukan database SQLite valid.');
        }

        return 'zip';
    }

    /**
     * Safely restore database.sqlite (and uploads/ if ZIP) after creating a pre-restore safety backup.
     *
     * @return array{safety_backup: string|null, uploads_restored: int}
     */
    public function restoreFromArchive(
        string $sourcePath,
        ?string $connectionName = null,
        ?string $backupDirectory = null,
        bool $runMigrations = true,
    ): array {
        $type = $this->validateBackupFile($sourcePath);
        $connectionName ??= (string) config('database.default', 'sqlite');
        $databasePath = $this->resolveSqlitePath($connectionName);

        if ($databasePath === null) {
            throw new RuntimeException('Restore hanya didukung untuk database SQLite berbasis file.');
        }

        $safetyBackup = $this->databaseBackup->backup('pre-restore', $connectionName, $backupDirectory);

        $tempExtractDir = storage_path('framework/cache/restore-'.uniqid());
        File::ensureDirectoryExists($tempExtractDir);

        $uploadsRestored = 0;

        try {
            if ($type === 'zip') {
                $zip = new ZipArchive;
                if ($zip->open($sourcePath) !== true) {
                    throw new RuntimeException('Gagal membuka file arsip .zip untuk restore.');
                }

                $zip->extractTo($tempExtractDir);
                $zip->close();

                $restoredDbSource = $tempExtractDir.DIRECTORY_SEPARATOR.'database.sqlite';
            } else {
                $restoredDbSource = $sourcePath;
            }

            // Release PDO handles so Windows does not lock the SQLite file.
            DB::purge($connectionName);
            gc_collect_cycles();

            foreach ([$databasePath.'-wal', $databasePath.'-shm'] as $walFile) {
                if (File::exists($walFile)) {
                    @File::delete($walFile);
                }
            }

            if (! File::copy($restoredDbSource, $databasePath)) {
                throw new RuntimeException('Gagal menimpa file database SQLite aktif.');
            }

            if ($type === 'zip') {
                $uploadsRestored = $this->restoreUploadsDirectory($tempExtractDir);
            }

            DB::reconnect($connectionName);
            DB::connection($connectionName)->unprepared(
                'PRAGMA journal_mode = WAL; PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000; PRAGMA synchronous = NORMAL;'
            );

            if ($runMigrations) {
                Artisan::call('migrate', ['--force' => true]);
            }

            return [
                'safety_backup' => $safetyBackup,
                'uploads_restored' => $uploadsRestored,
            ];
        } finally {
            File::deleteDirectory($tempExtractDir);
        }
    }

    protected function restoreUploadsDirectory(string $extractedRoot): int
    {
        $mapping = [
            $extractedRoot.DIRECTORY_SEPARATOR.'uploads'.DIRECTORY_SEPARATOR.'public' => storage_path('app/public/uploads'),
            $extractedRoot.DIRECTORY_SEPARATOR.'uploads'.DIRECTORY_SEPARATOR.'private' => storage_path('app/private/uploads'),
        ];

        $count = 0;
        foreach ($mapping as $src => $dest) {
            if (! File::isDirectory($src)) {
                continue;
            }

            File::ensureDirectoryExists($dest);
            foreach (File::allFiles($src) as $file) {
                $targetPath = $dest.DIRECTORY_SEPARATOR.$file->getRelativePathname();
                File::ensureDirectoryExists(dirname($targetPath));
                File::copy($file->getPathname(), $targetPath);
                $count++;
            }
        }

        return $count;
    }

    protected function resolveSqlitePath(string $connectionName): ?string
    {
        $driver = config("database.connections.{$connectionName}.driver");
        $databasePath = config("database.connections.{$connectionName}.database");

        if ($driver !== 'sqlite' || ! is_string($databasePath) || $databasePath === '' || $databasePath === ':memory:') {
            return null;
        }

        return File::exists($databasePath) ? $databasePath : null;
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return "{$bytes} B";
        }

        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return number_format($bytes / 1048576, 2).' MB';
    }
}
