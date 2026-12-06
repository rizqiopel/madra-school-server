<?php

namespace Tests\Feature\Master;

use App\Models\SchoolProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class InstitutionProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_madrasah_identity_with_12_digit_nsm_and_logo(): void
    {
        $admin = User::factory()->admin()->create();
        $logo = UploadedFile::fake()->image('logo.png', 128, 128);

        $this->actingAs($admin)
            ->post(route('master.institution.update'), [
                'nama_sekolah' => 'MTs Negeri 1 Contoh',
                'nsm' => '121235040001',
                'npsn' => '20581234',
                'jenjang' => 'MTs',
                'akreditasi' => 'A',
                'status_madrasah' => 'Negeri',
                'nama_kepala_madrasah' => 'Drs. H. Ahmad Fauzi',
                'alamat' => 'Jl. Madrasah No. 10',
                'desa' => 'Sukamaju',
                'kecamatan' => 'Rejotangan',
                'kabupaten' => 'Tulungagung',
                'provinsi' => 'Jawa Timur',
                'kode_pos' => '66293',
                'telepon' => '0355123456',
                'email' => 'info@mtsn1.sch.id',
                'timezone' => 'Asia/Jakarta',
                'logo' => $logo,
            ])
            ->assertRedirect(route('master.institution.edit'));

        $school = SchoolProfile::current();
        $this->assertNotNull($school);
        $this->assertSame('121235040001', $school->nsm);
        $this->assertSame('Negeri', $school->status_madrasah);
        $this->assertSame('Drs. H. Ahmad Fauzi', $school->nama_kepala_madrasah);
        $this->assertNotNull($school->logo_path);

        $logoFullPath = storage_path('app/public/'.$school->logo_path);
        $this->assertFileExists($logoFullPath);

        $this->get(route('institution.logo'))->assertOk();

        @File::delete($logoFullPath);
    }

    public function test_nsm_must_be_12_digits_when_provided(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('master.institution.update'), [
                'nama_sekolah' => 'MTs Contoh',
                'nsm' => '12345',
                'npsn' => '20581234',
                'jenjang' => 'MTs',
                'status_madrasah' => 'Swasta',
                'timezone' => 'Asia/Jakarta',
            ])
            ->assertSessionHasErrors('nsm');
    }
}
