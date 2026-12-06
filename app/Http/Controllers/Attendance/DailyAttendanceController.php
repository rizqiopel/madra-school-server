<?php

namespace App\Http\Controllers\Attendance;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\ClassEnrollment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DailyAttendanceController extends Controller
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $isStudent = $user !== null && $user->hasRole(UserRole::Siswa);
        $date = trim((string) $request->query('date', now()->toDateString()));
        $tab = (string) $request->query('tab', 'students');
        $activePeriod = AcademicPeriod::active();

        if ($isStudent) {
            $studentId = Student::query()->where('user_id', $user->id)->value('id');
            $history = is_numeric($studentId)
                ? StudentAttendance::query()
                    ->where('student_id', (int) $studentId)
                    ->orderByDesc('date')
                    ->limit(30)
                    ->get()
                    ->map(fn (StudentAttendance $a): array => [
                        'id' => $a->id,
                        'date' => $a->date->format('Y-m-d'),
                        'status' => $a->status,
                        'check_in' => $a->check_in_at?->format('H:i'),
                        'check_out' => $a->check_out_at?->format('H:i'),
                        'method' => $a->method,
                        'note' => $a->note,
                    ])
                : [];

            return Inertia::render('attendance/daily/index', [
                'isStudent' => true,
                'myHistory' => $history,
                'date' => $date,
                'tab' => 'students',
                'classes' => [],
                'selectedClassId' => null,
                'studentRows' => [],
                'teacherRows' => [],
                'canEditStudents' => false,
                'canEditTeachers' => false,
                'status' => $request->session()->get('status'),
            ]);
        }

        $classes = SchoolClass::query()
            ->when($activePeriod !== null, fn ($q) => $q->where('academic_period_id', $activePeriod->id))
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get(['id', 'nama', 'tingkat']);

        $selectedClassId = $request->integer('class_id') ?: ($classes->first()->id ?? 0);

        $studentRows = [];
        if ($selectedClassId > 0) {
            $studentIds = ClassEnrollment::query()
                ->where('class_id', $selectedClassId)
                ->pluck('student_id');

            $students = Student::query()
                ->where('status', 'aktif')
                ->whereIn('id', $studentIds)
                ->orderBy('nama')
                ->get(['id', 'nama', 'nism', 'nisn']);

            $existing = StudentAttendance::query()
                ->whereDate('date', $date)
                ->whereIn('student_id', $students->pluck('id'))
                ->get()
                ->keyBy('student_id');

            foreach ($students as $s) {
                $rec = $existing->get($s->id);
                $studentRows[] = [
                    'student_id' => $s->id,
                    'name' => $s->nama,
                    'identifier' => $s->nism ?: $s->nisn,
                    'status' => $rec !== null ? $rec->status : 'hadir',
                    'recorded' => $rec !== null,
                    'check_in' => $rec?->check_in_at?->format('H:i'),
                    'check_out' => $rec?->check_out_at?->format('H:i'),
                    'method' => $rec?->method,
                    'note' => $rec->note ?? '',
                ];
            }
        }

        $teachers = Teacher::query()
            ->where('status', 'aktif')
            ->orderBy('nama')
            ->get(['id', 'nama', 'nip', 'jabatan']);

        $existingTeachers = TeacherAttendance::query()
            ->whereDate('date', $date)
            ->whereIn('teacher_id', $teachers->pluck('id'))
            ->get()
            ->keyBy('teacher_id');

        $teacherRows = [];
        foreach ($teachers as $t) {
            $rec = $existingTeachers->get($t->id);
            $teacherRows[] = [
                'teacher_id' => $t->id,
                'name' => $t->nama,
                'identifier' => $t->nip ?: 'GTK-'.$t->id,
                'jabatan' => $t->jabatan ?: 'Guru / Tendik',
                'status' => $rec !== null ? $rec->status : 'hadir',
                'recorded' => $rec !== null,
                'check_in' => $rec?->check_in_at?->format('H:i'),
                'check_out' => $rec?->check_out_at?->format('H:i'),
                'method' => $rec?->method,
                'note' => $rec->note ?? '',
            ];
        }

        return Inertia::render('attendance/daily/index', [
            'isStudent' => false,
            'myHistory' => [],
            'date' => $date,
            'tab' => in_array($tab, ['students', 'teachers'], true) ? $tab : 'students',
            'classes' => $classes,
            'selectedClassId' => $selectedClassId ?: null,
            'studentRows' => $studentRows,
            'teacherRows' => $teacherRows,
            'canEditStudents' => $this->canEditStudents($user),
            'canEditTeachers' => $this->canEditTeachers($user),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function saveStudents(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $this->canEditStudents($user)) {
            abort(403, 'Anda tidak memiliki izin menyimpan presensi siswa.');
        }

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'entries.*.status' => ['required', 'in:hadir,terlambat,sakit,izin,alpa'],
            'entries.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        $activePeriod = AcademicPeriod::active();
        $date = $validated['date'];
        $classId = (int) $validated['class_id'];

        DB::transaction(function () use ($validated, $activePeriod, $date, $classId, $user): void {
            foreach ($validated['entries'] as $entry) {
                $existing = StudentAttendance::query()
                    ->where('student_id', (int) $entry['student_id'])
                    ->whereDate('date', $date)
                    ->first();

                if ($existing !== null) {
                    $existing->update([
                        'status' => $entry['status'],
                        'note' => $entry['note'] ?? null,
                        'recorded_by' => $user?->id,
                    ]);
                } else {
                    StudentAttendance::query()->create([
                        'student_id' => (int) $entry['student_id'],
                        'class_id' => $classId,
                        'academic_period_id' => $activePeriod?->id,
                        'date' => $date,
                        'status' => $entry['status'],
                        'check_in_at' => in_array($entry['status'], ['hadir', 'terlambat'], true) ? now() : null,
                        'method' => 'manual',
                        'note' => $entry['note'] ?? null,
                        'recorded_by' => $user?->id,
                    ]);
                }
            }
        });

        $this->audit->record('update', 'attendance', null, null, [
            'type' => 'daily_students',
            'date' => $date,
            'class_id' => $classId,
            'count' => count($validated['entries']),
        ]);

        return back()->with('status', 'Presensi harian siswa berhasil disimpan.');
    }

    public function saveTeachers(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $this->canEditTeachers($user)) {
            abort(403, 'Anda tidak memiliki izin menyimpan presensi GTK.');
        }

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.teacher_id' => ['required', 'integer', 'exists:teachers,id'],
            'entries.*.status' => ['required', 'in:hadir,terlambat,sakit,izin,alpa,dinas_luar'],
            'entries.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        $activePeriod = AcademicPeriod::active();
        $date = $validated['date'];

        DB::transaction(function () use ($validated, $activePeriod, $date, $user): void {
            foreach ($validated['entries'] as $entry) {
                $existing = TeacherAttendance::query()
                    ->where('teacher_id', (int) $entry['teacher_id'])
                    ->whereDate('date', $date)
                    ->first();

                if ($existing !== null) {
                    $existing->update([
                        'status' => $entry['status'],
                        'note' => $entry['note'] ?? null,
                        'recorded_by' => $user?->id,
                    ]);
                } else {
                    TeacherAttendance::query()->create([
                        'teacher_id' => (int) $entry['teacher_id'],
                        'academic_period_id' => $activePeriod?->id,
                        'date' => $date,
                        'status' => $entry['status'],
                        'check_in_at' => in_array($entry['status'], ['hadir', 'terlambat'], true) ? now() : null,
                        'method' => 'manual',
                        'note' => $entry['note'] ?? null,
                        'recorded_by' => $user?->id,
                    ]);
                }
            }
        });

        $this->audit->record('update', 'attendance', null, null, [
            'type' => 'daily_teachers',
            'date' => $date,
            'count' => count($validated['entries']),
        ]);

        return back()->with('status', 'Presensi harian GTK berhasil disimpan.');
    }

    private function canEditStudents(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole([
            UserRole::SuperAdmin,
            UserRole::Operator,
            UserRole::HeadOfAdministration,
            UserRole::Staff,
            UserRole::Teacher,
        ]);
    }

    private function canEditTeachers(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole([
            UserRole::SuperAdmin,
            UserRole::Operator,
            UserRole::HeadOfAdministration,
            UserRole::Staff,
        ]);
    }
}
