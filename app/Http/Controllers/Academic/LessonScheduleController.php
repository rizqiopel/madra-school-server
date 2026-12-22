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
use App\Services\AutoScheduleGeneratorService;
use App\Services\LetterheadService;
use App\Services\ScheduleService;
use App\Services\ScheduleTimeSlotService;
use App\Services\TeacherScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class LessonScheduleController extends Controller
{
    public function __construct(
        private readonly ScheduleService $scheduleService,
        private readonly ScheduleTimeSlotService $timeSlotService,
        private readonly AutoScheduleGeneratorService $autoGenerator,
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

        if ($user !== null && $user->hasRole(UserRole::Siswa) && ! $this->scope->bypasses($user)) {
            $studentId = Student::query()->where('user_id', $user->id)->value('id');
            if (is_numeric($studentId)) {
                $enrolledClassId = ClassEnrollment::query()
                    ->where('student_id', (int) $studentId)
                    ->when($periodId > 0, fn ($q) => $q->where('academic_period_id', $periodId))
                    ->orderByDesc('id')
                    ->value('class_id');
                $classId = is_numeric($enrolledClassId) ? (int) $enrolledClassId : -1;
            } else {
                $classId = -1;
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

        $timeSlotsConfig = $this->timeSlotService->getConfig();

        $occupancy = [];
        $scheduledCountByPair = [];
        if ($canManage && $periodId > 0) {
            $allPeriodSchedules = LessonSchedule::query()
                ->where('academic_period_id', $periodId)
                ->with(['schoolClass:id,nama', 'subject:id,nama'])
                ->get(['id', 'class_id', 'subject_id', 'teacher_id', 'day_of_week', 'period_number', 'start_time', 'end_time']);

            foreach ($allPeriodSchedules as $row) {
                $pairKey = "{$row->class_id}:{$row->subject_id}";
                $scheduledCountByPair[$pairKey] = ($scheduledCountByPair[$pairKey] ?? 0) + 1;
                $occupancy[] = [
                    'id' => $row->id,
                    'class_id' => $row->class_id,
                    'class_name' => $row->schoolClass->nama,
                    'subject_name' => $row->subject->nama,
                    'teacher_id' => $row->teacher_id,
                    'day_of_week' => $row->day_of_week,
                    'period_number' => $row->period_number,
                    'start_time' => $row->start_time,
                    'end_time' => $row->end_time,
                ];
            }
        }

        $teachers = Teacher::query()
            ->where('status', 'aktif')
            ->orderBy('nama')
            ->get(['id', 'nama', 'available_days'])
            ->map(fn (Teacher $t): array => [
                'id' => $t->id,
                'nama' => $t->nama,
                'available_days' => $t->normalizedAvailableDays(),
            ]);

        return Inertia::render('academic/schedules/index', [
            'schedules' => $schedules,
            'occupancy' => $occupancy,
            'timeSlotsConfig' => $timeSlotsConfig,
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
            'teachers' => $teachers,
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
                        'hours_per_week' => $ta->hours_per_week,
                        'scheduled_hours' => $scheduledCountByPair["{$ta->class_id}:{$ta->subject_id}"] ?? 0,
                        'label' => "{$ta->schoolClass->nama} — {$ta->subject->nama} ({$ta->teacher->nama})",
                    ])
                : [],
            'canManage' => $canManage,
            'isStudent' => $user !== null && $user->hasRole(UserRole::Siswa),
            'status' => $request->session()->get('status'),
            'generationResult' => $request->session()->get('generationResult'),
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
            'period_number' => ['required_without:period_numbers', 'integer', 'min:1', 'max:16'],
            'period_numbers' => ['sometimes', 'array', 'min:1'],
            'period_numbers.*' => ['integer', 'min:1', 'max:16'],
            'start_time' => ['required_without:period_numbers', 'date_format:H:i'],
            'end_time' => ['required_without:period_numbers', 'date_format:H:i', 'after:start_time'],
            'room' => ['nullable', 'string', 'max:60'],
        ], [
            'end_time.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
        ]);

        $dayOfWeek = (int) $validated['day_of_week'];
        $teacherId = (int) $validated['teacher_id'];
        $classId = (int) $validated['class_id'];
        $periodId = (int) $validated['academic_period_id'];

        $availabilityError = $this->scheduleService->checkTeacherAvailability($teacherId, $dayOfWeek);
        if ($availabilityError !== null) {
            return back()->withErrors(['teacher_id' => $availabilityError]);
        }

        // Build list of slots to insert (supports multi-period selection from grid or single manual entry)
        /** @var list<array{period_number: int, start_time: string, end_time: string}> $slotsToCreate */
        $slotsToCreate = [];
        if (isset($validated['period_numbers']) && is_array($validated['period_numbers'])) {
            $config = $this->timeSlotService->getConfig();
            foreach (array_unique(array_map('intval', $validated['period_numbers'])) as $pNum) {
                $slotDef = $this->timeSlotService->findLessonSlot($dayOfWeek, $pNum, $config);
                if ($slotDef === null) {
                    return back()->withErrors([
                        'period_numbers' => "Jam ke-{$pNum} tidak tersedia pada hari ".$this->scheduleService->dayLabel($dayOfWeek).'.',
                    ]);
                }

                $slotsToCreate[] = [
                    'period_number' => $pNum,
                    'start_time' => $slotDef['start_time'],
                    'end_time' => $slotDef['end_time'],
                ];
            }
        } else {
            $slotsToCreate[] = [
                'period_number' => (int) $validated['period_number'],
                'start_time' => (string) $validated['start_time'],
                'end_time' => (string) $validated['end_time'],
            ];
        }

        foreach ($slotsToCreate as $slot) {
            $conflict = $this->scheduleService->findConflict(
                academicPeriodId: $periodId,
                classId: $classId,
                teacherId: $teacherId,
                dayOfWeek: $dayOfWeek,
                startTime: $slot['start_time'],
                endTime: $slot['end_time'],
            );

            if ($conflict !== null) {
                return back()->withErrors(['start_time' => $conflict]);
            }
        }

        DB::transaction(function () use ($validated, $slotsToCreate, $periodId, $classId, $teacherId, $dayOfWeek): void {
            foreach ($slotsToCreate as $slot) {
                $schedule = LessonSchedule::query()->create([
                    'academic_period_id' => $periodId,
                    'teaching_assignment_id' => $validated['teaching_assignment_id'] ?? null,
                    'class_id' => $classId,
                    'subject_id' => (int) $validated['subject_id'],
                    'teacher_id' => $teacherId,
                    'day_of_week' => $dayOfWeek,
                    'period_number' => $slot['period_number'],
                    'start_time' => $slot['start_time'],
                    'end_time' => $slot['end_time'],
                    'room' => $validated['room'] ?? null,
                ]);

                $this->audit->record('create', 'academic', $schedule, null, $schedule->only([
                    'class_id',
                    'subject_id',
                    'teacher_id',
                    'day_of_week',
                    'start_time',
                    'end_time',
                ]));
            }
        });

        $count = count($slotsToCreate);
        $message = $count > 1
            ? "{$count} slot jadwal pelajaran berhasil ditambahkan."
            : 'Jadwal pelajaran berhasil ditambahkan.';

        return back()->with('status', $message);
    }

    public function update(Request $request, LessonSchedule $lessonSchedule): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'teaching_assignment_id' => ['nullable', 'integer', 'exists:teaching_assignments,id'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['required', 'integer', 'exists:teachers,id'],
            'day_of_week' => ['required', 'integer', 'min:1', 'max:6'],
            'period_number' => ['required', 'integer', 'min:1', 'max:16'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room' => ['nullable', 'string', 'max:60'],
        ], [
            'end_time.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
        ]);

        $availabilityError = $this->scheduleService->checkTeacherAvailability(
            (int) $validated['teacher_id'],
            (int) $validated['day_of_week'],
        );
        if ($availabilityError !== null) {
            return back()->withErrors(['teacher_id' => $availabilityError]);
        }

        $conflict = $this->scheduleService->findConflict(
            academicPeriodId: $lessonSchedule->academic_period_id,
            classId: (int) $validated['class_id'],
            teacherId: (int) $validated['teacher_id'],
            dayOfWeek: (int) $validated['day_of_week'],
            startTime: $validated['start_time'],
            endTime: $validated['end_time'],
            ignoreScheduleId: $lessonSchedule->id,
        );

        if ($conflict !== null) {
            return back()->withErrors(['start_time' => $conflict]);
        }

        $lessonSchedule->update($validated);
        $this->audit->record('update', 'academic', $lessonSchedule, null, $lessonSchedule->only([
            'class_id',
            'subject_id',
            'teacher_id',
            'day_of_week',
            'start_time',
            'end_time',
        ]));

        return back()->with('status', 'Jadwal pelajaran berhasil diperbarui.');
    }

    public function updateTimeSlots(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'active_days' => ['required', 'array', 'min:1'],
            'active_days.*' => ['integer', 'min:1', 'max:6'],
            'regular_slots' => ['required', 'array', 'min:1'],
            'regular_slots.*.label' => ['nullable', 'string', 'max:80'],
            'regular_slots.*.type' => ['required', 'in:lesson,break,ceremony'],
            'regular_slots.*.start_time' => ['required', 'date_format:H:i'],
            'regular_slots.*.end_time' => ['required', 'date_format:H:i'],
            'friday_slots' => ['required', 'array', 'min:1'],
            'friday_slots.*.label' => ['nullable', 'string', 'max:80'],
            'friday_slots.*.type' => ['required', 'in:lesson,break,ceremony'],
            'friday_slots.*.start_time' => ['required', 'date_format:H:i'],
            'friday_slots.*.end_time' => ['required', 'date_format:H:i'],
        ]);

        $saved = $this->timeSlotService->saveConfig($validated);

        $this->audit->record('update', 'academic', null, null, [
            'action' => 'schedule_time_slots_update',
            'active_days' => $saved['active_days'],
            'regular_count' => count($saved['regular_slots']),
            'friday_count' => count($saved['friday_slots']),
        ]);

        return back()->with('status', 'Pengaturan slot jam pelajaran (termasuk jadwal hari Jumat) berhasil disimpan.');
    }

    public function generate(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'clear_existing' => ['sometimes', 'boolean'],
        ]);

        $periodId = (int) $validated['academic_period_id'];
        $clearExisting = (bool) ($validated['clear_existing'] ?? false);

        $result = $this->autoGenerator->generate($periodId, $clearExisting);

        $this->audit->record('create', 'academic', null, null, [
            'action' => 'schedule_auto_generate',
            'academic_period_id' => $periodId,
            'clear_existing' => $clearExisting,
            'placed_slots' => $result['placed_slots'],
            'total_required_slots' => $result['total_required_slots'],
            'unplaced_count' => count($result['unplaced']),
        ]);

        $unplacedCount = count($result['unplaced']);
        $message = $unplacedCount === 0
            ? "Generator jadwal selesai: {$result['placed_slots']} slot berhasil disusun tanpa bentrok."
            : "Generator jadwal selesai: {$result['placed_slots']}/{$result['total_required_slots']} slot tersusun, {$unplacedCount} tugas mengajar masih memiliki sisa JP.";

        return back()
            ->with('status', $message)
            ->with('generationResult', $result);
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
        $selectedPeriod = $periodId > 0 ? AcademicPeriod::query()->find($periodId) : $activePeriod;
        $classId = $request->integer('class_id');
        $teacherId = $request->integer('teacher_id');

        $user = $request->user();

        if (! $this->scope->bypasses($user)) {
            if ($user === null) {
                abort(403);
            }

            if ($user->hasRole(UserRole::Siswa)) {
                $studentId = Student::query()->where('user_id', $user->id)->value('id');
                $enrolledClassId = is_numeric($studentId)
                    ? ClassEnrollment::query()
                        ->where('student_id', (int) $studentId)
                        ->when($periodId > 0, fn ($q) => $q->where('academic_period_id', $periodId))
                        ->orderByDesc('id')
                        ->value('class_id')
                    : null;
                $resolvedClassId = is_numeric($enrolledClassId) ? (int) $enrolledClassId : null;

                if ($classId > 0 && $classId !== $resolvedClassId) {
                    abort(403, 'Anda hanya dapat mencetak jadwal kelas Anda sendiri.');
                }

                $classId = $resolvedClassId ?? -1;
                $teacherId = 0;
            } elseif ($user->hasRole(UserRole::Teacher)) {
                $allowedClassIds = $this->scope->allowedClassIds($user, $periodId) ?? [];
                $myTeacherId = $this->scope->teacherId($user);

                if ($classId > 0) {
                    if (! in_array($classId, $allowedClassIds, true)) {
                        abort(403, 'Anda hanya dapat mencetak jadwal kelas yang Anda ampu.');
                    }

                    if ($this->scope->isHomeroomOf($user, $classId, $periodId)) {
                        $teacherId = ($myTeacherId !== null && $teacherId === $myTeacherId) ? $myTeacherId : 0;
                    } else {
                        $teacherId = $myTeacherId ?? -1;
                    }
                } else {
                    $teacherId = $myTeacherId ?? -1;
                }
            } else {
                abort(403, 'Anda tidak memiliki izin mencetak jadwal pelajaran.');
            }
        }

        $schedules = LessonSchedule::query()
            ->when($periodId > 0, fn ($q) => $q->where('academic_period_id', $periodId))
            ->when($classId !== 0, fn ($q) => $q->where('class_id', $classId))
            ->when($teacherId !== 0, fn ($q) => $q->where('teacher_id', $teacherId))
            ->with(['schoolClass:id,nama', 'subject:id,kode,nama', 'teacher:id,nama'])
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get()
            ->groupBy('day_of_week');

        $school = SchoolProfile::current();
        $subtitle = 'Semua Kelas';
        if ($classId < 0 || $teacherId < 0) {
            $subtitle = 'Belum Ada Jadwal';
        } elseif ($classId > 0) {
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

        $timeSlotsConfig = $this->timeSlotService->getConfig();
        $activeDaysMap = [];
        foreach ($timeSlotsConfig['active_days'] as $dayNum) {
            if (isset(ScheduleService::DAY_NAMES[$dayNum])) {
                $activeDaysMap[$dayNum] = ScheduleService::DAY_NAMES[$dayNum];
            }
        }

        return response()->view('pdf.schedule-print', [
            'letterhead' => $this->letterhead->getConfig($school),
            'days' => $activeDaysMap !== [] ? $activeDaysMap : ScheduleService::DAY_NAMES,
            'schedulesByDay' => $schedules,
            'periodLabel' => $selectedPeriod ? "{$selectedPeriod->tahun_ajaran} ({$selectedPeriod->semester})" : '-',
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
