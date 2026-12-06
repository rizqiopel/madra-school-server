<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Models\AcademicPeriod;
use App\Models\AttendanceHoliday;
use App\Models\LessonSchedule;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\AttendanceQrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ScheduleAndAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_teaching_assignment_and_schedule_conflict_detection(): void
    {
        $operator = User::factory()->create(['role' => UserRole::Operator->value]);
        $period = AcademicPeriod::query()->create([
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-18',
            'is_active' => true,
        ]);

        $classA = SchoolClass::query()->create([
            'academic_period_id' => $period->id,
            'nama' => '7A',
            'tingkat' => '7',
        ]);
        $classB = SchoolClass::query()->create([
            'academic_period_id' => $period->id,
            'nama' => '7B',
            'tingkat' => '7',
        ]);
        $subject1 = Subject::query()->create(['kode' => 'MTK', 'nama' => 'Matematika', 'kelompok' => 'umum', 'kkm' => 75]);
        $subject2 = Subject::query()->create(['kode' => 'IPA', 'nama' => 'IPA', 'kelompok' => 'umum', 'kkm' => 75]);
        $teacher1 = Teacher::factory()->create(['nama' => 'Ustadz Ali']);
        $teacher2 = Teacher::factory()->create(['nama' => 'Ustadzah Fatimah']);

        // Store teaching assignment
        $this->actingAs($operator)
            ->post('/academic/teaching-assignments', [
                'academic_period_id' => $period->id,
                'class_id' => $classA->id,
                'subject_id' => $subject1->id,
                'teacher_id' => $teacher1->id,
                'hours_per_week' => 4,
            ])
            ->assertRedirect();

        $this->assertSame(1, TeachingAssignment::query()->count());

        // Duplicate assignment for same period+class+subject rejected
        $this->actingAs($operator)
            ->post('/academic/teaching-assignments', [
                'academic_period_id' => $period->id,
                'class_id' => $classA->id,
                'subject_id' => $subject1->id,
                'teacher_id' => $teacher2->id,
                'hours_per_week' => 4,
            ])
            ->assertSessionHasErrors('subject_id');

        // Store first schedule slot
        $this->actingAs($operator)
            ->post('/academic/schedules', [
                'academic_period_id' => $period->id,
                'class_id' => $classA->id,
                'subject_id' => $subject1->id,
                'teacher_id' => $teacher1->id,
                'day_of_week' => 1,
                'period_number' => 1,
                'start_time' => '07:30',
                'end_time' => '08:15',
            ])
            ->assertRedirect();

        $this->assertSame(1, LessonSchedule::query()->count());

        // Overlapping slot for same teacher in different class -> rejected
        $this->actingAs($operator)
            ->post('/academic/schedules', [
                'academic_period_id' => $period->id,
                'class_id' => $classB->id,
                'subject_id' => $subject1->id,
                'teacher_id' => $teacher1->id,
                'day_of_week' => 1,
                'period_number' => 1,
                'start_time' => '08:00',
                'end_time' => '08:45',
            ])
            ->assertSessionHasErrors('start_time');

        // Overlapping slot for same class with different teacher -> rejected
        $this->actingAs($operator)
            ->post('/academic/schedules', [
                'academic_period_id' => $period->id,
                'class_id' => $classA->id,
                'subject_id' => $subject2->id,
                'teacher_id' => $teacher2->id,
                'day_of_week' => 1,
                'period_number' => 1,
                'start_time' => '07:45',
                'end_time' => '08:30',
            ])
            ->assertSessionHasErrors('start_time');
    }

    public function test_qr_attendance_check_in_late_cooldown_check_out_and_holiday(): void
    {
        $service = app(AttendanceQrService::class);
        $service->saveConfig([
            'student_check_in' => '07:00',
            'teacher_check_in' => '07:00',
            'late_tolerance_minutes' => 15,
            'min_check_out' => '12:00',
            'double_scan_cooldown_minutes' => 5,
            'active_days' => [1, 2, 3, 4, 5, 6],
        ]);

        $student = Student::factory()->create(['nama' => 'Zaid bin Tsabit', 'status' => 'aktif']);
        $token = $service->studentQrToken($student);

        // Check-in late at 07:25
        $res1 = $service->processScan($token, null, Carbon::parse('2026-12-08 07:25:00'));
        $this->assertTrue($res1['ok']);
        $this->assertSame('check_in', $res1['action']);
        $this->assertSame('terlambat', $res1['status']);

        // Double scan within 2 minutes -> blocked by cooldown
        $res2 = $service->processScan($token, null, Carbon::parse('2026-12-08 07:27:00'));
        $this->assertFalse($res2['ok']);
        $this->assertSame('cooldown', $res2['action']);

        // Check-out at 13:00 -> success
        $res3 = $service->processScan($token, null, Carbon::parse('2026-12-08 13:00:00'));
        $this->assertTrue($res3['ok']);
        $this->assertSame('check_out', $res3['action']);

        // Holiday blocks scan
        AttendanceHoliday::query()->create([
            'date' => '2026-12-25',
            'name' => 'Libur Nasional',
            'type' => 'nasional',
        ]);
        $resHoliday = $service->processScan($token, null, Carbon::parse('2026-12-25 07:00:00'));
        $this->assertFalse($resHoliday['ok']);
        $this->assertSame('holiday', $resHoliday['action']);
    }

    public function test_daily_attendance_bulk_save_and_recap_excel_export(): void
    {
        $operator = User::factory()->create(['role' => UserRole::Operator->value]);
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
        ]);
        $student = Student::factory()->create(['nama' => 'Hasan Basri', 'status' => 'aktif']);
        $student->enrollments()->create([
            'class_id' => $class->id,
            'academic_period_id' => $period->id,
        ]);

        $this->actingAs($operator)
            ->post('/attendance/daily/students', [
                'date' => '2026-12-07',
                'class_id' => $class->id,
                'entries' => [
                    [
                        'student_id' => $student->id,
                        'status' => 'hadir',
                        'note' => 'Tepat waktu',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(1, StudentAttendance::query()->where('student_id', $student->id)->where('status', 'hadir')->count());

        // Export Excel recap
        $exportRes = $this->actingAs($operator)
            ->get("/attendance/recap/export?type=students&year=2026&month=12&class_id={$class->id}");
        $exportRes->assertOk();
        $this->assertStringContainsString('rekap-presensi-student-2026-12.xlsx', (string) $exportRes->headers->get('content-disposition'));

        // QR cards print view
        $this->actingAs($operator)
            ->get("/attendance/qr-cards?type=students&class_id={$class->id}")
            ->assertOk()
            ->assertSee('Hasan Basri');
    }
}
