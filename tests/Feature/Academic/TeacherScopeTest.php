<?php

namespace Tests\Feature\Academic;

use App\Models\AcademicPeriod;
use App\Models\ClassEnrollment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TeacherScopeTest extends TestCase
{
    use RefreshDatabase;

    private AcademicPeriod $period;

    private SchoolClass $classA;

    private SchoolClass $classB;

    private Subject $subjectA;

    private Subject $subjectB;

    private User $teacherUser;

    private Teacher $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->period = AcademicPeriod::factory()->active()->create([
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
        ]);

        $this->classA = SchoolClass::query()->create([
            'academic_period_id' => $this->period->id,
            'nama' => '8A',
            'tingkat' => '8',
        ]);
        $this->classB = SchoolClass::query()->create([
            'academic_period_id' => $this->period->id,
            'nama' => '8B',
            'tingkat' => '8',
        ]);

        $this->subjectA = Subject::query()->create(['kode' => 'AQD', 'nama' => 'Akidah Akhlak', 'kelompok' => 'agama', 'kkm' => 75]);
        $this->subjectB = Subject::query()->create(['kode' => 'FQH', 'nama' => 'Fiqih', 'kelompok' => 'agama', 'kkm' => 75]);

        $this->teacherUser = User::factory()->teacher()->create();
        $this->teacher = Teacher::factory()->create([
            'user_id' => $this->teacherUser->id,
            'nama' => 'Ustadz Ahmad',
        ]);

        TeachingAssignment::query()->create([
            'academic_period_id' => $this->period->id,
            'class_id' => $this->classA->id,
            'subject_id' => $this->subjectA->id,
            'teacher_id' => $this->teacher->id,
        ]);
    }

    public function test_grade_page_only_lists_assigned_class_and_subject(): void
    {
        $this->actingAs($this->teacherUser)
            ->get('/academic/grades')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('academic/grades/index')
                ->has('classes', 1)
                ->where('classes.0.id', $this->classA->id)
                ->has('subjects', 1)
                ->where('subjects.0.id', $this->subjectA->id)
                ->where('canEdit', true)
            );
    }

    public function test_teacher_cannot_save_grades_outside_assignment(): void
    {
        $student = Student::factory()->create(['status' => 'aktif']);
        ClassEnrollment::query()->create([
            'student_id' => $student->id,
            'class_id' => $this->classB->id,
            'academic_period_id' => $this->period->id,
        ]);

        $this->actingAs($this->teacherUser)
            ->post('/academic/grades/bulk', [
                'academic_period_id' => $this->period->id,
                'class_id' => $this->classB->id,
                'subject_id' => $this->subjectB->id,
                'entries' => [
                    ['student_id' => $student->id, 'formative_score' => 90],
                ],
            ])
            ->assertForbidden();
    }

    public function test_homeroom_teacher_can_save_report_note_for_own_class(): void
    {
        $this->classA->update(['wali_kelas_id' => $this->teacher->id]);

        $student = Student::factory()->create(['status' => 'aktif']);
        ClassEnrollment::query()->create([
            'student_id' => $student->id,
            'class_id' => $this->classA->id,
            'academic_period_id' => $this->period->id,
        ]);

        $this->actingAs($this->teacherUser)
            ->post('/academic/report-cards/notes', [
                'academic_period_id' => $this->period->id,
                'class_id' => $this->classA->id,
                'student_id' => $student->id,
                'attitude_predicate' => 'Sangat Baik',
                'homeroom_note' => 'Pertahankan prestasimu!',
                'promotion_status' => 'naik_kelas',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('student_report_notes', [
            'student_id' => $student->id,
            'class_id' => $this->classA->id,
        ]);
    }

    public function test_subject_teacher_who_is_not_homeroom_cannot_edit_report_note(): void
    {
        $student = Student::factory()->create(['status' => 'aktif']);
        ClassEnrollment::query()->create([
            'student_id' => $student->id,
            'class_id' => $this->classA->id,
            'academic_period_id' => $this->period->id,
        ]);

        $this->actingAs($this->teacherUser)
            ->post('/academic/report-cards/notes', [
                'academic_period_id' => $this->period->id,
                'class_id' => $this->classA->id,
                'student_id' => $student->id,
                'attitude_predicate' => 'Baik',
                'promotion_status' => 'naik_kelas',
            ])
            ->assertForbidden();
    }

    public function test_teacher_cannot_download_report_card_of_unassigned_class(): void
    {
        $student = Student::factory()->create(['status' => 'aktif']);
        ClassEnrollment::query()->create([
            'student_id' => $student->id,
            'class_id' => $this->classB->id,
            'academic_period_id' => $this->period->id,
        ]);

        $this->actingAs($this->teacherUser)
            ->get("/academic/report-cards/{$student->id}/pdf?period_id={$this->period->id}")
            ->assertForbidden();
    }

    public function test_administrator_is_not_limited_by_teacher_scope(): void
    {
        $operator = User::factory()->operator()->create();

        $this->actingAs($operator)
            ->get('/academic/grades')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('academic/grades/index')
                ->has('classes', 2)
                ->has('subjects', 2)
            );
    }
}
