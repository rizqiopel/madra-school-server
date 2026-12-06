<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Role;
use App\Models\SchoolProfile;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SetupWizardTest extends TestCase
{
    use RefreshDatabase;

    protected bool $withDefaultSchoolProfile = false;

    public function test_unconfigured_app_redirects_to_setup_wizard(): void
    {
        $this->get('/')->assertRedirect(route('setup.index'));
        $this->get('/login')->assertRedirect(route('setup.index'));
        $this->get(route('setup.index'))->assertOk();
    }

    public function test_setup_wizard_creates_school_profile_admin_roles_and_logs_in(): void
    {
        $response = $this->post(route('setup.store'), [
            'nama_sekolah' => 'SMA Negeri 1 Nusantara',
            'npsn' => '20100001',
            'jenjang' => 'SMA',
            'akreditasi' => 'A',
            'alamat' => 'Jl. Pendidikan No. 1',
            'telepon' => '0215551234',
            'timezone' => 'Asia/Makassar',
            'admin_name' => 'Operator Utama',
            'admin_username' => 'Admin_Utama',
            'admin_email' => 'admin@sman1.sch.id',
            'admin_password' => 'rahasia123',
            'admin_password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $school = SchoolProfile::current();
        $this->assertNotNull($school);
        $this->assertSame('SMA Negeri 1 Nusantara', $school->nama_sekolah);
        $this->assertSame('Asia/Makassar', $school->timezone);

        $admin = User::query()->where('username', 'admin_utama')->first();
        $this->assertNotNull($admin);
        $this->assertSame(UserRole::SuperAdmin, $admin->role);
        $this->assertTrue($admin->is_active);

        $this->assertSame('3001', SystemSetting::getValue('lan_port'));
        $this->assertSame(8, Role::query()->count());
    }

    public function test_setup_wizard_redirects_away_once_school_is_configured(): void
    {
        SchoolProfile::query()->create([
            'nama_sekolah' => 'SMPN 2 Nusantara',
            'npsn' => '20100002',
            'jenjang' => 'SMP',
            'timezone' => 'Asia/Jakarta',
        ]);

        $this->get(route('setup.index'))->assertRedirect(route('login'));

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('setup.index'))->assertRedirect(route('dashboard'));
    }
}
