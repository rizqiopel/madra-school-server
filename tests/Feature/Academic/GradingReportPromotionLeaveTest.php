<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Models\AcademicPeriod;
use App\Models\ClassEnrollment;
use App\Models\EmployeeLeave;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentGrade;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GradingReportPromotionLeaveTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_grades_calculation_and_report_card_pdf(): void
    {
        $teacherUser = User::factory()->create(['role' => UserRole::Teacher->value]);
        $teacher = Teacher::factory()->create(['user_id' => $teacherUser->id, 'nama' => 'Ustadz Ahmad']);
        $studentUser = User::factory()->create(['role' => UserRole::Siswa->value]);

        $period = AcademicPeriod::query()->create([
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-18',
            'is_active' => true,
        ]);

        $class = SchoolClass::query()->create([
            'academic_period_id' => $period->id,
            'nama' => '8A',
            'tingkat' => '8',
            'wali_kelas_id' => $teacher->id,
        ]);
        $subject = Subject::query()->create(['kode' => 'AQD', 'nama' => 'Akidah Akhlak', 'kelompok' => 'agama', 'kkm' => 75]);
        TeachingAssignment::query()->create([
            'academic_period_id' => $period->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
        ]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'nama' => 'Fatimah Zahra', 'status' => 'aktif']);
        $student->enrollments()->create(['class_id' => $class->id, 'academic_period_id' => $period->id]);

        $this->actingAs($teacherUser)
            ->post('/academic/grades/bulk', [
                'academic_period_id' => $period->id,
                'class_id' => $class->id,
                'subject_id' => $subject->id,
                'entries' => [
                    [
                        'student_id' => $student->id,
                        'formative_score' => 90,
                        'midterm_score' => 88,
                        'final_score' => 92,
                        'competency_note' => 'Sangat baik dalam memahami materi.',
                    ],
                ],
            ])
            ->assertRedirect();

        $grade = StudentGrade::query()->firstOrFail();
        $this->assertEquals(90.2, $grade->final_grade);
        $this->assertSame('B', $grade->predicate);

        // Save homeroom note
        $this->actingAs($teacherUser)
            ->post('/academic/report-cards/notes', [
                'academic_period_id' => $period->id,
                'class_id' => $class->id,
                'student_id' => $student->id,
                'attitude_predicate' => 'Sangat Baik',
                'homeroom_note' => 'Pertahankan prestasimu!',
                'promotion_status' => 'naik_kelas',
            ])
            ->assertRedirect();

        // Student downloads their own report card PDF
        $pdfRes = $this->actingAs($studentUser)
            ->get("/academic/report-cards/{$student->id}/pdf?period_id={$period->id}");
        $pdfRes->assertOk();
        $pdfRes->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $pdfRes->getContent());
    }

    public function test_bulk_class_promotion_moves_students_without_duplicates(): void
    {
        $operator = User::factory()->create(['role' => UserRole::Operator->value]);

        $p1 = AcademicPeriod::query()->create([
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Genap',
            'tanggal_mulai' => '2027-01-04',
            'tanggal_selesai' => '2027-06-20',
            'is_active' => false,
        ]);
        $p2 = AcademicPeriod::query()->create([
            'tahun_ajaran' => '2027/2028',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2027-07-12',
            'tanggal_selesai' => '2027-12-18',
            'is_active' => true,
        ]);

        $cSource = SchoolClass::query()->create(['academic_period_id' => $p1->id, 'nama' => '7A', 'tingkat' => '7']);
        $cTarget = SchoolClass::query()->create(['academic_period_id' => $p2->id, 'nama' => '8A', 'tingkat' => '8']);

        $s1 = Student::factory()->create(['status' => 'aktif']);
        $s2 = Student::factory()->create(['status' => 'aktif']);
        $s1->enrollments()->create(['class_id' => $cSource->id, 'academic_period_id' => $p1->id]);
        $s2->enrollments()->create(['class_id' => $cSource->id, 'academic_period_id' => $p1->id]);

        $this->actingAs($operator)
            ->post('/academic/promotions', [
                'target_period_id' => $p2->id,
                'target_class_id' => $cTarget->id,
                'student_ids' => [$s1->id, $s2->id],
            ])
            ->assertRedirect();

        $this->assertSame(2, ClassEnrollment::query()->where('class_id', $cTarget->id)->count());

        // Re-running skips existing enrollments cleanly
        $this->actingAs($operator)
            ->post('/academic/promotions', [
                'target_period_id' => $p2->id,
                'target_class_id' => $cTarget->id,
                'student_ids' => [$s1->id],
            ])
            ->assertRedirect();

        $this->assertSame(2, ClassEnrollment::query()->where('class_id', $cTarget->id)->count());
    }

    public function test_employee_leave_approval_syncs_teacher_attendance(): void
    {
        $headmaster = User::factory()->create(['role' => UserRole::Headmaster->value]);
        $teacherUser = User::factory()->create(['role' => UserRole::Teacher->value]);
        $teacher = Teacher::factory()->create(['user_id' => $teacherUser->id, 'status' => 'aktif']);

        // Monday & Tuesday
        $this->actingAs($teacherUser)
            ->post('/hr/leaves', [
                'type' => 'sakit',
                'start_date' => '2026-12-07',
                'end_date' => '2026-12-08',
                'reason' => 'Demam, surat dokter terlampir.',
            ])
            ->assertRedirect();

        $leave = EmployeeLeave::query()->firstOrFail();
        $this->assertSame('pending', $leave->status);
        $this->assertSame(2, $leave->days_count);

        $this->actingAs($headmaster)
            ->post("/hr/leaves/{$leave->id}/approve")
            ->assertRedirect();

        $leave->refresh();
        $this->assertSame('approved', $leave->status);
        $this->assertSame(2, TeacherAttendance::query()->where('teacher_id', $teacher->id)->where('status', 'sakit')->count());
    }
}
