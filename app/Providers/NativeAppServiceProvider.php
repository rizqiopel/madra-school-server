<?php

namespace App\Providers;

use App\Events\OpenMainWindowRequested;
use App\Services\DatabaseBackupService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Native\Desktop\Contracts\ProvidesPhpIni;
use Native\Desktop\Facades\Menu;
use Native\Desktop\Facades\MenuBar;
use Native\Desktop\Facades\Window;

class NativeAppServiceProvider implements ProvidesPhpIni
{
    /**
     * Executed once the native application has been booted.
     * Use this method to open windows, register global shortcuts, etc.
     */
    public function boot(): void
    {
        $this->runStartupMigrations();

        Event::listen(OpenMainWindowRequested::class, function (): void {
            self::openMainWindow();
        });

        self::openMainWindow();
        $this->registerSystemTray();
    }

    /**
     * Open or focus the primary desktop admin window.
     */
    public static function openMainWindow(): void
    {
        Window::open('main')
            ->title(config('app.name', 'MADRA School Server'))
            ->width(1280)
            ->height(800)
            ->minWidth(1024)
            ->minHeight(680)
            ->rememberState();
    }

    /**
     * Automatically back up the SQLite database before applying pending migrations.
     */
    public function runStartupMigrations(?DatabaseBackupService $backupService = null): bool
    {
        $backupService ??= app(DatabaseBackupService::class);

        try {
            if (! $backupService->hasPendingMigrations()) {
                return false;
            }

            $backupPath = $backupService->backup('pre-migrate');

            if ($backupPath !== null) {
                Log::info('Auto-backup SQLite sebelum migrasi selesai.', ['path' => $backupPath]);
            }

            Artisan::call('migrate', ['--force' => true]);
            Log::info('Auto-migrate startup selesai.');

            return true;
        } catch (\Throwable $e) {
            Log::error('Gagal menjalankan auto-migrate saat startup.', [
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Register the System Tray (MenuBar) so the school server stays alive in the background.
     */
    protected function registerSystemTray(): void
    {
        MenuBar::create()
            ->onlyShowContextMenu()
            ->showDockIcon()
            ->tooltip('MADRA School Server — Aktif')
            ->withContextMenu(
                Menu::make(
                    Menu::label('MADRA School Server — Aktif')->disabled(),
                    Menu::separator(),
                    Menu::label('Buka Dashboard Admin')->event(OpenMainWindowRequested::class),
                    Menu::separator(),
                    Menu::quit('Keluar Aplikasi'),
                )
            );
    }

    /**
     * Return an array of php.ini directives to be set.
     *
     * @return array<string, string>
     */
    public function phpIni(): array
    {
        return [
            'memory_limit' => '512M',
            'upload_max_filesize' => '50M',
            'post_max_size' => '55M',
            'max_execution_time' => '120',
            'date.timezone' => (string) config('app.timezone', 'Asia/Jakarta'),
        ];
    }
}
