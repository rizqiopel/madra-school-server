<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AcademicPeriod;
use App\Models\Role;
use App\Models\SchoolProfile;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SetupWizardTest extends TestCase
{
    use RefreshDatabase;

    protected bool $withDefaultSchoolProfile = false;

    public function test_unconfigured_app_shows_landing_and_redirects_protected_routes_to_setup(): void
    {
        $this->get('/')->assertOk();
        $this->get('/login')->assertRedirect(route('setup.index'));
        $this->get(route('setup.index'))->assertOk();
    }

    public function test_setup_wizard_creates_school_profile_admin_roles_and_logs_in(): void
    {
        $response = $this->post(route('setup.store'), [
            'nama_sekolah' => 'MA Negeri 1 Nusantara',
            'npsn' => '20100001',
            'jenjang' => 'MA',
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
        $this->assertSame('MA Negeri 1 Nusantara', $school->nama_sekolah);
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

    public function test_configured_home_shows_portal_login_for_guest_and_redirects_authenticated_to_dashboard(): void
    {
        SchoolProfile::query()->create([
            'nama_sekolah' => 'MA Al-Hikmah Nusantara',
            'nsm' => '131232010001',
            'npsn' => '20100003',
            'jenjang' => 'MA',
            'akreditasi' => 'A',
            'status_madrasah' => 'Swasta',
            'nama_kepala_madrasah' => 'H. Ahmad Fauzi, M.Pd',
            'alamat' => 'Jl. Madrasah No. 10',
            'kecamatan' => 'Cibinong',
            'kabupaten' => 'Kab. Bogor',
            'telepon' => '0218765432',
            'email' => 'info@maalhikmah.sch.id',
            'timezone' => 'Asia/Jakarta',
        ]);

        AcademicPeriod::query()->create([
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-19',
            'is_active' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('welcome')
                ->where('school.nama_sekolah', 'MA Al-Hikmah Nusantara')
                ->where('school.akreditasi', 'A')
                ->where('school.telepon', '0218765432')
                ->where('school.email', 'info@maalhikmah.sch.id')
                ->where('school.alamat_lengkap', 'Jl. Madrasah No. 10, Kec. Cibinong, Kab. Bogor')
                ->where('activePeriod.tahun_ajaran', '2026/2027')
                ->where('activePeriod.semester', 'Ganjil')
            );

        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/login')
                ->where('school.nama_sekolah', 'MA Al-Hikmah Nusantara')
            );

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }
}
