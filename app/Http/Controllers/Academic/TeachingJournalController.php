<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\TeachingAssignment;
use App\Models\TeachingJournal;
use App\Services\JournalPdfService;
use App\Services\TeacherScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class TeachingJournalController extends Controller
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
        $teacherId = $this->teacherScope->teacherId($user);

        $assignments = TeachingAssignment::query()
            ->when($activePeriod !== null, fn ($q) => $q->where('academic_period_id', $activePeriod->id))
            ->when($isScopedTeacher, fn ($q) => $q->where('teacher_id', $teacherId ?? 0))
            ->with([
                'schoolClass:id,nama,tingkat',
                'subject:id,nama,kode',
                'teacher:id,nama,nip',
            ])
            ->orderBy('class_id')
            ->orderBy('subject_id')
            ->get();

        $requestedAssignmentId = $request->integer('assignment_id');
        $selectedAssignment = $assignments->firstWhere('id', $requestedAssignmentId)
            ?? $assignments->first();

        $journals = $selectedAssignment !== null
            ? TeachingJournal::query()
                ->where('academic_period_id', $selectedAssignment->academic_period_id)
                ->where('class_id', $selectedAssignment->class_id)
                ->where('subject_id', $selectedAssignment->subject_id)
                ->where('teacher_id', $selectedAssignment->teacher_id)
                ->orderByDesc('journal_date')
                ->orderByDesc('id')
                ->get()
                ->map(fn (TeachingJournal $j): array => [
                    'id' => $j->id,
                    'journal_date' => $j->journal_date->format('Y-m-d'),
                    'meeting_number' => $j->meeting_number,
                    'jam_ke' => $j->jam_ke,
                    'topic' => $j->topic,
                    'activities' => $j->activities,
                    'attendance_summary' => $j->attendance_summary,
                    'notes' => $j->notes,
                ])
                ->values()
            : collect();

        return Inertia::render('academic/journals/teaching', [
            'activePeriod' => $activePeriod ? [
                'id' => $activePeriod->id,
                'label' => "{$activePeriod->tahun_ajaran} ({$activePeriod->semester})",
            ] : null,
            'assignments' => $assignments->map(fn (TeachingAssignment $a): array => [
                'id' => $a->id,
                'class_name' => $a->schoolClass->nama ?? '—',
                'tingkat' => $a->schoolClass->tingkat ?? '—',
                'subject_name' => $a->subject->nama ?? '—',
                'teacher_name' => $a->teacher->nama ?? '—',
                'hours_per_week' => $a->hours_per_week,
            ])->values(),
            'selectedAssignmentId' => $selectedAssignment?->id,
            'journals' => $journals,
            'isScopedTeacher' => $isScopedTeacher,
            'status' => $request->session()->get('status'),
            'error' => $request->session()->get('error'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var array{teaching_assignment_id: int, journal_date: string, meeting_number?: int|null, jam_ke?: string|null, topic: string, activities?: string|null, attendance_summary?: string|null, notes?: string|null} $validated */
        $validated = $request->validate([
            'teaching_assignment_id' => ['required', 'integer', 'exists:teaching_assignments,id'],
            'journal_date' => ['required', 'date'],
            'meeting_number' => ['nullable', 'integer', 'min:1', 'max:200'],
            'jam_ke' => ['nullable', 'string', 'max:30'],
            'topic' => ['required', 'string', 'max:255'],
            'activities' => ['nullable', 'string', 'max:2000'],
            'attendance_summary' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $assignment = TeachingAssignment::query()->findOrFail($validated['teaching_assignment_id']);
        $this->authorizeAssignment($request, $assignment);

        TeachingJournal::query()->create([
            'academic_period_id' => $assignment->academic_period_id,
            'teaching_assignment_id' => $assignment->id,
            'teacher_id' => $assignment->teacher_id,
            'class_id' => $assignment->class_id,
            'subject_id' => $assignment->subject_id,
            'journal_date' => $validated['journal_date'],
            'meeting_number' => $validated['meeting_number'] ?? null,
            'jam_ke' => $validated['jam_ke'] ?? null,
            'topic' => $validated['topic'],
            'activities' => $validated['activities'] ?? null,
            'attendance_summary' => $validated['attendance_summary'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'created_by' => $request->user()?->id,
        ]);

        return redirect()
            ->route('academic.teaching-journals.index', ['assignment_id' => $assignment->id])
            ->with('status', 'Catatan jurnal harian guru berhasil disimpan.');
    }

    public function destroy(Request $request, TeachingJournal $teachingJournal): RedirectResponse
    {
        if (! $this->teacherScope->bypasses($request->user())) {
            $teacherId = $this->teacherScope->teacherId($request->user());
            if ($teacherId === null || (int) $teachingJournal->teacher_id !== $teacherId) {
                abort(403, 'Anda hanya dapat menghapus jurnal mengajar milik sendiri.');
            }
        }

        $assignmentId = $teachingJournal->teaching_assignment_id;
        $teachingJournal->delete();

        return redirect()
            ->route('academic.teaching-journals.index', $assignmentId ? ['assignment_id' => $assignmentId] : [])
            ->with('status', 'Catatan jurnal harian guru berhasil dihapus.');
    }

    public function pdf(Request $request, TeachingAssignment $teachingAssignment, string $section = 'bundle'): HttpResponse
    {
        $this->authorizeAssignment($request, $teachingAssignment);

        if (! in_array($section, JournalPdfService::TEACHER_SECTIONS, true)) {
            abort(404);
        }

        $pdf = $this->pdfService->renderTeacherPdf($teachingAssignment, $section);
        $safeClass = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) ($teachingAssignment->schoolClass->nama ?? 'kelas'));
        $safeSubject = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) ($teachingAssignment->subject->nama ?? 'mapel'));
        $filename = "jurnal-guru-{$section}-{$safeClass}-{$safeSubject}.pdf";

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }

    protected function authorizeAssignment(Request $request, TeachingAssignment $assignment): void
    {
        if ($this->teacherScope->bypasses($request->user())) {
            return;
        }

        $teacherId = $this->teacherScope->teacherId($request->user());
        if ($teacherId === null || (int) $assignment->teacher_id !== $teacherId) {
            abort(403, 'Anda tidak memiliki akses ke penugasan mengajar ini.');
        }
    }
}
