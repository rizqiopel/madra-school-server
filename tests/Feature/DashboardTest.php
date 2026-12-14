<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AcademicPeriod;
use App\Models\CbtExam;
use App\Models\ClassEnrollment;
use App\Models\EmployeeLeave;
use App\Models\FinanceFund;
use App\Models\FinanceTransaction;
use App\Models\LessonSchedule;
use App\Models\LmsAssignment;
use App\Models\QuestionBank;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_super_admin_dashboard_has_global_stats_lan_charts_and_approvals(): void
    {
        $admin = User::factory()->admin()->create();
        AcademicPeriod::factory()->active()->create(['tahun_ajaran' => '2026/2027', 'semester' => 'Ganjil']);
        Teacher::factory()->count(2)->create();
        Student::factory()->count(3)->create();
        Subject::factory()->count(4)->create();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('primaryRole', 'super_admin')
                ->where('activePeriod.tahun_ajaran', '2026/2027')
                ->where('stats.teachers', 2)
                ->where('stats.students', 3)
                ->where('stats.subjects', 4)
                ->where('capabilities.global_stats', true)
                ->where('capabilities.master_actions', true)
                ->where('capabilities.approvals', true)
                ->where('capabilities.finance', true)
                ->has('lan.url')
                ->has('approvalsSummary')
                ->has('attendanceTrend', 7)
                ->has('financeCashflow', 6)
            );
    }

    public function test_headmaster_dashboard_receives_approvals_finance_and_no_lan_panel(): void
    {
        $headmaster = User::factory()->create(['role' => UserRole::Headmaster]);
        $teacher = Teacher::factory()->create();
        EmployeeLeave::query()->create([
            'teacher_id' => $teacher->id,
            'type' => 'cuti',
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'days_count' => 2,
            'reason' => 'Keperluan keluarga',
            'status' => 'pending',
        ]);

        $this->actingAs($headmaster)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('primaryRole', 'headmaster')
                ->where('capabilities.approvals', true)
                ->where('capabilities.server_panel', false)
                ->where('lan', null)
                ->where('approvalsSummary.pending_leaves', 1)
                ->has('stats')
                ->has('financeSummary')
                ->has('financeCashflow', 6)
                ->has('attendanceTrend', 7)
            );
    }

    public function test_operator_and_head_of_administration_and_staff_dashboards_match_roles(): void
    {
        $operator = User::factory()->create(['role' => UserRole::Operator]);
        $this->actingAs($operator)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('primaryRole', 'operator')
                ->where('capabilities.server_panel', true)
                ->where('capabilities.finance', false)
                ->where('financeSummary', null)
                ->has('lan.url')
                ->has('stats')
            );

        $headTu = User::factory()->create(['role' => UserRole::HeadOfAdministration]);
        $this->actingAs($headTu)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('primaryRole', 'head_of_administration')
                ->where('capabilities.approvals', true)
                ->where('capabilities.administration', true)
                ->where('capabilities.finance', true)
                ->where('lan', null)
                ->has('administrationStats')
                ->has('financeSummary')
            );

        $staff = User::factory()->create(['role' => UserRole::Staff]);
        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('primaryRole', 'staff')
                ->where('stats', null)
                ->where('financeSummary', null)
                ->where('approvalsSummary', null)
                ->has('administrationStats')
                ->has('attendanceToday')
            );
    }

    public function test_treasurer_dashboard_focuses_on_finance_without_school_attendance(): void
    {
        $treasurer = User::factory()->create(['role' => UserRole::Treasurer]);
        $fund = FinanceFund::query()->create([
            'code' => 'BOS',
            'name' => 'Dana BOS',
            'opening_balance' => 10000000,
            'is_active' => true,
        ]);
        FinanceTransaction::query()->create([
            'fund_id' => $fund->id,
            'type' => 'income',
            'category' => 'BOS Tahap 1',
            'transaction_date' => now()->toDateString(),
            'amount' => 5000000,
            'description' => 'Pencairan BOS tahap 1',
            'created_by' => $treasurer->id,
        ]);

        $this->actingAs($treasurer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('primaryRole', 'treasurer')
                ->where('stats', null)
                ->where('attendanceToday', null)
                ->where('administrationStats', null)
                ->where('capabilities.finance', true)
                ->where('capabilities.attendance_summary', false)
                ->where('financeSummary.total_balance', 15000000)
                ->has('financeCashflow', 6)
                ->has('recentTransactions', 1)
            );
    }

    public function test_teacher_dashboard_has_teacher_workspace_and_no_global_attendance(): void
    {
        $period = AcademicPeriod::factory()->active()->create(['tahun_ajaran' => '2026/2027', 'semester' => 'Ganjil']);
        $teacherUser = User::factory()->teacher()->create();
        $teacher = Teacher::factory()->create(['user_id' => $teacherUser->id]);
        $class = SchoolClass::factory()->create(['academic_period_id' => $period->id, 'nama' => '8A']);
        $subject = Subject::factory()->create(['nama' => 'Matematika']);

        $ta = TeachingAssignment::query()->create([
            'academic_period_id' => $period->id,
            'teacher_id' => $teacher->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'hours_per_week' => 4,
        ]);

        LessonSchedule::query()->create([
            'academic_period_id' => $period->id,
            'teaching_assignment_id' => $ta->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => now()->dayOfWeekIso,
            'period_number' => 1,
            'start_time' => '07:30:00',
            'end_time' => '08:15:00',
        ]);

        $this->actingAs($teacherUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('primaryRole', 'teacher')
                ->where('stats', null)
                ->where('attendanceToday', null)
                ->where('capabilities.global_stats', false)
                ->where('capabilities.master_actions', false)
                ->where('teacherSummary.classes_count', 1)
                ->where('teacherSummary.subjects_count', 1)
                ->has('teacherWorkspace.today_schedules', 1)
                ->where('studentSummary', null)
            );
    }

    public function test_student_dashboard_receives_schedule_cbt_lms_and_student_summary(): void
    {
        $period = AcademicPeriod::factory()->active()->create(['tahun_ajaran' => '2026/2027', 'semester' => 'Ganjil']);
        $studentUser = User::factory()->siswa()->create();
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'status' => 'aktif']);
        $class = SchoolClass::factory()->create(['academic_period_id' => $period->id, 'nama' => '7A']);
        $subject = Subject::factory()->create(['nama' => 'Fikih']);
        $teacher = Teacher::factory()->create();

        ClassEnrollment::query()->create([
            'academic_period_id' => $period->id,
            'class_id' => $class->id,
            'student_id' => $student->id,
        ]);

        $ta = TeachingAssignment::query()->create([
            'academic_period_id' => $period->id,
            'teacher_id' => $teacher->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'hours_per_week' => 2,
        ]);

        LessonSchedule::query()->create([
            'academic_period_id' => $period->id,
            'teaching_assignment_id' => $ta->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => now()->dayOfWeekIso,
            'period_number' => 2,
            'start_time' => '08:15:00',
            'end_time' => '09:00:00',
        ]);

        $bank = QuestionBank::query()->create([
            'title' => 'Bank Fikih',
            'subject_id' => $subject->id,
            'grade_level' => 'Kelas 7',
            'created_by' => $studentUser->id,
        ]);

        CbtExam::query()->create([
            'title' => 'Ujian Fikih 7A',
            'academic_period_id' => $period->id,
            'question_bank_id' => $bank->id,
            'subject_id' => $subject->id,
            'class_id' => $class->id,
            'duration_minutes' => 60,
            'start_at' => now()->subMinutes(10),
            'end_at' => now()->addHour(),
            'token' => 'FIQ7A1',
            'status' => 'active',
            'created_by' => $studentUser->id,
        ]);

        LmsAssignment::query()->create([
            'title' => 'Ringkasan Bab Thaharah',
            'academic_period_id' => $period->id,
            'subject_id' => $subject->id,
            'class_id' => $class->id,
            'instructions' => 'Buat ringkasan materi thaharah minimal 1 halaman.',
            'due_at' => now()->addDays(2),
            'max_score' => 100,
            'created_by' => $studentUser->id,
        ]);

        $this->actingAs($studentUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('primaryRole', 'siswa')
                ->where('stats', null)
                ->where('attendanceToday', null)
                ->where('capabilities.global_stats', false)
                ->where('capabilities.finance', false)
                ->where('teacherSummary', null)
                ->where('studentSummary.class_name', '7A')
                ->where('studentSummary.unpaid_bills_count', 0)
                ->has('studentWorkspace.today_schedules', 1)
                ->has('studentWorkspace.active_exams', 1)
                ->has('studentWorkspace.upcoming_assignments', 1)
                ->where('studentWorkspace.upcoming_assignments.0.submitted', false)
            );
    }

    public function test_multi_role_teacher_and_treasurer_receives_both_workspaces(): void
    {
        $user = User::factory()->teacher()->create();
        $user->syncRoles([UserRole::Teacher, UserRole::Treasurer]);
        Teacher::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('primaryRole', 'teacher')
                ->where('capabilities.teacher_workspace', true)
                ->where('capabilities.finance', true)
                ->has('teacherSummary')
                ->has('financeSummary')
                ->has('financeCashflow', 6)
                ->has('roleLabels', 2)
            );
    }
}
