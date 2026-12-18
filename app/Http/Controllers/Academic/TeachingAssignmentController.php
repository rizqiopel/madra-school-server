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
use App\Services\ScheduleService;
use App\Services\TeachingAssignmentExcelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TeachingAssignmentController extends Controller
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly ScheduleService $scheduleService,
        private readonly TeachingAssignmentExcelService $excelService,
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

        $teachers = Teacher::query()
            ->where('status', 'aktif')
            ->orderBy('nama')
            ->get(['id', 'nama', 'nip', 'available_days'])
            ->map(fn (Teacher $t): array => [
                'id' => $t->id,
                'nama' => $t->nama,
                'nip' => $t->nip,
                'available_days' => $t->normalizedAvailableDays(),
            ]);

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
            'teachers' => $teachers,
            'days' => $this->scheduleService->dayOptions(),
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

    public function storeBulk(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'class_ids' => ['required', 'array', 'min:1'],
            'class_ids.*' => ['integer', 'exists:classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['required', 'integer', 'exists:teachers,id'],
            'hours_per_week' => ['required', 'integer', 'min:1', 'max:40'],
            'notes' => ['nullable', 'string', 'max:500'],
            'overwrite' => ['sometimes', 'boolean'],
        ], [
            'class_ids.required' => 'Pilih minimal satu kelas.',
            'class_ids.min' => 'Pilih minimal satu kelas.',
        ]);

        $periodId = (int) $validated['academic_period_id'];
        $subjectId = (int) $validated['subject_id'];
        $teacherId = (int) $validated['teacher_id'];
        $hours = (int) $validated['hours_per_week'];
        $notes = $validated['notes'] ?? null;
        $overwrite = (bool) ($validated['overwrite'] ?? false);

        $created = 0;
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use (
            $validated,
            $periodId,
            $subjectId,
            $teacherId,
            $hours,
            $notes,
            $overwrite,
            &$created,
            &$updated,
            &$skipped
        ): void {
            foreach (array_unique(array_map('intval', $validated['class_ids'])) as $classId) {
                $existing = TeachingAssignment::query()
                    ->where('academic_period_id', $periodId)
                    ->where('class_id', $classId)
                    ->where('subject_id', $subjectId)
                    ->first();

                if ($existing !== null) {
                    if ($overwrite) {
                        $existing->update([
                            'teacher_id' => $teacherId,
                            'hours_per_week' => $hours,
                            'notes' => $notes,
                        ]);
                        $updated++;
                    } else {
                        $skipped++;
                    }

                    continue;
                }

                TeachingAssignment::query()->create([
                    'academic_period_id' => $periodId,
                    'class_id' => $classId,
                    'subject_id' => $subjectId,
                    'teacher_id' => $teacherId,
                    'hours_per_week' => $hours,
                    'notes' => $notes,
                ]);
                $created++;
            }
        });

        $this->audit->record('create', 'academic', null, null, [
            'action' => 'teaching_assignments_bulk',
            'academic_period_id' => $periodId,
            'subject_id' => $subjectId,
            'teacher_id' => $teacherId,
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
        ]);

        $parts = ["{$created} tugas mengajar ditambahkan"];
        if ($updated > 0) {
            $parts[] = "{$updated} diperbarui";
        }
        if ($skipped > 0) {
            $parts[] = "{$skipped} kelas dilewati karena sudah ada";
        }

        return back()->with('status', 'Simpan multi-kelas selesai: '.implode(', ', $parts).'.');
    }

    public function storeClassMatrix(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'items.*.teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'items.*.hours_per_week' => ['nullable', 'integer', 'min:1', 'max:40'],
        ]);

        $periodId = (int) $validated['academic_period_id'];
        $classId = (int) $validated['class_id'];
        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($validated, $periodId, $classId, &$created, &$updated): void {
            foreach ($validated['items'] as $item) {
                $teacherId = isset($item['teacher_id']) ? (int) $item['teacher_id'] : 0;
                if ($teacherId <= 0) {
                    continue;
                }

                $subjectId = (int) $item['subject_id'];
                $hours = max(1, min(40, (int) ($item['hours_per_week'] ?? 2)));

                $existing = TeachingAssignment::query()
                    ->where('academic_period_id', $periodId)
                    ->where('class_id', $classId)
                    ->where('subject_id', $subjectId)
                    ->first();

                if ($existing !== null) {
                    $existing->update([
                        'teacher_id' => $teacherId,
                        'hours_per_week' => $hours,
                    ]);
                    $updated++;
                } else {
                    TeachingAssignment::query()->create([
                        'academic_period_id' => $periodId,
                        'class_id' => $classId,
                        'subject_id' => $subjectId,
                        'teacher_id' => $teacherId,
                        'hours_per_week' => $hours,
                    ]);
                    $created++;
                }
            }
        });

        $this->audit->record('update', 'academic', null, null, [
            'action' => 'teaching_assignments_class_matrix',
            'academic_period_id' => $periodId,
            'class_id' => $classId,
            'created' => $created,
            'updated' => $updated,
        ]);

        return back()->with('status', "Batch kelas tersimpan: {$created} baru, {$updated} diperbarui.");
    }

    public function copyFromPeriod(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'source_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'target_period_id' => ['required', 'integer', 'exists:academic_periods,id', 'different:source_period_id'],
            'overwrite' => ['sometimes', 'boolean'],
        ], [
            'target_period_id.different' => 'Periode asal dan periode tujuan harus berbeda.',
        ]);

        $sourcePeriodId = (int) $validated['source_period_id'];
        $targetPeriodId = (int) $validated['target_period_id'];
        $overwrite = (bool) ($validated['overwrite'] ?? false);

        $targetClassesByName = SchoolClass::query()
            ->where('academic_period_id', $targetPeriodId)
            ->get(['id', 'nama'])
            ->keyBy(fn (SchoolClass $c): string => mb_strtolower(trim($c->nama)));

        $sourceAssignments = TeachingAssignment::query()
            ->where('academic_period_id', $sourcePeriodId)
            ->with('schoolClass:id,nama')
            ->get();

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $unmatchedClasses = 0;

        DB::transaction(function () use (
            $sourceAssignments,
            $targetClassesByName,
            $targetPeriodId,
            $overwrite,
            &$created,
            &$updated,
            &$skipped,
            &$unmatchedClasses
        ): void {
            foreach ($sourceAssignments as $source) {
                $classKey = mb_strtolower(trim($source->schoolClass->nama));
                $targetClass = $targetClassesByName->get($classKey);

                if ($targetClass === null) {
                    $unmatchedClasses++;

                    continue;
                }

                $existing = TeachingAssignment::query()
                    ->where('academic_period_id', $targetPeriodId)
                    ->where('class_id', $targetClass->id)
                    ->where('subject_id', $source->subject_id)
                    ->first();

                if ($existing !== null) {
                    if ($overwrite) {
                        $existing->update([
                            'teacher_id' => $source->teacher_id,
                            'hours_per_week' => $source->hours_per_week,
                            'notes' => $source->notes,
                        ]);
                        $updated++;
                    } else {
                        $skipped++;
                    }

                    continue;
                }

                TeachingAssignment::query()->create([
                    'academic_period_id' => $targetPeriodId,
                    'class_id' => $targetClass->id,
                    'subject_id' => $source->subject_id,
                    'teacher_id' => $source->teacher_id,
                    'hours_per_week' => $source->hours_per_week,
                    'notes' => $source->notes,
                ]);
                $created++;
            }
        });

        $this->audit->record('create', 'academic', null, null, [
            'action' => 'teaching_assignments_copy_period',
            'source_period_id' => $sourcePeriodId,
            'target_period_id' => $targetPeriodId,
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'unmatched_classes' => $unmatchedClasses,
        ]);

        $parts = ["{$created} disalin"];
        if ($updated > 0) {
            $parts[] = "{$updated} diperbarui";
        }
        if ($skipped > 0) {
            $parts[] = "{$skipped} sudah ada";
        }
        if ($unmatchedClasses > 0) {
            $parts[] = "{$unmatchedClasses} tidak cocok nama kelasnya";
        }

        return back()->with('status', 'Salin dari periode sebelumnya selesai: '.implode(', ', $parts).'.');
    }

    public function updateAvailability(Request $request, Teacher $teacher): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'available_days' => ['required', 'array', 'min:1'],
            'available_days.*' => ['integer', 'min:1', 'max:6'],
        ], [
            'available_days.min' => 'Guru minimal harus tersedia pada 1 hari.',
        ]);

        $days = array_values(array_unique(array_map('intval', $validated['available_days'])));
        sort($days);

        $stored = $days === [1, 2, 3, 4, 5, 6] ? null : $days;

        $teacher->update(['available_days' => $stored]);

        $this->audit->record('update', 'academic', $teacher, null, [
            'available_days' => $days,
        ]);

        return back()->with('status', "Hari ketersediaan {$teacher->nama} berhasil diperbarui.");
    }

    public function excelTemplate(Request $request): BinaryFileResponse
    {
        $this->ensureCanManage($request->user());

        $periodId = $request->integer('period_id') ?: (AcademicPeriod::active()->id ?? 0);
        $path = $this->excelService->buildTemplate($periodId);

        return response()
            ->download($path, 'template-tugas-mengajar.xlsx')
            ->deleteFileAfterSend(true);
    }

    public function excelExport(Request $request): BinaryFileResponse
    {
        $this->ensureCanManage($request->user());

        $periodId = $request->integer('period_id') ?: (AcademicPeriod::active()->id ?? 0);
        $path = $this->excelService->export($periodId);

        return response()
            ->download($path, 'tugas-mengajar.xlsx')
            ->deleteFileAfterSend(true);
    }

    public function excelPreview(Request $request): JsonResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'file' => ['required', 'file', 'mimes:xlsx', 'max:5120'],
        ]);

        $uploaded = $request->file('file');
        assert($uploaded !== null);

        $preview = $this->excelService->previewImport(
            (int) $validated['period_id'],
            $uploaded->getRealPath(),
        );

        return response()->json($preview);
    }

    public function excelCommit(Request $request): JsonResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.class_id' => ['required', 'integer', 'exists:classes,id'],
            'rows.*.subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'rows.*.teacher_id' => ['required', 'integer', 'exists:teachers,id'],
            'rows.*.hours_per_week' => ['required', 'integer', 'min:1', 'max:40'],
            'rows.*.notes' => ['nullable', 'string', 'max:500'],
        ]);

        $periodId = (int) $validated['period_id'];

        /** @var list<array{class_id: int, subject_id: int, teacher_id: int, hours_per_week: int, notes?: string|null}> $rows */
        $rows = array_values(array_map(static fn (array $r): array => [
            'class_id' => (int) $r['class_id'],
            'subject_id' => (int) $r['subject_id'],
            'teacher_id' => (int) $r['teacher_id'],
            'hours_per_week' => (int) $r['hours_per_week'],
            'notes' => isset($r['notes']) ? (string) $r['notes'] : null,
        ], $validated['rows']));

        $result = $this->excelService->commitImport($periodId, $rows);

        $this->audit->record('create', 'academic', null, null, [
            'action' => 'teaching_assignments_excel_import',
            'academic_period_id' => $periodId,
            'created' => $result['created'],
            'updated' => $result['updated'],
        ]);

        return response()->json([
            'created' => $result['created'],
            'updated' => $result['updated'],
            'message' => "Impor Excel selesai: {$result['created']} tugas baru, {$result['updated']} diperbarui.",
        ]);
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
