<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AuditService;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Native\Desktop\Http\Middleware\PreventRegularBrowserAccess;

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
        $this->allowLanServerBrowserAccess();
        $this->registerAuditListeners();
    }

    /**
     * Allow regular browsers and mobile devices on the school Wi-Fi LAN to access
     * the FrankenPHP sidecar process while keeping NativePHP's internal server locked down.
     */
    protected function allowLanServerBrowserAccess(): void
    {
        $raw = $_SERVER['MADRA_LAN_SERVER'] ?? $_ENV['MADRA_LAN_SERVER'] ?? getenv('MADRA_LAN_SERVER');

        if (! filter_var($raw, FILTER_VALIDATE_BOOL)) {
            return;
        }

        $this->app->bind(PreventRegularBrowserAccess::class, static fn (): PreventRegularBrowserAccess => new class extends PreventRegularBrowserAccess
        {
            public function handle(Request $request, Closure $next): mixed
            {
                return $next($request);
            }
        });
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

    protected function registerAuditListeners(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            $user = $event->user;

            if (! $user instanceof User) {
                return;
            }

            try {
                if (Schema::hasColumn('users', 'last_login_at')) {
                    $user->forceFill(['last_login_at' => now()])->saveQuietly();
                }

                if (Schema::hasTable('audit_logs')) {
                    app(AuditService::class)->record(
                        action: 'login',
                        module: 'auth',
                        entity: $user,
                        actor: $user,
                    );
                }
            } catch (\Throwable) {
                // Never break authentication if audit table is unavailable.
            }
        });
    }
}
