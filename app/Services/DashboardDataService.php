<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\AcademicPeriod;
use App\Models\AuditLog;
use App\Models\CbtExam;
use App\Models\ClassEnrollment;
use App\Models\Document;
use App\Models\EmployeeLeave;
use App\Models\FinanceTransaction;
use App\Models\IncomingLetter;
use App\Models\LessonSchedule;
use App\Models\LetterDisposition;
use App\Models\LetterRequest;
use App\Models\LmsAssignment;
use App\Models\LmsSubmission;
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
use Carbon\Carbon;

class DashboardDataService
{
    public function __construct(
        protected LanServerService $lanServer,
        protected FinanceService $financeService,
        protected BackupRestoreService $backupService,
        protected TeacherScopeService $teacherScope,
        protected ModuleConfigService $modules,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(?User $user): array
    {
        $school = SchoolProfile::current();
        $activePeriod = AcademicPeriod::active();
        $roleSlugs = $user !== null ? $user->roleSlugs() : [];

        $isSuperAdmin = $user !== null && $user->hasRole(UserRole::SuperAdmin);
        $isHeadmaster = $user !== null && $user->hasRole(UserRole::Headmaster);
        $isOperator = $user !== null && $user->hasRole(UserRole::Operator);
        $isHeadOfAdmin = $user !== null && $user->hasRole(UserRole::HeadOfAdministration);
        $isTeacher = $user !== null && $user->hasRole(UserRole::Teacher);
        $isTreasurer = $user !== null && $user->hasRole(UserRole::Treasurer);
        $isStaff = $user !== null && $user->hasRole(UserRole::Staff);
        $isStudent = $user !== null && $user->hasRole(UserRole::Siswa);

        $isLeader = $isSuperAdmin || $isHeadmaster || $isOperator || $isHeadOfAdmin;
        $canManageMaster = $isSuperAdmin || $isOperator || $isHeadOfAdmin;
        $canManageServer = $isSuperAdmin || $isOperator;
        $canManageAdministration = $this->modules->isEnabled('administration')
            && ($isSuperAdmin || $isHeadmaster || $isOperator || $isHeadOfAdmin || $isStaff);
        $canViewAttendanceOverview = $this->modules->isEnabled('attendance')
            && ($isSuperAdmin || $isHeadmaster || $isOperator || $isHeadOfAdmin || $isStaff);
        $canViewFinance = $this->modules->isEnabled('finance')
            && ($isSuperAdmin || $isHeadmaster || $isTreasurer || $isHeadOfAdmin);
        $canViewApprovals = ($this->modules->isEnabled('administration') || $this->modules->isEnabled('hr'))
            && ($isSuperAdmin || $isHeadmaster || $isHeadOfAdmin);
        $canViewAudit = $isSuperAdmin || $isHeadmaster || $isOperator;

        $classesCount = $activePeriod !== null
            ? SchoolClass::query()->where('academic_period_id', $activePeriod->id)->count()
            : SchoolClass::query()->count();

        $lanInfo = null;
        $latestBackup = null;
        if ($canManageServer) {
            $ip = $this->lanServer->detectLanIp();
            $port = $this->lanServer->getPort();
            $lanInfo = [
                'running' => $this->lanServer->isRunning($port),
                'binary_available' => $this->lanServer->hasBinary(),
                'url' => $this->lanServer->serverUrl($ip, $port),
                'port' => $port,
            ];
            $archives = $this->backupService->listArchives();
            $latestBackup = $archives[0] ?? null;
        }

        $financeSummary = null;
        $financeCashflow = [];
        $recentTransactions = [];
        if ($canViewFinance) {
            $financeSummary = $this->buildFinanceSummary();
            $financeCashflow = $this->buildFinanceCashflow();
            $recentTransactions = $this->buildRecentTransactions();
        }

        $attendanceToday = $canViewAttendanceOverview ? $this->buildAttendanceToday() : null;
        $attendanceTrend = $canViewAttendanceOverview ? $this->buildAttendanceTrend() : [];
        $administrationStats = $canManageAdministration && $user !== null
            ? $this->buildAdministrationStats($user)
            : null;
        $approvalsSummary = $canViewApprovals && $user !== null
            ? $this->buildApprovalsSummary($user)
            : null;

        $teacherData = $isTeacher
            ? $this->buildTeacherData($user, $activePeriod)
            : ['summary' => null, 'workspace' => null];

        $studentData = $isStudent
            ? $this->buildStudentData($user, $activePeriod)
            : ['summary' => null, 'workspace' => null];

        $capabilities = [
            'global_stats' => $isLeader,
            'master_actions' => $canManageMaster,
            'server_panel' => $canManageServer,
            'approvals' => $canViewApprovals,
            'administration' => $canManageAdministration,
            'attendance_summary' => $canViewAttendanceOverview,
            'finance' => $canViewFinance,
            'teacher_workspace' => $isTeacher,
            'student_workspace' => $isStudent,
            'audit_logs' => $canViewAudit,
        ];

        return [
            'greeting' => $this->greetingText(),
            'todayLabel' => $this->todayLabel(),
            'primaryRole' => $user !== null ? $user->role->value : 'siswa',
            'roleLabels' => $this->resolveRoleLabels($roleSlugs),
            'school' => $school !== null ? [
                'nama_sekolah' => $school->nama_sekolah,
                'nsm' => $school->nsm,
                'npsn' => $school->npsn,
                'jenjang' => $school->jenjang,
                'akreditasi' => $school->akreditasi,
                'timezone' => $school->timezone,
                'logo_url' => $school->logoUrl(),
            ] : null,
            'activePeriod' => $activePeriod !== null ? [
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
            'studentDemographics' => $isLeader ? $this->buildStudentDemographics($activePeriod) : null,
            'capabilities' => $capabilities,
            'approvalsSummary' => $approvalsSummary,
            'teacherSummary' => $teacherData['summary'],
            'teacherWorkspace' => $teacherData['workspace'],
            'studentSummary' => $studentData['summary'],
            'studentWorkspace' => $studentData['workspace'],
            'lan' => $lanInfo,
            'latestBackup' => $latestBackup,
            'financeSummary' => $financeSummary,
            'financeCashflow' => $financeCashflow,
            'recentTransactions' => $recentTransactions,
            'attendanceToday' => $attendanceToday,
            'attendanceTrend' => $attendanceTrend,
            'administrationStats' => $administrationStats,
            'upcomingAgendas' => $this->buildUpcomingAgendas($user, $canManageAdministration),
            'recentActivities' => $canViewAudit ? $this->buildRecentActivities() : [],
        ];
    }

    /**
     * @return array{
     *     total: int,
     *     male: int,
     *     female: int,
     *     average_age: float|null,
     *     unassigned_count: int,
     *     by_grade: list<array{tingkat: string, male: int, female: int, total: int}>,
     *     by_class: list<array{class_id: int, class_name: string, tingkat: string, male: int, female: int, total: int}>,
     *     by_age: list<array{age: int|null, label: string, male: int, female: int, total: int}>,
     * }
     */
    protected function buildStudentDemographics(?AcademicPeriod $activePeriod): array
    {
        $students = Student::query()
            ->where('status', 'aktif')
            ->get(['id', 'jenis_kelamin', 'tanggal_lahir']);

        $total = $students->count();
        $male = 0;
        $female = 0;
        $ageSum = 0;
        $ageCount = 0;

        /** @var array<string, array{age: int|null, label: string, male: int, female: int, total: int}> $ageBuckets */
        $ageBuckets = [];
        /** @var array<int, string> $genderByStudentId */
        $genderByStudentId = [];

        foreach ($students as $student) {
            $isMale = $student->jenis_kelamin === 'L';
            $genderByStudentId[$student->id] = $isMale ? 'L' : 'P';

            if ($isMale) {
                $male++;
            } else {
                $female++;
            }

            $age = $student->ageYears();
            if ($age !== null) {
                $ageSum += $age;
                $ageCount++;
                $bucketKey = (string) $age;
                $label = "{$age} tahun";
            } else {
                $bucketKey = 'unknown';
                $label = 'Belum diisi';
            }

            if (! isset($ageBuckets[$bucketKey])) {
                $ageBuckets[$bucketKey] = [
                    'age' => $age,
                    'label' => $label,
                    'male' => 0,
                    'female' => 0,
                    'total' => 0,
                ];
            }

            if ($isMale) {
                $ageBuckets[$bucketKey]['male']++;
            } else {
                $ageBuckets[$bucketKey]['female']++;
            }
            $ageBuckets[$bucketKey]['total']++;
        }

        uasort($ageBuckets, function (array $a, array $b): int {
            if ($a['age'] === null && $b['age'] === null) {
                return 0;
            }
            if ($a['age'] === null) {
                return 1;
            }
            if ($b['age'] === null) {
                return -1;
            }

            return $a['age'] <=> $b['age'];
        });

        $classesQuery = SchoolClass::query()
            ->when($activePeriod !== null, fn ($q) => $q->where('academic_period_id', $activePeriod->id))
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get(['id', 'nama', 'tingkat']);

        /** @var array<int, array{class_id: int, class_name: string, tingkat: string, male: int, female: int, total: int}> $classBuckets */
        $classBuckets = [];
        /** @var array<string, array{tingkat: string, male: int, female: int, total: int}> $gradeBuckets */
        $gradeBuckets = [];

        foreach ($classesQuery as $schoolClass) {
            $classBuckets[$schoolClass->id] = [
                'class_id' => $schoolClass->id,
                'class_name' => $schoolClass->nama,
                'tingkat' => (string) $schoolClass->tingkat,
                'male' => 0,
                'female' => 0,
                'total' => 0,
            ];

            $gradeKey = (string) $schoolClass->tingkat;
            if (! isset($gradeBuckets[$gradeKey])) {
                $gradeBuckets[$gradeKey] = [
                    'tingkat' => $gradeKey,
                    'male' => 0,
                    'female' => 0,
                    'total' => 0,
                ];
            }
        }

        $enrolledStudentIds = [];
        if ($classesQuery->isNotEmpty() && $genderByStudentId !== []) {
            $enrollments = ClassEnrollment::query()
                ->when($activePeriod !== null, fn ($q) => $q->where('academic_period_id', $activePeriod->id))
                ->whereIn('class_id', array_keys($classBuckets))
                ->whereIn('student_id', array_keys($genderByStudentId))
                ->get(['student_id', 'class_id']);

            foreach ($enrollments as $enrollment) {
                $sid = (int) $enrollment->student_id;
                $cid = (int) $enrollment->class_id;
                if (! isset($classBuckets[$cid], $genderByStudentId[$sid])) {
                    continue;
                }

                $enrolledStudentIds[$sid] = true;
                $isMale = $genderByStudentId[$sid] === 'L';
                $gradeKey = $classBuckets[$cid]['tingkat'];
                if (! isset($gradeBuckets[$gradeKey])) {
                    continue;
                }

                if ($isMale) {
                    $classBuckets[$cid]['male']++;
                    $gradeBuckets[$gradeKey]['male']++;
                } else {
                    $classBuckets[$cid]['female']++;
                    $gradeBuckets[$gradeKey]['female']++;
                }
                $classBuckets[$cid]['total']++;
                $gradeBuckets[$gradeKey]['total']++;
            }
        }

        uksort($gradeBuckets, fn (string $a, string $b): int => strnatcasecmp($a, $b));
        $sortedClasses = array_values($classBuckets);
        usort($sortedClasses, function (array $a, array $b): int {
            $gradeCmp = strnatcasecmp($a['tingkat'], $b['tingkat']);
            if ($gradeCmp !== 0) {
                return $gradeCmp;
            }

            return strnatcasecmp($a['class_name'], $b['class_name']);
        });

        return [
            'total' => $total,
            'male' => $male,
            'female' => $female,
            'average_age' => $ageCount > 0 ? round($ageSum / $ageCount, 1) : null,
            'unassigned_count' => max(0, $total - count($enrolledStudentIds)),
            'by_grade' => array_values($gradeBuckets),
            'by_class' => $sortedClasses,
            'by_age' => array_values($ageBuckets),
        ];
    }

    protected function greetingText(): string
    {
        $hour = now()->hour;

        return match (true) {
            $hour < 11 => 'Selamat pagi',
            $hour < 15 => 'Selamat siang',
            $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }

    protected function todayLabel(): string
    {
        $days = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $now = now();

        return sprintf(
            '%s, %d %s %d',
            $days[$now->dayOfWeekIso] ?? 'Hari ini',
            $now->day,
            $months[$now->month] ?? '',
            $now->year,
        );
    }

    /**
     * @param  list<string>  $roleSlugs
     * @return list<string>
     */
    protected function resolveRoleLabels(array $roleSlugs): array
    {
        $labels = [];
        foreach ($roleSlugs as $slug) {
            $enum = UserRole::tryFrom($slug);
            if ($enum !== null) {
                $labels[] = $enum->label();
            }
        }

        return $labels;
    }

    /**
     * @return array{total_balance: int, funds_count: int, unpaid_bills_count: int, unpaid_bills_amount: int, funds: list<array{id: int, code: string, name: string, balance: int}>}
     */
    protected function buildFinanceSummary(): array
    {
        $fundSummaries = $this->financeService->fundSummaries();
        $totalBalance = array_sum(array_column($fundSummaries, 'balance'));
        $unpaidQuery = StudentBill::query()->whereIn('status', ['unpaid', 'partial']);

        return [
            'total_balance' => (int) $totalBalance,
            'funds_count' => count($fundSummaries),
            'unpaid_bills_count' => (clone $unpaidQuery)->count(),
            'unpaid_bills_amount' => (int) ((clone $unpaidQuery)
                ->selectRaw('COALESCE(SUM(amount - discount_amount - paid_amount), 0) as total')
                ->value('total') ?? 0),
            'funds' => array_map(
                fn (array $f): array => [
                    'id' => (int) $f['id'],
                    'code' => (string) $f['code'],
                    'name' => (string) $f['name'],
                    'balance' => (int) $f['balance'],
                ],
                $fundSummaries,
            ),
        ];
    }

    /**
     * 6-month income vs expense cashflow trend (single grouped query).
     *
     * @return list<array{month: string, label: string, income: int, expense: int}>
     */
    protected function buildFinanceCashflow(): array
    {
        $start = now()->startOfMonth()->subMonths(5);
        $shortMonths = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];

        $buckets = [];
        for ($i = 0; $i < 6; $i++) {
            $m = (clone $start)->addMonths($i);
            $key = $m->format('Y-m');
            $buckets[$key] = [
                'month' => $key,
                'label' => ($shortMonths[$m->month] ?? $m->format('M')).' '.$m->format('y'),
                'income' => 0,
                'expense' => 0,
            ];
        }

        $rows = FinanceTransaction::query()
            ->whereDate('transaction_date', '>=', $start->toDateString())
            ->get(['transaction_date', 'type', 'amount']);

        foreach ($rows as $row) {
            $key = Carbon::parse($row->transaction_date)->format('Y-m');
            if (! isset($buckets[$key])) {
                continue;
            }
            if ($row->type === 'income') {
                $buckets[$key]['income'] += (int) round((float) $row->amount);
            } else {
                $buckets[$key]['expense'] += (int) round((float) $row->amount);
            }
        }

        return array_values($buckets);
    }

    /**
     * @return list<array{id: int, type: string, category: string, fund_name: string, amount: int, date: string, description: string|null}>
     */
    protected function buildRecentTransactions(): array
    {
        return array_values(FinanceTransaction::query()
            ->with('fund:id,name')
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (FinanceTransaction $tx): array => [
                'id' => $tx->id,
                'type' => $tx->type,
                'category' => $tx->category,
                'fund_name' => $tx->fund->name ?? 'Kas',
                'amount' => (int) round((float) $tx->amount),
                'date' => Carbon::parse($tx->transaction_date)->format('d/m/Y'),
                'description' => $tx->description,
            ])
            ->all());
    }

    /**
     * @return array{students_present: int, students_late: int, teachers_present: int, teachers_late: int}
     */
    protected function buildAttendanceToday(): array
    {
        $todayStr = now()->toDateString();

        return [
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
    }

    /**
     * 7-day student attendance trend (hadir vs terlambat).
     *
     * @return list<array{date: string, label: string, hadir: int, terlambat: int}>
     */
    protected function buildAttendanceTrend(): array
    {
        $start = now()->subDays(6)->startOfDay();
        $shortDays = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'];

        $buckets = [];
        for ($i = 0; $i < 7; $i++) {
            $d = (clone $start)->addDays($i);
            $key = $d->toDateString();
            $buckets[$key] = [
                'date' => $key,
                'label' => ($shortDays[$d->dayOfWeekIso] ?? '').' '.$d->format('d'),
                'hadir' => 0,
                'terlambat' => 0,
            ];
        }

        $rows = StudentAttendance::query()
            ->whereDate('date', '>=', $start->toDateString())
            ->whereIn('status', ['hadir', 'terlambat'])
            ->get(['date', 'status']);

        foreach ($rows as $row) {
            $key = Carbon::parse($row->date)->toDateString();
            if (! isset($buckets[$key])) {
                continue;
            }
            if ($row->status === 'hadir') {
                $buckets[$key]['hadir']++;
            } elseif ($row->status === 'terlambat') {
                $buckets[$key]['terlambat']++;
            }
        }

        return array_values($buckets);
    }

    /**
     * @return array{incoming_month: int, outgoing_month: int, pending_dispositions: int, pending_requests: int}
     */
    protected function buildAdministrationStats(User $user): array
    {
        $monthStart = now()->startOfMonth()->toDateString();

        return [
            'incoming_month' => IncomingLetter::query()->where('received_date', '>=', $monthStart)->count(),
            'outgoing_month' => OutgoingLetter::query()->where('letter_date', '>=', $monthStart)->count(),
            'pending_dispositions' => LetterDisposition::query()
                ->where('to_user_id', $user->id)
                ->where('status', '!=', 'completed')
                ->count(),
            'pending_requests' => LetterRequest::query()->where('status', 'pending')->count(),
        ];
    }

    /**
     * @return array{pending_leaves: int, pending_dispositions: int, pending_letter_requests: int}
     */
    protected function buildApprovalsSummary(User $user): array
    {
        return [
            'pending_leaves' => EmployeeLeave::query()->where('status', 'pending')->count(),
            'pending_dispositions' => LetterDisposition::query()
                ->where('to_user_id', $user->id)
                ->where('status', '!=', 'completed')
                ->count(),
            'pending_letter_requests' => LetterRequest::query()->where('status', 'pending')->count(),
        ];
    }

    /**
     * @return array{summary: array{classes_count: int, subjects_count: int, students_count: int, homeroom_class: string|null}, workspace: array<string, mixed>}
     */
    protected function buildTeacherData(User $user, ?AcademicPeriod $activePeriod): array
    {
        $teacherId = (int) ($user->teacher()->value('id') ?? 0);
        $periodId = (int) ($activePeriod->id ?? 0);

        $assignments = TeachingAssignment::query()
            ->where('teacher_id', $teacherId)
            ->when($periodId > 0, fn ($q) => $q->where('academic_period_id', $periodId))
            ->get(['class_id', 'subject_id']);

        $teacherClassIds = array_values($assignments->pluck('class_id')->unique()->map(fn ($id): int => (int) $id)->all());
        $homeroomClass = SchoolClass::query()
            ->where('wali_kelas_id', $teacherId)
            ->when($periodId > 0, fn ($q) => $q->where('academic_period_id', $periodId))
            ->value('nama');

        $todaySchedules = [];
        if ($teacherId > 0) {
            $todaySchedules = array_values(LessonSchedule::query()
                ->with(['schoolClass:id,nama', 'subject:id,nama'])
                ->where('teacher_id', $teacherId)
                ->where('day_of_week', now()->dayOfWeekIso)
                ->when($periodId > 0, fn ($q) => $q->where('academic_period_id', $periodId))
                ->orderBy('period_number')
                ->orderBy('start_time')
                ->get()
                ->map(fn (LessonSchedule $s): array => [
                    'id' => $s->id,
                    'period_number' => $s->period_number,
                    'start_time' => substr((string) $s->start_time, 0, 5),
                    'end_time' => substr((string) $s->end_time, 0, 5),
                    'class_name' => $s->schoolClass->nama ?? '—',
                    'subject_name' => $s->subject->nama ?? '—',
                    'room' => $s->room,
                ])
                ->all());
        }

        $allowedClassIds = $this->teacherScope->allowedClassIds($user, $periodId > 0 ? $periodId : null);
        $activeExams = [];
        if ($allowedClassIds === null || $allowedClassIds !== []) {
            $activeExams = array_values(CbtExam::query()
                ->with(['schoolClass:id,nama', 'subject:id,nama'])
                ->whereIn('status', ['active', 'published'])
                ->when($allowedClassIds !== null, fn ($q) => $q->whereIn('class_id', $allowedClassIds))
                ->orderBy('start_at')
                ->limit(4)
                ->get()
                ->map(fn (CbtExam $e): array => [
                    'id' => $e->id,
                    'title' => $e->title,
                    'status' => $e->status,
                    'class_name' => $e->schoolClass->nama ?? '—',
                    'subject_name' => $e->subject->nama ?? '—',
                    'token' => $e->token,
                    'start_display' => $e->start_at?->format('d/m H:i'),
                ])
                ->all());
        }

        $pendingDispositions = LetterDisposition::query()
            ->where('to_user_id', $user->id)
            ->where('status', '!=', 'completed')
            ->count();

        $pendingLeaves = $teacherId > 0
            ? EmployeeLeave::query()->where('teacher_id', $teacherId)->where('status', 'pending')->count()
            : 0;

        return [
            'summary' => [
                'classes_count' => count($teacherClassIds),
                'subjects_count' => $assignments->pluck('subject_id')->unique()->count(),
                'students_count' => count($teacherClassIds) > 0
                    ? ClassEnrollment::query()->whereIn('class_id', $teacherClassIds)->distinct()->count('student_id')
                    : 0,
                'homeroom_class' => is_string($homeroomClass) ? $homeroomClass : null,
            ],
            'workspace' => [
                'today_schedules' => $todaySchedules,
                'active_exams' => $activeExams,
                'pending_dispositions' => $pendingDispositions,
                'pending_leaves' => $pendingLeaves,
            ],
        ];
    }

    /**
     * @return array{summary: array<string, mixed>|null, workspace: array<string, mixed>|null}
     */
    protected function buildStudentData(User $user, ?AcademicPeriod $activePeriod): array
    {
        $student = Student::query()->where('user_id', $user->id)->first();
        if ($student === null) {
            return ['summary' => null, 'workspace' => null];
        }

        $periodId = (int) ($activePeriod->id ?? 0);
        $classId = ClassEnrollment::query()
            ->where('student_id', $student->id)
            ->when($periodId > 0, fn ($q) => $q->where('academic_period_id', $periodId))
            ->orderByDesc('id')
            ->value('class_id');
        $classIdInt = $classId !== null ? (int) $classId : null;

        $attendanceCounts = StudentAttendance::query()
            ->where('student_id', $student->id)
            ->whereBetween('date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $bills = StudentBill::query()
            ->where('student_id', $student->id)
            ->whereIn('status', ['unpaid', 'partial']);

        $todaySchedules = [];
        $activeExams = [];
        $upcomingAssignments = [];

        if ($classIdInt !== null) {
            $todaySchedules = array_values(LessonSchedule::query()
                ->with(['subject:id,nama', 'teacher:id,nama'])
                ->where('class_id', $classIdInt)
                ->where('day_of_week', now()->dayOfWeekIso)
                ->when($periodId > 0, fn ($q) => $q->where('academic_period_id', $periodId))
                ->orderBy('period_number')
                ->orderBy('start_time')
                ->get()
                ->map(fn (LessonSchedule $s): array => [
                    'id' => $s->id,
                    'period_number' => $s->period_number,
                    'start_time' => substr((string) $s->start_time, 0, 5),
                    'end_time' => substr((string) $s->end_time, 0, 5),
                    'subject_name' => $s->subject->nama ?? '—',
                    'teacher_name' => $s->teacher->nama ?? '—',
                    'room' => $s->room,
                ])
                ->all());

            $activeExams = array_values(CbtExam::query()
                ->with('subject:id,nama')
                ->where('class_id', $classIdInt)
                ->whereIn('status', ['active', 'published'])
                ->orderBy('start_at')
                ->limit(4)
                ->get()
                ->map(fn (CbtExam $e): array => [
                    'id' => $e->id,
                    'title' => $e->title,
                    'status' => $e->status,
                    'subject_name' => $e->subject->nama ?? '—',
                    'duration_minutes' => $e->duration_minutes,
                    'start_display' => $e->start_at?->format('d/m H:i'),
                ])
                ->all());

            $assignments = LmsAssignment::query()
                ->with('subject:id,nama')
                ->where('class_id', $classIdInt)
                ->when($periodId > 0, fn ($q) => $q->where('academic_period_id', $periodId))
                ->orderByRaw('due_at IS NULL, due_at ASC')
                ->limit(5)
                ->get();

            $submittedIds = $assignments->isNotEmpty()
                ? LmsSubmission::query()
                    ->where('student_id', $student->id)
                    ->whereIn('assignment_id', $assignments->pluck('id'))
                    ->pluck('assignment_id')
                    ->map(fn ($id): int => (int) $id)
                    ->all()
                : [];

            $upcomingAssignments = array_values($assignments
                ->map(fn (LmsAssignment $a): array => [
                    'id' => $a->id,
                    'title' => $a->title,
                    'subject_name' => $a->subject->nama ?? '—',
                    'due_display' => $a->due_at?->format('d/m/Y H:i'),
                    'submitted' => in_array($a->id, $submittedIds, true),
                ])
                ->all());
        }

        return [
            'summary' => [
                'class_name' => $classIdInt !== null
                    ? SchoolClass::query()->whereKey($classIdInt)->value('nama')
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
            ],
            'workspace' => [
                'today_schedules' => $todaySchedules,
                'active_exams' => $activeExams,
                'upcoming_assignments' => $upcomingAssignments,
            ],
        ];
    }

    /**
     * @return list<array{id: int, title: string, category: string, start_display: string, location: string|null}>
     */
    protected function buildUpcomingAgendas(?User $user, bool $canManageAdministration): array
    {
        $allowedVisibilities = ['all'];
        if ($user !== null && ! $user->hasRole(UserRole::Siswa)) {
            $allowedVisibilities = $canManageAdministration
                ? ['all', 'staff_only', 'leaders_only']
                : ['all', 'staff_only'];
        }

        return array_values(SchoolAgenda::query()
            ->whereIn('visibility', $allowedVisibilities)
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
            ->all());
    }

    /**
     * @return list<array{id: int, action: string, module: string, user_name: string, created_at: string}>
     */
    protected function buildRecentActivities(): array
    {
        return array_values(AuditLog::query()
            ->with('user:id,name')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(fn (AuditLog $log): array => [
                'id' => $log->id,
                'action' => $log->action,
                'module' => $log->module,
                'user_name' => $log->user->name ?? 'Sistem',
                'created_at' => $log->created_at->format('Y-m-d H:i'),
            ])
            ->all());
    }
}
