<?php

namespace Tests\Feature\Master;

use App\Models\AcademicPeriod;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicPeriodAndSubjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_staf_tu_can_manage_academic_periods_with_single_active_rule(): void
    {
        $admin = User::factory()->admin()->create();
        $stafTu = User::factory()->stafTu()->create();

        $this->actingAs($admin)
            ->post(route('master.academic-periods.store'), [
                'tahun_ajaran' => '2026/2027',
                'semester' => 'Ganjil',
                'tanggal_mulai' => '2026-07-13',
                'tanggal_selesai' => '2026-12-19',
            ])
            ->assertRedirect(route('master.academic-periods.index'));

        $first = AcademicPeriod::query()->firstOrFail();
        $this->assertTrue($first->is_active);

        $this->actingAs($stafTu)
            ->post(route('master.academic-periods.store'), [
                'tahun_ajaran' => '2026/2027',
                'semester' => 'Genap',
                'tanggal_mulai' => '2027-01-04',
                'tanggal_selesai' => '2027-06-19',
            ])
            ->assertRedirect(route('master.academic-periods.index'));

        $second = AcademicPeriod::query()->where('semester', 'Genap')->firstOrFail();
        $this->assertFalse($second->is_active);

        $this->actingAs($admin)
            ->post(route('master.academic-periods.activate', $second))
            ->assertRedirect(route('master.academic-periods.index'));

        $this->assertFalse($first->refresh()->is_active);
        $this->assertTrue($second->refresh()->is_active);
    }

    public function test_admin_can_crud_subjects_and_non_privileged_roles_are_forbidden(): void
    {
        $admin = User::factory()->admin()->create();
        $siswa = User::factory()->siswa()->create();

        $this->actingAs($siswa)->get(route('master.subjects.index'))->assertForbidden();

        $this->actingAs($admin)
            ->post(route('master.subjects.store'), [
                'kode' => 'mtk',
                'nama' => 'Matematika',
                'kelompok' => 'Wajib',
                'kkm' => 75,
            ])
            ->assertRedirect(route('master.subjects.index'));

        $subject = Subject::query()->firstOrFail();
        $this->assertSame('MTK', $subject->kode);

        $this->actingAs($admin)
            ->put(route('master.subjects.update', $subject), [
                'kode' => 'MTK-01',
                'nama' => 'Matematika Wajib',
                'kelompok' => 'Wajib',
                'kkm' => 80,
            ])
            ->assertRedirect(route('master.subjects.index'));

        $this->assertSame(80, $subject->refresh()->kkm);

        $this->actingAs($admin)
            ->delete(route('master.subjects.destroy', $subject))
            ->assertRedirect(route('master.subjects.index'));

        $this->assertDatabaseMissing('subjects', ['id' => $subject->id]);
    }
}
