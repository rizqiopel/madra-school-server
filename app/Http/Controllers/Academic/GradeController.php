<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\ClassEnrollment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentGrade;
use App\Models\Subject;
use App\Models\User;
use App\Services\AuditService;
use App\Services\GradingAndReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class GradeController extends Controller
{
    public function __construct(
        private readonly GradingAndReportService $gradingService,
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $canManage = $this->canManage($user);
        $canEditWeights = $user !== null && $user->hasAnyRole([
            UserRole::SuperAdmin,
            UserRole::Operator,
            UserRole::HeadOfAdministration,
        ]);

        $activePeriod = AcademicPeriod::active();
        $periodId = $request->integer('period_id') ?: ($activePeriod->id ?? 0);

        $classes = SchoolClass::query()
            ->when($periodId > 0, fn ($q) => $q->where('academic_period_id', $periodId))
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get(['id', 'nama', 'tingkat']);

        $subjects = Subject::query()->orderBy('nama')->get(['id', 'kode', 'nama', 'kkm']);

        $selectedClassId = $request->integer('class_id') ?: ($classes->first()->id ?? 0);
        $selectedSubjectId = $request->integer('subject_id') ?: ($subjects->first()->id ?? 0);

        $rows = [];
        if ($periodId > 0 && $selectedClassId > 0 && $selectedSubjectId > 0) {
            $studentIds = ClassEnrollment::query()
                ->where('class_id', $selectedClassId)
                ->pluck('student_id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $students = Student::query()
                ->where('status', 'aktif')
                ->whereIn('id', $studentIds)
                ->orderBy('nama')
                ->get(['id', 'nama', 'nism', 'nisn']);

            $existing = StudentGrade::query()
                ->where('academic_period_id', $periodId)
                ->where('class_id', $selectedClassId)
                ->where('subject_id', $selectedSubjectId)
                ->whereIn('student_id', $students->pluck('id'))
                ->get()
                ->keyBy('student_id');

            $averages = $this->gradingService->pullCbtAndLmsAverages(
                $periodId,
                $selectedSubjectId,
                array_values($students->pluck('id')->map(fn ($id): int => (int) $id)->all()),
            );

            foreach ($students as $s) {
                $g = $existing->get($s->id);
                $avg = $averages[$s->id] ?? ['lms_avg' => null, 'cbt_avg' => null];
                $rows[] = [
                    'student_id' => $s->id,
                    'student_name' => $s->nama,
                    'identifier' => $s->nism ?: $s->nisn,
                    'formative_score' => $g?->formative_score,
                    'midterm_score' => $g?->midterm_score,
                    'final_score' => $g?->final_score,
                    'final_grade' => $g !== null ? $g->final_grade : null,
                    'predicate' => $g?->predicate,
                    'competency_note' => $g->competency_note ?? '',
                    'lms_avg' => $avg['lms_avg'],
                    'cbt_avg' => $avg['cbt_avg'],
                ];
            }
        }

        return Inertia::render('academic/grades/index', [
            'periods' => AcademicPeriod::query()
                ->orderByDesc('is_active')
                ->orderByDesc('tahun_ajaran')
                ->get(['id', 'tahun_ajaran', 'semester', 'is_active']),
            'classes' => $classes,
            'subjects' => $subjects,
            'selectedPeriodId' => $periodId ?: null,
            'selectedClassId' => $selectedClassId ?: null,
            'selectedSubjectId' => $selectedSubjectId ?: null,
            'weights' => $this->gradingService->getWeights(),
            'rows' => $rows,
            'canManage' => $canManage,
            'canEditWeights' => $canEditWeights,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function saveBulk(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $this->canManage($user)) {
            abort(403, 'Anda tidak memiliki izin menyimpan nilai.');
        }

        $validated = $request->validate([
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'entries.*.formative_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'entries.*.midterm_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'entries.*.final_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'entries.*.competency_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $subject = Subject::query()->findOrFail((int) $validated['subject_id']);
        $kkm = $subject->kkm;

        DB::transaction(function () use ($validated, $kkm, $user): void {
            foreach ($validated['entries'] as $entry) {
                $formative = isset($entry['formative_score']) && $entry['formative_score'] !== '' ? (float) $entry['formative_score'] : null;
                $midterm = isset($entry['midterm_score']) && $entry['midterm_score'] !== '' ? (float) $entry['midterm_score'] : null;
                $final = isset($entry['final_score']) && $entry['final_score'] !== '' ? (float) $entry['final_score'] : null;

                if ($formative === null && $midterm === null && $final === null) {
                    continue;
                }

                $calc = $this->gradingService->calculateFinal($formative, $midterm, $final, $kkm);

                StudentGrade::query()->updateOrCreate(
                    [
                        'academic_period_id' => (int) $validated['academic_period_id'],
                        'class_id' => (int) $validated['class_id'],
                        'subject_id' => (int) $validated['subject_id'],
                        'student_id' => (int) $entry['student_id'],
                    ],
                    [
                        'formative_score' => $formative,
                        'midterm_score' => $midterm,
                        'final_score' => $final,
                        'final_grade' => $calc['final_grade'],
                        'predicate' => $calc['predicate'],
                        'competency_note' => $entry['competency_note'] ?? null,
                        'recorded_by' => $user?->id,
                    ],
                );
            }
        });

        $this->audit->record('update', 'academic', null, null, [
            'action' => 'bulk_grades',
            'class_id' => $validated['class_id'],
            'subject_id' => $validated['subject_id'],
            'count' => count($validated['entries']),
        ]);

        return back()->with('status', 'Nilai siswa berhasil disimpan dan dihitung otomatis.');
    }

    public function updateWeights(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user === null || ! $user->hasAnyRole([UserRole::SuperAdmin, UserRole::Operator, UserRole::HeadOfAdministration])) {
            abort(403);
        }

        $validated = $request->validate([
            'formative' => ['required', 'integer', 'min:0', 'max:100'],
            'midterm' => ['required', 'integer', 'min:0', 'max:100'],
            'final' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        if (($validated['formative'] + $validated['midterm'] + $validated['final']) !== 100) {
            return back()->withErrors(['formative' => 'Total bobot Formatif + STS + SAS harus berjumlah 100%.']);
        }

        $this->gradingService->saveWeights(
            (int) $validated['formative'],
            (int) $validated['midterm'],
            (int) $validated['final'],
        );

        return back()->with('status', 'Bobot komponen penilaian berhasil diperbarui.');
    }

    private function canManage(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole([
            UserRole::SuperAdmin,
            UserRole::Operator,
            UserRole::HeadOfAdministration,
            UserRole::Teacher,
        ]);
    }
}
