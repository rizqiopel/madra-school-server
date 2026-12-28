<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use App\Models\User;
use App\Providers\AppServiceProvider;
use App\Services\LanServerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;
use Native\Desktop\Http\Middleware\PreventRegularBrowserAccess;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ServerPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_server_panel_with_qr_code(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('system.server.index'));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('system/server')
            ->has('server.ip')
            ->where('server.port', LanServerService::DEFAULT_PORT)
            ->where('server.qr_svg', fn (string $qr): bool => str_starts_with($qr, 'data:image/svg+xml;base64,'))
        );
    }

    public function test_non_admin_cannot_access_server_panel(): void
    {
        $guru = User::factory()->guru()->create();
        $siswa = User::factory()->siswa()->create();

        $this->actingAs($guru)->get(route('system.server.index'))->assertForbidden();
        $this->actingAs($siswa)->post(route('system.server.start'))->assertForbidden();
        $this->actingAs($siswa)->patch(route('system.server.port'), ['port' => 3005])->assertForbidden();
    }

    public function test_admin_can_update_lan_port_and_invalid_ports_are_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('system.server.port'), ['port' => 3080])
            ->assertRedirect(route('system.server.index'));

        $this->assertSame('3080', SystemSetting::getValue('lan_port'));

        $this->actingAs($admin)
            ->patch(route('system.server.port'), ['port' => 80])
            ->assertSessionHasErrors('port');
    }

    public function test_start_server_returns_friendly_error_when_binary_is_missing(): void
    {
        $admin = User::factory()->admin()->create();

        $this->partialMock(LanServerService::class, function ($mock): void {
            $mock->shouldReceive('isRunning')->andReturnFalse();
            $mock->shouldReceive('hasBinary')->andReturnFalse();
        });

        $response = $this->actingAs($admin)->post(route('system.server.start'));

        $response->assertRedirect(route('system.server.index'));
        $response->assertSessionHas('error');
    }

    public function test_lan_server_process_bypasses_nativephp_regular_browser_block(): void
    {
        config([
            'nativephp-internal.running' => true,
            'nativephp-internal.secret' => 'test-secret',
        ]);

        $middleware = app(PreventRegularBrowserAccess::class);
        $request = Request::create('/');

        try {
            $middleware->handle($request, fn () => response('ok'));
            $this->fail('Expected PreventRegularBrowserAccess to abort with 403 outside LAN server mode.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        $_SERVER['MADRA_LAN_SERVER'] = '1';

        try {
            $provider = new AppServiceProvider($this->app);
            $provider->boot();

            $lanMiddleware = app(PreventRegularBrowserAccess::class);
            $response = $lanMiddleware->handle($request, fn () => response('ok'));

            $this->assertSame(200, $response->getStatusCode());
            $this->assertSame('ok', $response->getContent());
        } finally {
            unset($_SERVER['MADRA_LAN_SERVER']);
        }
    }

    public function test_runtime_php_ini_uses_dynamic_extension_directory_without_hardcoded_build_path(): void
    {
        $fakeExtDir = storage_path('framework/testing-fake-ext');
        File::ensureDirectoryExists($fakeExtDir);
        File::put($fakeExtDir.DIRECTORY_SEPARATOR.'php_pdo_sqlite.dll', '');
        File::put($fakeExtDir.DIRECTORY_SEPARATOR.'php_zip.dll', '');

        try {
            $service = app(LanServerService::class);
            $iniDir = $service->ensureRuntimePhpIni($fakeExtDir);

            $this->assertNotNull($iniDir);
            $iniFile = $iniDir.DIRECTORY_SEPARATOR.'php.ini';
            $this->assertFileExists($iniFile);

            $content = File::get($iniFile);
            $this->assertStringContainsString('extension_dir = "'.$fakeExtDir.'"', $content);
            $this->assertStringContainsString('extension=pdo_sqlite', $content);
            $this->assertStringContainsString('extension=zip', $content);
            $this->assertStringNotContainsString('extension=intl', $content);
        } finally {
            File::deleteDirectory($fakeExtDir);
        }
    }
}
