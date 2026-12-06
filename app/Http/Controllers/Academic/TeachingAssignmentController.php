<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeachingAssignmentController extends Controller
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $canManage = $this->canManage($user);
        $activePeriod = AcademicPeriod::active();
        $periodId = $request->integer('period_id') ?: ($activePeriod->id ?? 0);

        $teacherIdFilter = null;
        if (! $canManage && $user !== null && $user->hasRole(UserRole::Teacher) && ! $user->hasRole(UserRole::Headmaster)) {
            $teacherIdFilter = Teacher::query()->where('user_id', $user->id)->value('id');
        }

        $assignments = TeachingAssignment::query()
            ->when($periodId > 0, fn ($q) => $q->where('academic_period_id', $periodId))
            ->when(is_numeric($teacherIdFilter), fn ($q) => $q->where('teacher_id', (int) $teacherIdFilter))
            ->with([
                'schoolClass:id,nama,tingkat',
                'subject:id,kode,nama',
                'teacher:id,nama,nip',
            ])
            ->orderBy('class_id')
            ->orderBy('subject_id')
            ->get()
            ->map(fn (TeachingAssignment $ta): array => [
                'id' => $ta->id,
                'academic_period_id' => $ta->academic_period_id,
                'class_id' => $ta->class_id,
                'class_name' => $ta->schoolClass->nama,
                'subject_id' => $ta->subject_id,
                'subject_name' => $ta->subject->nama,
                'subject_code' => $ta->subject->kode,
                'teacher_id' => $ta->teacher_id,
                'teacher_name' => $ta->teacher->nama,
                'hours_per_week' => $ta->hours_per_week,
                'notes' => $ta->notes,
            ]);

        $jtmSummary = $assignments
            ->groupBy('teacher_id')
            ->map(fn ($items): array => [
                'teacher_id' => $items->first()['teacher_id'],
                'teacher_name' => $items->first()['teacher_name'],
                'total_hours' => $items->sum('hours_per_week'),
                'classes_count' => $items->pluck('class_id')->unique()->count(),
            ])
            ->sortByDesc('total_hours')
            ->values();

        return Inertia::render('academic/teaching-assignments/index', [
            'assignments' => $assignments,
            'jtmSummary' => $jtmSummary,
            'periods' => AcademicPeriod::query()
                ->orderByDesc('is_active')
                ->orderByDesc('tahun_ajaran')
                ->get(['id', 'tahun_ajaran', 'semester', 'is_active']),
            'selectedPeriodId' => $periodId ?: null,
            'classes' => SchoolClass::query()
                ->when($periodId > 0, fn ($q) => $q->where('academic_period_id', $periodId))
                ->orderBy('tingkat')
                ->orderBy('nama')
                ->get(['id', 'nama', 'tingkat']),
            'subjects' => Subject::query()->orderBy('nama')->get(['id', 'kode', 'nama']),
            'teachers' => Teacher::query()
                ->where('status', 'aktif')
                ->orderBy('nama')
                ->get(['id', 'nama', 'nip']),
            'canManage' => $canManage,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['required', 'integer', 'exists:teachers,id'],
            'hours_per_week' => ['required', 'integer', 'min:1', 'max:40'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $exists = TeachingAssignment::query()
            ->where('academic_period_id', (int) $validated['academic_period_id'])
            ->where('class_id', (int) $validated['class_id'])
            ->where('subject_id', (int) $validated['subject_id'])
            ->exists();

        if ($exists) {
            return back()->withErrors([
                'subject_id' => 'Mata pelajaran ini sudah memiliki guru pengampu di kelas tersebut pada periode ini.',
            ]);
        }

        $assignment = TeachingAssignment::query()->create($validated);

        $this->audit->record('create', 'academic', $assignment, null, $assignment->only([
            'academic_period_id',
            'class_id',
            'subject_id',
            'teacher_id',
            'hours_per_week',
        ]));

        return back()->with('status', 'Pembagian tugas mengajar berhasil disimpan.');
    }

    public function update(Request $request, TeachingAssignment $teachingAssignment): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'teacher_id' => ['required', 'integer', 'exists:teachers,id'],
            'hours_per_week' => ['required', 'integer', 'min:1', 'max:40'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $teachingAssignment->update($validated);
        $this->audit->record('update', 'academic', $teachingAssignment, null, $validated);

        return back()->with('status', 'Tugas mengajar berhasil diperbarui.');
    }

    public function destroy(Request $request, TeachingAssignment $teachingAssignment): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $this->audit->record('delete', 'academic', $teachingAssignment, $teachingAssignment->only([
            'class_id',
            'subject_id',
            'teacher_id',
        ]), null);

        $teachingAssignment->delete();

        return back()->with('status', 'Tugas mengajar telah dihapus.');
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
            abort(403, 'Anda tidak memiliki izin mengelola pembagian tugas mengajar.');
        }
    }
}
