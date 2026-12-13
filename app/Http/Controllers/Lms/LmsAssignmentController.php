<?php

namespace App\Http\Controllers\Lms;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\ClassEnrollment;
use App\Models\LmsAssignment;
use App\Models\LmsSubmission;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\AuditService;
use App\Services\TeacherScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LmsAssignmentController extends Controller
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly TeacherScopeService $scope,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $isStudent = $user !== null && $user->hasRole(UserRole::Siswa);
        $canManage = $this->canManage($user);
        $activePeriod = AcademicPeriod::active();

        $student = $isStudent ? Student::query()->where('user_id', $user->id)->first() : null;
        $studentClassId = $student !== null
            ? ClassEnrollment::query()->where('student_id', $student->id)->orderByDesc('id')->value('class_id')
            : null;

        $assignmentsQuery = LmsAssignment::query()
            ->with([
                'subject:id,kode,nama',
                'schoolClass:id,nama',
                'creator:id,name',
                'submissions.student:id,nama,nism,nisn',
            ])
            ->orderByDesc('created_at');

        if ($isStudent) {
            $assignmentsQuery->where(function ($q) use ($studentClassId): void {
                $q->whereNull('class_id');
                if (is_numeric($studentClassId)) {
                    $q->orWhere('class_id', (int) $studentClassId);
                }
            });
        }

        $allowedClassIds = $this->scope->allowedClassIds($user, $activePeriod?->id);
        $taughtSubjectIds = $this->scope->taughtSubjectIds($user, $activePeriod?->id);

        if (! $isStudent && $taughtSubjectIds !== null) {
            $assignmentsQuery->whereIn('subject_id', $taughtSubjectIds);
        }

        if (! $isStudent && $allowedClassIds !== null) {
            $assignmentsQuery->where(function ($q) use ($allowedClassIds, $user): void {
                $q->whereIn('class_id', $allowedClassIds)
                    ->orWhere('created_by', $user?->id);
            });
        }

        $assignments = $assignmentsQuery->get()->map(function (LmsAssignment $a) use ($isStudent, $student): array {
            $mySubmission = $isStudent && $student !== null
                ? $a->submissions->firstWhere('student_id', $student->id)
                : null;

            return [
                'id' => $a->id,
                'title' => $a->title,
                'subject_name' => $a->subject->nama,
                'class_name' => $a->schoolClass->nama ?? 'Semua Kelas',
                'instructions' => $a->instructions,
                'due_at' => $a->due_at?->format('Y-m-d H:i'),
                'max_score' => $a->max_score,
                'creator_name' => $a->creator->name ?? '—',
                'submissions_count' => $a->submissions->count(),
                'my_submission' => $mySubmission !== null ? [
                    'id' => $mySubmission->id,
                    'submission_text' => $mySubmission->submission_text,
                    'file_name' => $mySubmission->file_name,
                    'submitted_at' => $mySubmission->submitted_at->format('Y-m-d H:i'),
                    'score' => $mySubmission->score,
                    'feedback' => $mySubmission->feedback,
                ] : null,
                'submissions' => $isStudent ? [] : $a->submissions->map(fn (LmsSubmission $s): array => [
                    'id' => $s->id,
                    'student_name' => $s->student->nama,
                    'student_identifier' => $s->student->nism ?: $s->student->nisn,
                    'submission_text' => $s->submission_text,
                    'has_file' => $s->file_path !== null,
                    'file_name' => $s->file_name,
                    'submitted_at' => $s->submitted_at->format('Y-m-d H:i'),
                    'score' => $s->score,
                    'feedback' => $s->feedback,
                ])->values()->all(),
            ];
        });

        return Inertia::render('lms/assignments/index', [
            'assignments' => $assignments,
            'subjects' => $canManage
                ? Subject::query()
                    ->when($taughtSubjectIds !== null, fn ($q) => $q->whereIn('id', $taughtSubjectIds))
                    ->orderBy('nama')
                    ->get(['id', 'nama'])
                : [],
            'classes' => $canManage
                ? SchoolClass::query()
                    ->when($activePeriod !== null, fn ($q) => $q->where('academic_period_id', $activePeriod->id))
                    ->when($allowedClassIds !== null, fn ($q) => $q->whereIn('id', $allowedClassIds))
                    ->orderBy('tingkat')
                    ->orderBy('nama')
                    ->get(['id', 'nama'])
                : [],
            'canManage' => $canManage,
            'isStudent' => $isStudent,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $this->canManage($request->user())) {
            abort(403, 'Anda tidak memiliki izin membuat tugas.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'instructions' => ['required', 'string', 'max:10000'],
            'due_at' => ['nullable', 'date'],
            'max_score' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        $user = $request->user();
        $classId = isset($validated['class_id']) ? (int) $validated['class_id'] : 0;
        $subjectId = (int) $validated['subject_id'];

        if (! $this->scope->bypasses($user)) {
            if ($classId === 0 || ! $this->scope->canTeach($user, $classId, $subjectId)) {
                abort(403, 'Anda hanya dapat membuat tugas pada kelas dan mapel yang Anda ampu.');
            }
        }

        $activePeriod = AcademicPeriod::active();

        $assignment = LmsAssignment::query()->create([
            'title' => trim($validated['title']),
            'academic_period_id' => $activePeriod?->id,
            'subject_id' => (int) $validated['subject_id'],
            'class_id' => $validated['class_id'] ?? null,
            'instructions' => trim($validated['instructions']),
            'due_at' => $validated['due_at'] ?? null,
            'max_score' => (int) $validated['max_score'],
            'created_by' => $request->user()?->id,
        ]);

        $this->audit->record('create', 'lms', $assignment, null, $assignment->only(['title', 'subject_id']));

        return back()->with('status', "Tugas \"{$assignment->title}\" berhasil dibuat.");
    }

    public function submit(Request $request, LmsAssignment $lmsAssignment): RedirectResponse
    {
        $student = Student::query()->where('user_id', $request->user()?->id)->first();
        if ($student === null) {
            abort(403, 'Hanya siswa terdaftar yang dapat mengumpulkan tugas.');
        }

        $validated = $request->validate([
            'submission_text' => ['nullable', 'string', 'max:10000'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,png,jpg,jpeg,webp,zip', 'max:10240'],
        ]);

        if (trim((string) ($validated['submission_text'] ?? '')) === '' && ! $request->hasFile('file')) {
            return back()->withErrors(['submission_text' => 'Tuliskan jawaban atau unggah berkas tugas.']);
        }

        $filePath = null;
        $fileName = null;
        $uploaded = $request->file('file');
        if ($uploaded !== null) {
            $dir = storage_path('app/private/uploads/lms/submissions');
            File::ensureDirectoryExists($dir);
            $fileName = $uploaded->getClientOriginalName();
            $stored = now()->format('Ymd_His').'_'.uniqid().'.'.$uploaded->getClientOriginalExtension();
            $uploaded->move($dir, $stored);
            $filePath = 'uploads/lms/submissions/'.$stored;
        }

        $existing = LmsSubmission::query()
            ->where('assignment_id', $lmsAssignment->id)
            ->where('student_id', $student->id)
            ->first();

        LmsSubmission::query()->updateOrCreate(
            [
                'assignment_id' => $lmsAssignment->id,
                'student_id' => $student->id,
            ],
            [
                'submission_text' => $validated['submission_text'] ?? $existing?->submission_text,
                'file_path' => $filePath ?? $existing?->file_path,
                'file_name' => $fileName ?? $existing?->file_name,
                'submitted_at' => now(),
            ],
        );

        return back()->with('status', 'Tugas berhasil dikumpulkan.');
    }

    public function grade(Request $request, LmsSubmission $submission): RedirectResponse
    {
        if (! $this->canManage($request->user())) {
            abort(403, 'Anda tidak memiliki izin menilai tugas.');
        }

        $assignment = $submission->assignment;
        if ($assignment !== null && ! $this->scope->bypasses($request->user())
            && (int) $assignment->created_by !== (int) $request->user()?->id) {
            abort(403, 'Anda hanya dapat menilai tugas yang Anda buat sendiri.');
        }

        $validated = $request->validate([
            'score' => ['required', 'numeric', 'min:0', 'max:1000'],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $submission->update([
            'score' => (float) $validated['score'],
            'feedback' => $validated['feedback'] ?? null,
            'graded_by' => $request->user()?->id,
            'graded_at' => now(),
        ]);

        return back()->with('status', 'Nilai tugas siswa berhasil disimpan.');
    }

    public function downloadSubmission(Request $request, LmsSubmission $submission): BinaryFileResponse
    {
        $user = $request->user();
        $studentId = Student::query()->where('user_id', $user?->id)->value('id');

        $isOwnSubmission = is_numeric($studentId) && (int) $submission->student_id === (int) $studentId;
        $canManageAll = $this->scope->bypasses($user) || ($user !== null && $user->hasRole(UserRole::Headmaster));

        if (! $isOwnSubmission && ! $canManageAll) {
            $assignment = $submission->assignment;
            $isOwnAssignment = $assignment !== null && (int) $assignment->created_by === (int) $user?->id;

            if (! $this->canManage($user) || ! $isOwnAssignment) {
                abort(403);
            }
        }

        if ($submission->file_path === null) {
            abort(404);
        }

        $fullPath = storage_path('app/private/'.$submission->file_path);
        if (! is_file($fullPath)) {
            abort(404);
        }

        return response()->download($fullPath, $submission->file_name ?? basename($fullPath));
    }

    public function destroy(Request $request, LmsAssignment $lmsAssignment): RedirectResponse
    {
        if (! $this->canManage($request->user())) {
            abort(403);
        }

        if (! $this->scope->bypasses($request->user())
            && (int) $lmsAssignment->created_by !== (int) $request->user()?->id) {
            abort(403, 'Anda hanya dapat menghapus tugas yang Anda buat sendiri.');
        }

        $title = $lmsAssignment->title;
        $lmsAssignment->delete();

        return back()->with('status', "Tugas \"{$title}\" telah dihapus.");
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
