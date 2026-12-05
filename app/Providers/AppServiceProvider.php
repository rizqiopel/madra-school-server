<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureSqlite();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(8)
            : null,
        );
    }

    /**
     * Enforce SQLite WAL mode and concurrency pragmas on every SQLite connection.
     */
    protected function configureSqlite(): void
    {
        if (config('database.default') !== 'sqlite') {
            return;
        }

        try {
            $connection = DB::connection('sqlite');

            if ($connection->getDriverName() !== 'sqlite') {
                return;
            }

            $connection->unprepared(
                'PRAGMA journal_mode = WAL; PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000; PRAGMA synchronous = NORMAL;'
            );
        } catch (\Throwable) {
            // Database file may not exist yet during initial setup commands.
        }
    }
}
