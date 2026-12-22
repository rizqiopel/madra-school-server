<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Models\AcademicPeriod;
use App\Models\ClassEnrollment;
use App\Models\LessonSchedule;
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

    public function test_student_schedule_print_only_shows_enrolled_class_and_blocks_other_class(): void
    {
        $otherTeacher = Teacher::factory()->create(['nama' => 'Ustadzah Maryam']);

        LessonSchedule::query()->create([
            'academic_period_id' => $this->period->id,
            'class_id' => $this->classA->id,
            'subject_id' => $this->subjectA->id,
            'teacher_id' => $this->teacher->id,
            'day_of_week' => 1,
            'period_number' => 1,
            'start_time' => '07:30',
            'end_time' => '08:15',
        ]);

        LessonSchedule::query()->create([
            'academic_period_id' => $this->period->id,
            'class_id' => $this->classB->id,
            'subject_id' => $this->subjectB->id,
            'teacher_id' => $otherTeacher->id,
            'day_of_week' => 1,
            'period_number' => 1,
            'start_time' => '07:30',
            'end_time' => '08:15',
        ]);

        $studentUser = User::factory()->siswa()->create();
        $student = Student::factory()->create([
            'user_id' => $studentUser->id,
            'status' => 'aktif',
        ]);
        ClassEnrollment::query()->create([
            'student_id' => $student->id,
            'class_id' => $this->classA->id,
            'academic_period_id' => $this->period->id,
        ]);

        $this->actingAs($studentUser)
            ->get('/academic/schedules/print')
            ->assertOk()
            ->assertSee('Akidah Akhlak')
            ->assertDontSee('Fiqih');

        $this->actingAs($studentUser)
            ->get("/academic/schedules/print?class_id={$this->classA->id}")
            ->assertOk()
            ->assertSee('Akidah Akhlak')
            ->assertDontSee('Fiqih');

        $this->actingAs($studentUser)
            ->get("/academic/schedules/print?class_id={$this->classB->id}")
            ->assertForbidden();
    }

    public function test_unlinked_student_does_not_leak_all_schedules_on_index_or_print(): void
    {
        $otherTeacher = Teacher::factory()->create(['nama' => 'Ustadzah Maryam']);

        LessonSchedule::query()->create([
            'academic_period_id' => $this->period->id,
            'class_id' => $this->classA->id,
            'subject_id' => $this->subjectA->id,
            'teacher_id' => $this->teacher->id,
            'day_of_week' => 1,
            'period_number' => 1,
            'start_time' => '07:30',
            'end_time' => '08:15',
        ]);

        LessonSchedule::query()->create([
            'academic_period_id' => $this->period->id,
            'class_id' => $this->classB->id,
            'subject_id' => $this->subjectB->id,
            'teacher_id' => $otherTeacher->id,
            'day_of_week' => 1,
            'period_number' => 1,
            'start_time' => '07:30',
            'end_time' => '08:15',
        ]);

        $unlinkedStudentUser = User::factory()->siswa()->create();

        $this->actingAs($unlinkedStudentUser)
            ->get('/academic/schedules/print')
            ->assertOk()
            ->assertDontSee('Akidah Akhlak')
            ->assertDontSee('Fiqih')
            ->assertSee('Tidak ada jadwal');

        $this->actingAs($unlinkedStudentUser)
            ->get('/academic/schedules')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('academic/schedules/index')
                ->has('schedules', 0)
            );
    }

    public function test_subject_teacher_schedule_print_is_scoped(): void
    {
        $otherTeacher = Teacher::factory()->create(['nama' => 'Ustadzah Maryam']);
        $subjectC = Subject::query()->create(['kode' => 'ARB', 'nama' => 'Bahasa Arab', 'kelompok' => 'agama', 'kkm' => 75]);

        LessonSchedule::query()->create([
            'academic_period_id' => $this->period->id,
            'class_id' => $this->classA->id,
            'subject_id' => $this->subjectA->id,
            'teacher_id' => $this->teacher->id,
            'day_of_week' => 1,
            'period_number' => 1,
            'start_time' => '07:30',
            'end_time' => '08:15',
        ]);

        LessonSchedule::query()->create([
            'academic_period_id' => $this->period->id,
            'class_id' => $this->classA->id,
            'subject_id' => $this->subjectB->id,
            'teacher_id' => $otherTeacher->id,
            'day_of_week' => 1,
            'period_number' => 2,
            'start_time' => '08:15',
            'end_time' => '09:00',
        ]);

        LessonSchedule::query()->create([
            'academic_period_id' => $this->period->id,
            'class_id' => $this->classB->id,
            'subject_id' => $subjectC->id,
            'teacher_id' => $otherTeacher->id,
            'day_of_week' => 1,
            'period_number' => 1,
            'start_time' => '07:30',
            'end_time' => '08:15',
        ]);

        $this->actingAs($this->teacherUser)
            ->get("/academic/schedules/print?class_id={$this->classA->id}")
            ->assertOk()
            ->assertSee('Akidah Akhlak')
            ->assertDontSee('Fiqih')
            ->assertDontSee('Bahasa Arab');

        $this->actingAs($this->teacherUser)
            ->get("/academic/schedules/print?class_id={$this->classB->id}")
            ->assertForbidden();

        $this->actingAs($this->teacherUser)
            ->get('/academic/schedules/print')
            ->assertOk()
            ->assertSee('Akidah Akhlak')
            ->assertDontSee('Fiqih')
            ->assertDontSee('Bahasa Arab');
    }

    public function test_homeroom_teacher_can_print_full_class_schedule(): void
    {
        $otherTeacher = Teacher::factory()->create(['nama' => 'Ustadzah Maryam']);
        $subjectC = Subject::query()->create(['kode' => 'ARB', 'nama' => 'Bahasa Arab', 'kelompok' => 'agama', 'kkm' => 75]);

        LessonSchedule::query()->create([
            'academic_period_id' => $this->period->id,
            'class_id' => $this->classA->id,
            'subject_id' => $this->subjectA->id,
            'teacher_id' => $this->teacher->id,
            'day_of_week' => 1,
            'period_number' => 1,
            'start_time' => '07:30',
            'end_time' => '08:15',
        ]);

        LessonSchedule::query()->create([
            'academic_period_id' => $this->period->id,
            'class_id' => $this->classA->id,
            'subject_id' => $this->subjectB->id,
            'teacher_id' => $otherTeacher->id,
            'day_of_week' => 1,
            'period_number' => 2,
            'start_time' => '08:15',
            'end_time' => '09:00',
        ]);

        LessonSchedule::query()->create([
            'academic_period_id' => $this->period->id,
            'class_id' => $this->classB->id,
            'subject_id' => $subjectC->id,
            'teacher_id' => $otherTeacher->id,
            'day_of_week' => 1,
            'period_number' => 1,
            'start_time' => '07:30',
            'end_time' => '08:15',
        ]);

        $this->classA->update(['wali_kelas_id' => $this->teacher->id]);

        $this->actingAs($this->teacherUser)
            ->get("/academic/schedules/print?class_id={$this->classA->id}")
            ->assertOk()
            ->assertSee('Akidah Akhlak')
            ->assertSee('Fiqih')
            ->assertDontSee('Bahasa Arab');
    }

    public function test_unlinked_teacher_and_non_academic_roles_cannot_leak_schedules_on_print(): void
    {
        $otherTeacher = Teacher::factory()->create(['nama' => 'Ustadzah Maryam']);

        LessonSchedule::query()->create([
            'academic_period_id' => $this->period->id,
            'class_id' => $this->classA->id,
            'subject_id' => $this->subjectA->id,
            'teacher_id' => $this->teacher->id,
            'day_of_week' => 1,
            'period_number' => 1,
            'start_time' => '07:30',
            'end_time' => '08:15',
        ]);

        LessonSchedule::query()->create([
            'academic_period_id' => $this->period->id,
            'class_id' => $this->classB->id,
            'subject_id' => $this->subjectB->id,
            'teacher_id' => $otherTeacher->id,
            'day_of_week' => 1,
            'period_number' => 1,
            'start_time' => '07:30',
            'end_time' => '08:15',
        ]);

        $unlinkedTeacher = User::factory()->teacher()->create();
        $staff = User::factory()->create(['role' => UserRole::Staff->value]);
        $operator = User::factory()->operator()->create();

        $this->actingAs($unlinkedTeacher)
            ->get('/academic/schedules/print')
            ->assertOk()
            ->assertDontSee('Akidah Akhlak')
            ->assertDontSee('Fiqih');

        $this->actingAs($staff)
            ->get('/academic/schedules/print')
            ->assertForbidden();

        $this->actingAs($operator)
            ->get('/academic/schedules/print')
            ->assertOk()
            ->assertSee('Akidah Akhlak')
            ->assertSee('Fiqih');
    }
}
