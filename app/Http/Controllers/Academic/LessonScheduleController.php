<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\ClassEnrollment;
use App\Models\LessonSchedule;
use App\Models\SchoolClass;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\AuditService;
use App\Services\LetterheadService;
use App\Services\ScheduleService;
use App\Services\TeacherScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class LessonScheduleController extends Controller
{
    public function __construct(
        private readonly ScheduleService $scheduleService,
        private readonly LetterheadService $letterhead,
        private readonly AuditService $audit,
        private readonly TeacherScopeService $scope,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $canManage = $this->canManage($user);
        $activePeriod = AcademicPeriod::active();
        $periodId = $request->integer('period_id') ?: ($activePeriod->id ?? 0);

        $classId = $request->integer('class_id');
        $teacherId = $request->integer('teacher_id');
        $allowedClassIds = $this->scope->allowedClassIds($user, $periodId);

        if ($allowedClassIds !== null && $classId > 0 && ! in_array($classId, $allowedClassIds, true)) {
            $classId = 0;
        }

        if ($user !== null && $user->hasRole(UserRole::Siswa)) {
            $studentId = Student::query()->where('user_id', $user->id)->value('id');
            if (is_numeric($studentId)) {
                $enrolledClassId = ClassEnrollment::query()
                    ->where('student_id', (int) $studentId)
                    ->when($periodId > 0, fn ($q) => $q->where('academic_period_id', $periodId))
                    ->orderByDesc('id')
                    ->value('class_id');
                $classId = is_numeric($enrolledClassId) ? (int) $enrolledClassId : -1;
            }
            $teacherId = 0;
        } elseif ($user !== null && $user->hasRole(UserRole::Teacher) && ! $canManage && ! $user->hasRole(UserRole::Headmaster) && $classId === 0 && $teacherId === 0) {
            $myTeacherId = Teacher::query()->where('user_id', $user->id)->value('id');
            if (is_numeric($myTeacherId)) {
                $teacherId = (int) $myTeacherId;
            }
        }

        $schedules = LessonSchedule::query()
            ->when($periodId > 0, fn ($q) => $q->where('academic_period_id', $periodId))
            ->when($classId !== 0, fn ($q) => $q->where('class_id', $classId))
            ->when($teacherId > 0, fn ($q) => $q->where('teacher_id', $teacherId))
            ->with(['schoolClass:id,nama', 'subject:id,kode,nama', 'teacher:id,nama'])
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get()
            ->map(fn (LessonSchedule $s): array => [
                'id' => $s->id,
                'academic_period_id' => $s->academic_period_id,
                'teaching_assignment_id' => $s->teaching_assignment_id,
                'class_id' => $s->class_id,
                'class_name' => $s->schoolClass->nama,
                'subject_id' => $s->subject_id,
                'subject_name' => $s->subject->nama,
                'subject_code' => $s->subject->kode,
                'teacher_id' => $s->teacher_id,
                'teacher_name' => $s->teacher->nama,
                'day_of_week' => $s->day_of_week,
                'day_label' => $this->scheduleService->dayLabel($s->day_of_week),
                'period_number' => $s->period_number,
                'start_time' => $s->start_time,
                'end_time' => $s->end_time,
                'room' => $s->room,
            ]);

        return Inertia::render('academic/schedules/index', [
            'schedules' => $schedules,
            'days' => $this->scheduleService->dayOptions(),
            'periods' => AcademicPeriod::query()
                ->orderByDesc('is_active')
                ->orderByDesc('tahun_ajaran')
                ->get(['id', 'tahun_ajaran', 'semester', 'is_active']),
            'selectedPeriodId' => $periodId ?: null,
            'selectedClassId' => $classId > 0 ? $classId : null,
            'selectedTeacherId' => $teacherId > 0 ? $teacherId : null,
            'classes' => SchoolClass::query()
                ->when($periodId > 0, fn ($q) => $q->where('academic_period_id', $periodId))
                ->when($allowedClassIds !== null, fn ($q) => $q->whereIn('id', $allowedClassIds))
                ->orderBy('tingkat')
                ->orderBy('nama')
                ->get(['id', 'nama', 'tingkat']),
            'subjects' => Subject::query()->orderBy('nama')->get(['id', 'kode', 'nama']),
            'teachers' => Teacher::query()->where('status', 'aktif')->orderBy('nama')->get(['id', 'nama']),
            'assignments' => $canManage
                ? TeachingAssignment::query()
                    ->when($periodId > 0, fn ($q) => $q->where('academic_period_id', $periodId))
                    ->with(['schoolClass:id,nama', 'subject:id,nama', 'teacher:id,nama'])
                    ->get()
                    ->map(fn (TeachingAssignment $ta): array => [
                        'id' => $ta->id,
                        'class_id' => $ta->class_id,
                        'subject_id' => $ta->subject_id,
                        'teacher_id' => $ta->teacher_id,
                        'label' => "{$ta->schoolClass->nama} — {$ta->subject->nama} ({$ta->teacher->nama})",
                    ])
                : [],
            'canManage' => $canManage,
            'isStudent' => $user !== null && $user->hasRole(UserRole::Siswa),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'teaching_assignment_id' => ['nullable', 'integer', 'exists:teaching_assignments,id'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['required', 'integer', 'exists:teachers,id'],
            'day_of_week' => ['required', 'integer', 'min:1', 'max:6'],
            'period_number' => ['required', 'integer', 'min:1', 'max:12'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room' => ['nullable', 'string', 'max:60'],
        ], [
            'end_time.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
        ]);

        $conflict = $this->scheduleService->findConflict(
            academicPeriodId: (int) $validated['academic_period_id'],
            classId: (int) $validated['class_id'],
            teacherId: (int) $validated['teacher_id'],
            dayOfWeek: (int) $validated['day_of_week'],
            startTime: $validated['start_time'],
            endTime: $validated['end_time'],
        );

        if ($conflict !== null) {
            return back()->withErrors(['start_time' => $conflict]);
        }

        $schedule = LessonSchedule::query()->create($validated);
        $this->audit->record('create', 'academic', $schedule, null, $schedule->only([
            'class_id',
            'subject_id',
            'teacher_id',
            'day_of_week',
            'start_time',
            'end_time',
        ]));

        return back()->with('status', 'Jadwal pelajaran berhasil ditambahkan.');
    }

    public function destroy(Request $request, LessonSchedule $lessonSchedule): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $this->audit->record('delete', 'academic', $lessonSchedule, $lessonSchedule->only([
            'class_id',
            'subject_id',
            'day_of_week',
            'start_time',
        ]), null);

        $lessonSchedule->delete();

        return back()->with('status', 'Jadwal pelajaran telah dihapus.');
    }

    public function print(Request $request): HttpResponse
    {
        $activePeriod = AcademicPeriod::active();
        $periodId = $request->integer('period_id') ?: ($activePeriod->id ?? 0);
        $classId = $request->integer('class_id');
        $teacherId = $request->integer('teacher_id');

        $user = $request->user();
        $allowedClassIds = $this->scope->allowedClassIds($user, $periodId);

        if ($allowedClassIds !== null) {
            if ($classId > 0 && ! in_array($classId, $allowedClassIds, true)) {
                abort(403, 'Anda hanya dapat mencetak jadwal kelas yang Anda ampu.');
            }

            $myTeacherId = $this->scope->teacherId($user);
            $teacherId = $myTeacherId ?? 0;
        }

        $schedules = LessonSchedule::query()
            ->when($periodId > 0, fn ($q) => $q->where('academic_period_id', $periodId))
            ->when($classId > 0, fn ($q) => $q->where('class_id', $classId))
            ->when($teacherId > 0, fn ($q) => $q->where('teacher_id', $teacherId))
            ->with(['schoolClass:id,nama', 'subject:id,kode,nama', 'teacher:id,nama'])
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get()
            ->groupBy('day_of_week');

        $school = SchoolProfile::current();
        $subtitle = 'Semua Kelas';
        if ($classId > 0) {
            $cls = SchoolClass::query()->find($classId);
            if ($cls !== null) {
                $subtitle = 'Kelas '.$cls->nama;
            }
        } elseif ($teacherId > 0) {
            $tch = Teacher::query()->find($teacherId);
            if ($tch !== null) {
                $subtitle = 'Guru: '.$tch->nama;
            }
        }

        return response()->view('pdf.schedule-print', [
            'letterhead' => $this->letterhead->getConfig($school),
            'days' => ScheduleService::DAY_NAMES,
            'schedulesByDay' => $schedules,
            'periodLabel' => $activePeriod ? "{$activePeriod->tahun_ajaran} ({$activePeriod->semester})" : '-',
            'subtitle' => $subtitle,
        ]);
    }

    private function canManage(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole([
            UserRole::SuperAdmin,
            UserRole::Operator,
            UserRole::HeadOfAdministration,
        ]);
    }

    private function ensureCanManage(?User $user): void
    {
        if (! $this->canManage($user)) {
            abort(403, 'Anda tidak memiliki izin mengelola jadwal pelajaran.');
        }
    }
}
