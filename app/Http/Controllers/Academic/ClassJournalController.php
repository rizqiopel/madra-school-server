<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\ClassJournal;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\JournalPdfService;
use App\Services\TeacherScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class ClassJournalController extends Controller
{
    public function __construct(
        private readonly TeacherScopeService $teacherScope,
        private readonly JournalPdfService $pdfService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $activePeriod = AcademicPeriod::active();
        $isScopedTeacher = ! $this->teacherScope->bypasses($user);
        $allowedClassIds = $this->teacherScope->allowedClassIds($user, $activePeriod?->id);

        $classes = SchoolClass::query()
            ->when($activePeriod !== null, fn ($q) => $q->where('academic_period_id', $activePeriod->id))
            ->when($allowedClassIds !== null, fn ($q) => $q->whereIn('id', $allowedClassIds === [] ? [0] : $allowedClassIds))
            ->with('waliKelas:id,nama')
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get();

        $requestedClassId = $request->integer('class_id');
        $selectedClass = $classes->firstWhere('id', $requestedClassId) ?? $classes->first();
        $month = $request->string('month')->toString();
        if (preg_match('/^\d{4}-\d{2}$/', $month) !== 1) {
            $month = now()->format('Y-m');
        }

        $journals = ($selectedClass !== null && $activePeriod !== null)
            ? ClassJournal::query()
                ->where('academic_period_id', $activePeriod->id)
                ->where('class_id', $selectedClass->id)
                ->with(['subject:id,nama', 'teacher:id,nama'])
                ->orderByDesc('journal_date')
                ->orderByDesc('id')
                ->get()
                ->map(fn (ClassJournal $j): array => [
                    'id' => $j->id,
                    'journal_date' => $j->journal_date->format('Y-m-d'),
                    'jam_ke' => $j->jam_ke,
                    'subject_name' => $j->subject?->nama,
                    'teacher_name' => $j->teacher?->nama,
                    'topic' => $j->topic,
                    'teacher_present' => $j->teacher_present,
                    'absent_students' => $j->absent_students,
                    'notes' => $j->notes,
                ])
                ->values()
            : collect();

        return Inertia::render('academic/journals/class', [
            'activePeriod' => $activePeriod ? [
                'id' => $activePeriod->id,
                'label' => "{$activePeriod->tahun_ajaran} ({$activePeriod->semester})",
            ] : null,
            'classes' => $classes->map(fn (SchoolClass $c): array => [
                'id' => $c->id,
                'nama' => $c->nama,
                'tingkat' => $c->tingkat,
                'wali_kelas' => $c->waliKelas?->nama,
            ])->values(),
            'subjects' => Subject::query()->orderBy('nama')->get(['id', 'nama']),
            'teachers' => Teacher::query()->where('status', 'aktif')->orderBy('nama')->get(['id', 'nama']),
            'selectedClassId' => $selectedClass?->id,
            'selectedMonth' => $month,
            'journals' => $journals,
            'isScopedTeacher' => $isScopedTeacher,
            'status' => $request->session()->get('status'),
            'error' => $request->session()->get('error'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $activePeriod = AcademicPeriod::active();
        if ($activePeriod === null) {
            return redirect()->back()->with('error', 'Periode akademik aktif belum ditetapkan.');
        }

        /** @var array{class_id: int, journal_date: string, jam_ke: string, subject_id?: int|null, teacher_id?: int|null, topic: string, teacher_present?: bool, absent_students?: string|null, notes?: string|null} $validated */
        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'journal_date' => ['required', 'date'],
            'jam_ke' => ['required', 'string', 'max:30'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'topic' => ['required', 'string', 'max:255'],
            'teacher_present' => ['boolean'],
            'absent_students' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->authorizeClass($request, (int) $validated['class_id'], $activePeriod->id);

        ClassJournal::query()->create([
            'academic_period_id' => $activePeriod->id,
            'class_id' => $validated['class_id'],
            'journal_date' => $validated['journal_date'],
            'jam_ke' => $validated['jam_ke'],
            'subject_id' => $validated['subject_id'] ?? null,
            'teacher_id' => $validated['teacher_id'] ?? null,
            'topic' => $validated['topic'],
            'teacher_present' => $validated['teacher_present'] ?? true,
            'absent_students' => $validated['absent_students'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'created_by' => $request->user()?->id,
        ]);

        return redirect()
            ->route('academic.class-journals.index', ['class_id' => $validated['class_id']])
            ->with('status', 'Catatan jurnal kelas berhasil disimpan.');
    }

    public function destroy(Request $request, ClassJournal $classJournal): RedirectResponse
    {
        $this->authorizeClass($request, (int) $classJournal->class_id, (int) $classJournal->academic_period_id);
        $classId = $classJournal->class_id;
        $classJournal->delete();

        return redirect()
            ->route('academic.class-journals.index', ['class_id' => $classId])
            ->with('status', 'Catatan jurnal kelas berhasil dihapus.');
    }

    public function pdf(Request $request, SchoolClass $schoolClass, string $section = 'class_bundle'): HttpResponse
    {
        $activePeriod = AcademicPeriod::active();
        if ($activePeriod === null) {
            abort(422, 'Periode akademik aktif belum ditetapkan.');
        }

        $this->authorizeClass($request, $schoolClass->id, $activePeriod->id);

        if (! in_array($section, JournalPdfService::CLASS_SECTIONS, true)) {
            abort(404);
        }

        $month = $request->string('month')->toString();
        $pdf = $this->pdfService->renderClassPdf($schoolClass, $activePeriod, $section, $month !== '' ? $month : null);
        $safeClass = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $schoolClass->nama);
        $filename = "administrasi-kelas-{$section}-{$safeClass}.pdf";

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }

    protected function authorizeClass(Request $request, int $classId, int $periodId): void
    {
        if ($this->teacherScope->bypasses($request->user())) {
            return;
        }

        $allowed = $this->teacherScope->allowedClassIds($request->user(), $periodId) ?? [];
        if (! in_array($classId, $allowed, true)) {
            abort(403, 'Anda tidak memiliki akses ke administrasi kelas ini.');
        }
    }
}
