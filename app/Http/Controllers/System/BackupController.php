<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Services\BackupRestoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Native\Desktop\Dialog;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function __construct(
        private readonly BackupRestoreService $backupService,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('system/backups', [
            'backups' => $this->backupService->listArchives(),
            'backupDirectory' => $this->backupService->backupDirectory(),
            'isNativeDesktop' => (bool) config('nativephp-internal.running', false),
            'status' => $request->session()->get('status'),
            'error' => $request->session()->get('error'),
        ]);
    }

    public function store(): RedirectResponse
    {
        try {
            $archive = $this->backupService->createArchive('manual');

            return redirect()
                ->route('system.backups.index')
                ->with('status', "Backup berhasil dibuat: {$archive['filename']}");
        } catch (\Throwable $e) {
            return redirect()
                ->route('system.backups.index')
                ->with('error', 'Gagal membuat backup: '.$e->getMessage());
        }
    }

    public function exportNative(): RedirectResponse
    {
        if (! config('nativephp-internal.running', false)) {
            return redirect()
                ->route('system.backups.index')
                ->with('error', 'Dialog folder native hanya tersedia saat aplikasi dijalankan di desktop NativePHP.');
        }

        $folder = Dialog::new()
            ->title('Pilih Folder Tujuan Backup MADRA')
            ->button('Simpan di Sini')
            ->folders()
            ->open();

        if (! is_string($folder) || $folder === '') {
            return redirect()->route('system.backups.index');
        }

        try {
            $archive = $this->backupService->createArchive('export', targetDirectory: $folder);

            return redirect()
                ->route('system.backups.index')
                ->with('status', "Backup berhasil disimpan ke {$archive['path']}");
        } catch (\Throwable $e) {
            return redirect()
                ->route('system.backups.index')
                ->with('error', 'Gagal menyimpan backup: '.$e->getMessage());
        }
    }

    public function download(string $filename): BinaryFileResponse
    {
        $path = $this->backupService->resolveStoredBackupPath($filename);

        if ($path === null) {
            abort(404, 'File backup tidak ditemukan.');
        }

        return response()->download($path, basename($path));
    }

    public function destroy(string $filename): RedirectResponse
    {
        if (! $this->backupService->deleteArchive($filename)) {
            return redirect()
                ->route('system.backups.index')
                ->with('error', 'File backup tidak ditemukan.');
        }

        return redirect()
            ->route('system.backups.index')
            ->with('status', "File backup {$filename} berhasil dihapus.");
    }

    public function restore(Request $request): RedirectResponse
    {
        $request->validate([
            'backup_file' => ['required', 'file', 'max:204800'],
        ], [
            'backup_file.required' => 'Pilih file backup (.zip atau .sqlite) terlebih dahulu.',
        ]);

        try {
            $uploaded = $request->file('backup_file');
            $this->backupService->restoreFromArchive($uploaded->getRealPath());

            return redirect()
                ->route('system.backups.index')
                ->with('status', 'Database berhasil dipulihkan (safety backup otomatis telah disimpan sebelum restore).');
        } catch (\Throwable $e) {
            return redirect()
                ->route('system.backups.index')
                ->with('error', 'Gagal memulihkan database: '.$e->getMessage());
        }
    }

    public function importNative(): RedirectResponse
    {
        if (! config('nativephp-internal.running', false)) {
            return redirect()
                ->route('system.backups.index')
                ->with('error', 'Dialog file native hanya tersedia saat aplikasi dijalankan di desktop NativePHP.');
        }

        $file = Dialog::new()
            ->title('Pilih File Backup MADRA (.zip / .sqlite)')
            ->button('Restore File Ini')
            ->files()
            ->filter('Backup MADRA', ['zip', 'sqlite'])
            ->open();

        if (! is_string($file) || $file === '') {
            return redirect()->route('system.backups.index');
        }

        try {
            $this->backupService->restoreFromArchive($file);

            return redirect()
                ->route('system.backups.index')
                ->with('status', 'Database berhasil dipulihkan dari '.basename($file).'.');
        } catch (\Throwable $e) {
            return redirect()
                ->route('system.backups.index')
                ->with('error', 'Gagal memulihkan database: '.$e->getMessage());
        }
    }
}
