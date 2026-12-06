<?php

namespace Tests\Feature\Master;

use App\Models\AcademicPeriod;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_age_and_service_duration_are_computed_and_assignments_can_be_managed(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $period = AcademicPeriod::factory()->active()->create();

        $teacher = Teacher::factory()->create([
            'tanggal_lahir' => now()->subYears(35)->subMonths(2)->format('Y-m-d'),
            'tanggal_mulai_tugas' => now()->subYears(5)->subMonths(4)->format('Y-m-d'),
            'jabatan' => 'Guru Matematika',
            'jenis_kepegawaian' => 'GTY',
        ]);

        $this->assertSame(35, $teacher->ageYears());
        $this->assertSame('35 tahun 2 bulan', $teacher->ageLabel());
        $this->assertSame('5 tahun 4 bulan', $teacher->serviceDurationLabel());

        $this->actingAs($admin)
            ->post(route('master.teachers.assignments.store', $teacher), [
                'position' => 'Wali Kelas VII-A',
                'assignment_type' => 'Fungsional',
                'academic_period_id' => $period->id,
                'start_date' => '2026-07-13',
            ])
            ->assertRedirect(route('master.teachers.show', $teacher));

        $this->assertDatabaseHas('employee_assignments', [
            'teacher_id' => $teacher->id,
            'position' => 'Wali Kelas VII-A',
        ]);

        $this->actingAs($admin)->get(route('master.teachers.show', $teacher))->assertOk();

        $this->actingAs($admin)
            ->delete(route('master.teachers.destroy', $teacher))
            ->assertRedirect(route('master.teachers.index'));

        $this->assertSoftDeleted('teachers', ['id' => $teacher->id]);
    }
}
