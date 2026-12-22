<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AppUpdateService;
use App\Services\XlsxSheetReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class AppUpdateAndExcelFallbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_xlsx_zip_xml_fallback_reads_multi_sheet_workbook_accurately(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'madra_xlsx_').'.xlsx';

        $writer = new Writer;
        $writer->openToFile($path);

        $writer->getCurrentSheet()->setName('Kelas 7A');
        $writer->addRow(Row::fromValues(['NISN', 'Nama Lengkap', 'Jenis Kelamin']));
        $writer->addRow(Row::fromValues(['0011223344', 'Ahmad Fauzi', 'L']));
        $writer->addRow(Row::fromValues(['0011223345', '', 'P']));

        $secondSheet = $writer->addNewSheetAndMakeItCurrent();
        $secondSheet->setName('Kelas 7B');
        $writer->addRow(Row::fromValues(['NISN', 'Nama Lengkap', 'Jenis Kelamin']));
        $writer->addRow(Row::fromValues(['0011223346', 'Siti Aminah', 'P']));

        $writer->close();

        try {
            $reader = new XlsxSheetReader;
            $sheets = $reader->readSheets($path, forceFallback: true);

            $this->assertCount(2, $sheets);
            $this->assertSame('Kelas 7A', $sheets[0]['name']);
            $this->assertSame(['NISN', 'Nama Lengkap', 'Jenis Kelamin'], $sheets[0]['rows'][0]);
            $this->assertSame(['0011223344', 'Ahmad Fauzi', 'L'], $sheets[0]['rows'][1]);
            $this->assertSame(['0011223345', '', 'P'], $sheets[0]['rows'][2]);

            $this->assertSame('Kelas 7B', $sheets[1]['name']);
            $this->assertSame(['0011223346', 'Siti Aminah', 'P'], $sheets[1]['rows'][1]);
        } finally {
            @unlink($path);
        }
    }

    public function test_update_check_detects_newer_release(): void
    {
        Cache::forget(AppUpdateService::CACHE_KEY);
        config(['nativephp.release_tag' => 'v0.1.0-beta.1']);

        $admin = User::factory()->admin()->create();

        Http::fake([
            'api.github.com/*' => Http::response([
                [
                    'tag_name' => 'v0.1.0-beta.2',
                    'name' => 'MADRA School Server v0.1.0-beta.2',
                    'html_url' => 'https://github.com/rizqiopel/madra-school-server/releases/tag/v0.1.0-beta.2',
                    'published_at' => '2026-12-15T08:00:00Z',
                    'draft' => false,
                ],
            ], 200),
        ]);

        $this->actingAs($admin)
            ->getJson(route('system.update-check', ['force' => 1]))
            ->assertOk()
            ->assertJson([
                'status' => 'update_available',
                'has_update' => true,
                'current_version' => '0.1.0-beta.1',
                'latest_version' => '0.1.0-beta.2',
            ]);
    }

    public function test_update_check_handles_offline_gracefully(): void
    {
        Cache::forget(AppUpdateService::CACHE_KEY);
        config(['nativephp.release_tag' => 'v0.1.0-beta.1']);

        $admin = User::factory()->admin()->create();

        Http::fake([
            'api.github.com/*' => Http::response(null, 503),
        ]);

        $this->actingAs($admin)
            ->getJson(route('system.update-check', ['force' => 1]))
            ->assertOk()
            ->assertJson([
                'status' => 'offline',
                'has_update' => false,
                'current_version' => '0.1.0-beta.1',
            ]);
    }

    public function test_stable_release_ignores_prereleases(): void
    {
        Cache::forget(AppUpdateService::CACHE_KEY);
        config(['nativephp.release_tag' => 'v0.1.0']);

        $admin = User::factory()->admin()->create();

        Http::fake([
            'api.github.com/*' => Http::response([
                [
                    'tag_name' => 'v0.2.0-beta.1',
                    'name' => 'MADRA School Server v0.2.0-beta.1',
                    'html_url' => 'https://github.com/rizqiopel/madra-school-server/releases/tag/v0.2.0-beta.1',
                    'published_at' => '2026-12-25T08:00:00Z',
                    'draft' => false,
                    'prerelease' => true,
                ],
                [
                    'tag_name' => 'v0.1.0',
                    'name' => 'MADRA School Server v0.1.0',
                    'html_url' => 'https://github.com/rizqiopel/madra-school-server/releases/tag/v0.1.0',
                    'published_at' => '2026-12-22T08:00:00Z',
                    'draft' => false,
                    'prerelease' => false,
                ],
            ], 200),
        ]);

        $this->actingAs($admin)
            ->getJson(route('system.update-check', ['force' => 1]))
            ->assertOk()
            ->assertJson([
                'status' => 'up_to_date',
                'has_update' => false,
                'current_version' => '0.1.0',
                'latest_version' => '0.1.0',
            ]);
    }

    public function test_beta_release_detects_stable_upgrade(): void
    {
        Cache::forget(AppUpdateService::CACHE_KEY);
        config(['nativephp.release_tag' => 'v0.1.0-beta.4']);

        $admin = User::factory()->admin()->create();

        Http::fake([
            'api.github.com/*' => Http::response([
                [
                    'tag_name' => 'v0.1.0',
                    'name' => 'MADRA School Server v0.1.0',
                    'html_url' => 'https://github.com/rizqiopel/madra-school-server/releases/tag/v0.1.0',
                    'published_at' => '2026-12-22T08:00:00Z',
                    'draft' => false,
                    'prerelease' => false,
                ],
                [
                    'tag_name' => 'v0.1.0-beta.4',
                    'name' => 'MADRA School Server v0.1.0-beta.4',
                    'html_url' => 'https://github.com/rizqiopel/madra-school-server/releases/tag/v0.1.0-beta.4',
                    'published_at' => '2026-12-20T08:00:00Z',
                    'draft' => false,
                    'prerelease' => true,
                ],
            ], 200),
        ]);

        $this->actingAs($admin)
            ->getJson(route('system.update-check', ['force' => 1]))
            ->assertOk()
            ->assertJson([
                'status' => 'update_available',
                'has_update' => true,
                'current_version' => '0.1.0-beta.4',
                'latest_version' => '0.1.0',
            ]);
    }

    public function test_non_admin_cannot_access_update_check_endpoint(): void
    {
        $siswa = User::factory()->siswa()->create();
        $guru = User::factory()->guru()->create();

        $this->actingAs($siswa)->getJson(route('system.update-check'))->assertForbidden();
        $this->actingAs($guru)->getJson(route('system.update-check'))->assertForbidden();
    }
}
