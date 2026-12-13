<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AcademicPeriod;
use App\Models\AuditLog;
use App\Models\ClassEnrollment;
use App\Models\Document;
use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Models\LetterRequest;
use App\Models\OutgoingLetter;
use App\Models\SchoolAgenda;
use App\Models\SchoolClass;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentBill;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\FinanceService;
use App\Services\LanServerService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        LanServerService $lanServer,
        FinanceService $financeService,
    ): Response {
        $school = SchoolProfile::current();
        $activePeriod = AcademicPeriod::active();
        $user = $request->user();

        $classesCount = $activePeriod
            ? SchoolClass::query()->where('academic_period_id', $activePeriod->id)->count()
            : SchoolClass::query()->count();

        $lanInfo = null;
        if ($user && $user->hasAnyRole([UserRole::SuperAdmin, UserRole::Operator])) {
            $ip = $lanServer->detectLanIp();
            $port = $lanServer->getPort();
            $lanInfo = [
                'running' => $lanServer->isRunning($port),
                'binary_available' => $lanServer->hasBinary(),
                'url' => $lanServer->serverUrl($ip, $port),
                'port' => $port,
            ];
        }

        $recentActivities = [];
        if ($user && $user->hasAnyRole([UserRole::SuperAdmin, UserRole::Headmaster, UserRole::Operator])) {
            $recentActivities = AuditLog::query()
                ->with('user:id,name')
                ->orderByDesc('created_at')
                ->limit(5)
                ->get()
                ->map(fn (AuditLog $log): array => [
                    'id' => $log->id,
                    'action' => $log->action,
                    'module' => $log->module,
                    'user_name' => $log->user !== null ? $log->user->name : 'Sistem',
                    'created_at' => $log->created_at->format('Y-m-d H:i'),
                ])
                ->all();
        }

        $allowedAgendaVisibilities = ['all'];
        if ($user && ! $user->hasRole(UserRole::Siswa)) {
            $allowedAgendaVisibilities = $user->hasAnyRole([
                UserRole::SuperAdmin,
                UserRole::Headmaster,
                UserRole::Operator,
                UserRole::HeadOfAdministration,
                UserRole::Staff,
            ]) ? ['all', 'staff_only', 'leaders_only'] : ['all', 'staff_only'];
        }

        $upcomingAgendas = SchoolAgenda::query()
            ->whereIn('visibility', $allowedAgendaVisibilities)
            ->where('start_at', '>=', now()->startOfDay())
            ->orderBy('start_at')
            ->limit(5)
            ->get()
            ->map(fn (SchoolAgenda $a): array => [
                'id' => $a->id,
                'title' => $a->title,
                'category' => $a->category,
                'start_display' => $a->start_at->format('d/m/Y H:i'),
                'location' => $a->location,
            ])
            ->all();

        $pendingDispositions = $user && ! $user->hasRole(UserRole::Siswa)
            ? LetterDisposition::query()
                ->where('to_user_id', $user->id)
                ->where('status', '!=', 'completed')
                ->count()
            : 0;

        $pendingLetterRequests = $user && $user->hasAnyRole([
            UserRole::SuperAdmin,
            UserRole::Headmaster,
            UserRole::Operator,
            UserRole::HeadOfAdministration,
            UserRole::Staff,
        ])
            ? LetterRequest::query()->where('status', 'pending')->count()
            : 0;

        $monthStart = now()->startOfMonth()->toDateString();
        $administrationStats = [
            'incoming_month' => IncomingLetter::query()->where('received_date', '>=', $monthStart)->count(),
            'outgoing_month' => OutgoingLetter::query()->where('letter_date', '>=', $monthStart)->count(),
            'pending_dispositions' => $pendingDispositions,
            'pending_requests' => $pendingLetterRequests,
        ];

        $todayStr = now()->toDateString();
        $attendanceToday = [
            'students_present' => StudentAttendance::query()
                ->whereDate('date', $todayStr)
                ->whereIn('status', ['hadir', 'terlambat'])
                ->count(),
            'students_late' => StudentAttendance::query()
                ->whereDate('date', $todayStr)
                ->where('status', 'terlambat')
                ->count(),
            'teachers_present' => TeacherAttendance::query()
                ->whereDate('date', $todayStr)
                ->whereIn('status', ['hadir', 'terlambat', 'dinas_luar'])
                ->count(),
            'teachers_late' => TeacherAttendance::query()
                ->whereDate('date', $todayStr)
                ->where('status', 'terlambat')
                ->count(),
        ];

        $financeSummary = null;
        if ($user && $user->hasAnyRole([
            UserRole::SuperAdmin,
            UserRole::Headmaster,
            UserRole::Treasurer,
            UserRole::HeadOfAdministration,
        ])) {
            $fundSummaries = $financeService->fundSummaries();
            $totalBalance = array_sum(array_column($fundSummaries, 'balance'));
            $unpaidQuery = StudentBill::query()->whereIn('status', ['unpaid', 'partial']);

            $financeSummary = [
                'total_balance' => (int) $totalBalance,
                'funds_count' => count($fundSummaries),
                'unpaid_bills_count' => (clone $unpaidQuery)->count(),
                'unpaid_bills_amount' => (int) ((clone $unpaidQuery)
                    ->selectRaw('COALESCE(SUM(amount - paid_amount), 0) as total')
                    ->value('total') ?? 0),
            ];
        }

        $isStudent = $user?->hasRole(UserRole::Siswa) ?? false;
        $isTeacher = $user?->hasRole(UserRole::Teacher) ?? false;
        $isLeader = $user?->hasAnyRole([
            UserRole::SuperAdmin,
            UserRole::Headmaster,
            UserRole::Operator,
            UserRole::HeadOfAdministration,
        ]) ?? false;
        $canManageAdministration = $user?->hasAnyRole([
            UserRole::SuperAdmin,
            UserRole::Headmaster,
            UserRole::Operator,
            UserRole::HeadOfAdministration,
            UserRole::Staff,
        ]) ?? false;

        $teacherSummary = null;
        if ($isTeacher && $user !== null) {
            $teacherId = (int) ($user->teacher()->value('id') ?? 0);
            $periodId = (int) ($activePeriod?->id ?? 0);

            $assignments = TeachingAssignment::query()
                ->where('teacher_id', $teacherId)
                ->when($periodId > 0, fn ($q) => $q->where('academic_period_id', $periodId))
                ->get(['class_id', 'subject_id']);

            $teacherClassIds = $assignments->pluck('class_id')->unique()->map(fn ($id): int => (int) $id)->values()->all();
            $homeroomClass = SchoolClass::query()
                ->where('wali_kelas_id', $teacherId)
                ->when($periodId > 0, fn ($q) => $q->where('academic_period_id', $periodId))
                ->value('nama');

            $teacherSummary = [
                'classes_count' => count($teacherClassIds),
                'subjects_count' => $assignments->pluck('subject_id')->unique()->count(),
                'students_count' => count($teacherClassIds) > 0
                    ? ClassEnrollment::query()->whereIn('class_id', $teacherClassIds)->distinct()->count('student_id')
                    : 0,
                'homeroom_class' => $homeroomClass,
            ];
        }

        $studentSummary = null;
        if ($isStudent && $user !== null) {
            $student = Student::query()->where('user_id', $user->id)->first();
            if ($student !== null) {
                $classId = ClassEnrollment::query()
                    ->where('student_id', $student->id)
                    ->when($activePeriod !== null, fn ($q) => $q->where('academic_period_id', $activePeriod->id))
                    ->orderByDesc('id')
                    ->value('class_id');

                $attendanceCounts = StudentAttendance::query()
                    ->where('student_id', $student->id)
                    ->whereBetween('date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                    ->selectRaw('status, COUNT(*) as total')
                    ->groupBy('status')
                    ->pluck('total', 'status');

                $bills = StudentBill::query()
                    ->where('student_id', $student->id)
                    ->whereIn('status', ['unpaid', 'partial']);

                $studentSummary = [
                    'class_name' => $classId !== null
                        ? SchoolClass::query()->whereKey($classId)->value('nama')
                        : null,
                    'attendance' => [
                        'hadir' => (int) ($attendanceCounts['hadir'] ?? 0),
                        'terlambat' => (int) ($attendanceCounts['terlambat'] ?? 0),
                        'sakit' => (int) ($attendanceCounts['sakit'] ?? 0),
                        'izin' => (int) ($attendanceCounts['izin'] ?? 0),
                        'alpa' => (int) ($attendanceCounts['alpa'] ?? 0),
                    ],
                    'unpaid_bills_count' => (clone $bills)->count(),
                    'unpaid_bills_amount' => (int) ((clone $bills)
                        ->selectRaw('COALESCE(SUM(amount - discount_amount - paid_amount), 0) as total')
                        ->value('total') ?? 0),
                ];
            }
        }

        $capabilities = [
            'global_stats' => $isLeader,
            'master_actions' => $user?->hasAnyRole([
                UserRole::SuperAdmin,
                UserRole::Operator,
                UserRole::HeadOfAdministration,
            ]) ?? false,
            'administration' => $canManageAdministration,
            'attendance_summary' => $user !== null && ! $isStudent,
            'finance' => $financeSummary !== null,
        ];

        return Inertia::render('dashboard', [
            'school' => $school ? [
                'nama_sekolah' => $school->nama_sekolah,
                'nsm' => $school->nsm,
                'npsn' => $school->npsn,
                'jenjang' => $school->jenjang,
                'akreditasi' => $school->akreditasi,
                'timezone' => $school->timezone,
                'logo_url' => $school->logoUrl(),
            ] : null,
            'activePeriod' => $activePeriod ? [
                'tahun_ajaran' => $activePeriod->tahun_ajaran,
                'semester' => $activePeriod->semester,
                'tanggal_mulai' => $activePeriod->tanggal_mulai->format('Y-m-d'),
                'tanggal_selesai' => $activePeriod->tanggal_selesai->format('Y-m-d'),
            ] : null,
            'stats' => $isLeader ? [
                'teachers' => Teacher::query()->where('status', 'aktif')->count(),
                'students' => Student::query()->where('status', 'aktif')->count(),
                'classes' => $classesCount,
                'subjects' => Subject::query()->count(),
                'documents' => Document::query()->count(),
                'active_users' => User::query()->where('is_active', true)->count(),
            ] : null,
            'capabilities' => $capabilities,
            'teacherSummary' => $teacherSummary,
            'studentSummary' => $studentSummary,
            'lan' => $lanInfo,
            'financeSummary' => $financeSummary,
            'attendanceToday' => $capabilities['attendance_summary'] ? $attendanceToday : null,
            'administrationStats' => $canManageAdministration ? $administrationStats : null,
            'upcomingAgendas' => $upcomingAgendas,
            'recentActivities' => $recentActivities,
            'status' => $request->session()->get('status'),
        ]);
    }
}
