<?php

namespace App\Http\Controllers\Cbt;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\CbtExam;
use App\Models\CbtExamAnswer;
use App\Models\CbtExamAttempt;
use App\Models\ClassEnrollment;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\AuditService;
use App\Services\CbtExamService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CbtExamController extends Controller
{
    public function __construct(
        private readonly CbtExamService $examService,
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $isStudent = $user !== null && $user->hasRole(UserRole::Siswa);
        $canManage = $this->canManage($user);
        $activePeriod = AcademicPeriod::active();

        $student = $isStudent ? Student::query()->where('user_id', $user->id)->first() : null;
        $studentClassId = $student !== null
            ? ClassEnrollment::query()
                ->where('student_id', $student->id)
                ->orderByDesc('id')
                ->value('class_id')
            : null;

        $examsQuery = CbtExam::query()
            ->with(['subject:id,kode,nama', 'schoolClass:id,nama', 'questionBank:id,title'])
            ->withCount('attempts')
            ->orderByDesc('created_at');

        if ($isStudent) {
            $examsQuery->where('status', 'published')
                ->where(function ($q) use ($studentClassId): void {
                    $q->whereNull('class_id');
                    if (is_numeric($studentClassId)) {
                        $q->orWhere('class_id', (int) $studentClassId);
                    }
                });
        }

        $myAttempts = $student !== null
            ? CbtExamAttempt::query()
                ->where('student_id', $student->id)
                ->get()
                ->keyBy('cbt_exam_id')
            : collect();

        $exams = $examsQuery->get()->map(function (CbtExam $e) use ($myAttempts): array {
            $att = $myAttempts->get($e->id);

            return [
                'id' => $e->id,
                'title' => $e->title,
                'subject_id' => $e->subject_id,
                'subject_name' => $e->subject->nama,
                'class_id' => $e->class_id,
                'class_name' => $e->schoolClass->nama ?? 'Semua Kelas',
                'question_bank_id' => $e->question_bank_id,
                'question_bank_title' => $e->questionBank->title,
                'duration_minutes' => $e->duration_minutes,
                'start_at' => $e->start_at?->format('Y-m-d H:i'),
                'end_at' => $e->end_at?->format('Y-m-d H:i'),
                'has_token' => $e->token !== null && $e->token !== '',
                'token' => $e->token,
                'shuffle_questions' => $e->shuffle_questions,
                'shuffle_options' => $e->shuffle_options,
                'show_result_immediately' => $e->show_result_immediately,
                'max_tab_switches' => $e->max_tab_switches,
                'status' => $e->status,
                'attempts_count' => $e->attempts_count,
                'my_attempt' => $att !== null ? [
                    'id' => $att->id,
                    'status' => $att->status,
                    'total_score' => $att->total_score,
                ] : null,
            ];
        });

        return Inertia::render('cbt/exams/index', [
            'exams' => $exams,
            'banks' => $canManage
                ? QuestionBank::query()->withCount('questions')->orderBy('title')->get(['id', 'title', 'subject_id'])
                : [],
            'subjects' => $canManage ? Subject::query()->orderBy('nama')->get(['id', 'nama']) : [],
            'classes' => $canManage
                ? SchoolClass::query()
                    ->when($activePeriod !== null, fn ($q) => $q->where('academic_period_id', $activePeriod->id))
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
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'question_bank_id' => ['required', 'integer', 'exists:question_banks,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:360'],
            'start_at' => ['nullable', 'date'],
            'end_at' => ['nullable', 'date', 'after:start_at'],
            'token' => ['nullable', 'string', 'max:20'],
            'shuffle_questions' => ['boolean'],
            'shuffle_options' => ['boolean'],
            'show_result_immediately' => ['boolean'],
            'max_tab_switches' => ['required', 'integer', 'min:1', 'max:20'],
            'status' => ['required', 'in:draft,published,closed'],
        ]);

        $activePeriod = AcademicPeriod::active();

        $exam = CbtExam::query()->create([
            'title' => trim($validated['title']),
            'academic_period_id' => $activePeriod?->id,
            'question_bank_id' => (int) $validated['question_bank_id'],
            'subject_id' => (int) $validated['subject_id'],
            'class_id' => $validated['class_id'] ?? null,
            'duration_minutes' => (int) $validated['duration_minutes'],
            'start_at' => $validated['start_at'] ?? null,
            'end_at' => $validated['end_at'] ?? null,
            'token' => isset($validated['token']) && trim((string) $validated['token']) !== ''
                ? strtoupper(trim((string) $validated['token']))
                : null,
            'shuffle_questions' => (bool) ($validated['shuffle_questions'] ?? true),
            'shuffle_options' => (bool) ($validated['shuffle_options'] ?? false),
            'show_result_immediately' => (bool) ($validated['show_result_immediately'] ?? true),
            'max_tab_switches' => (int) $validated['max_tab_switches'],
            'status' => $validated['status'],
            'created_by' => $request->user()?->id,
        ]);

        $this->audit->record('create', 'cbt', $exam, null, $exam->only(['title', 'status', 'duration_minutes']));

        return back()->with('status', "Ujian CBT \"{$exam->title}\" berhasil dibuat.");
    }

    public function updateStatus(Request $request, CbtExam $cbtExam): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'status' => ['required', 'in:draft,published,closed'],
        ]);

        $cbtExam->update(['status' => $validated['status']]);

        return back()->with('status', "Status ujian \"{$cbtExam->title}\" diperbarui ke {$validated['status']}.");
    }

    public function start(Request $request, CbtExam $cbtExam): RedirectResponse
    {
        $user = $request->user();
        $student = $user !== null ? Student::query()->where('user_id', $user->id)->first() : null;
        if ($student === null) {
            abort(403, 'Hanya akun siswa terdaftar yang dapat mengikuti ujian CBT.');
        }

        if ($cbtExam->status !== 'published') {
            return back()->withErrors(['token' => 'Ujian ini belum dibuka atau sudah ditutup.']);
        }

        if ($cbtExam->token !== null && $cbtExam->token !== '') {
            $inputToken = strtoupper(trim((string) $request->input('token', '')));
            $existing = CbtExamAttempt::query()
                ->where('cbt_exam_id', $cbtExam->id)
                ->where('student_id', $student->id)
                ->first();
            if ($existing === null && $inputToken !== strtoupper($cbtExam->token)) {
                return back()->withErrors(['token' => 'Token ujian tidak sesuai.']);
            }
        }

        $attempt = $this->examService->startOrResumeAttempt($cbtExam, $student);
        if ($attempt->status !== 'in_progress') {
            return redirect()->route('cbt.exams.index')->with('status', 'Anda sudah menyelesaikan ujian ini.');
        }

        return redirect()->route('cbt.exams.take', $cbtExam);
    }

    public function take(Request $request, CbtExam $cbtExam): Response|RedirectResponse
    {
        $user = $request->user();
        $student = $user !== null ? Student::query()->where('user_id', $user->id)->first() : null;
        if ($student === null) {
            abort(403);
        }

        $attempt = CbtExamAttempt::query()
            ->where('cbt_exam_id', $cbtExam->id)
            ->where('student_id', $student->id)
            ->first();

        if ($attempt === null) {
            return redirect()->route('cbt.exams.index');
        }

        $remaining = $this->examService->remainingSeconds($attempt);
        if ($attempt->status === 'in_progress' && $remaining <= 0) {
            $attempt = $this->examService->submitAttempt($attempt);
        }

        if ($attempt->status !== 'in_progress') {
            return redirect()->route('cbt.exams.index')
                ->with('status', "Ujian selesai. Nilai Anda: {$attempt->total_score}");
        }

        $order = is_array($attempt->question_order_json) ? $attempt->question_order_json : [];
        $questionsMap = Question::query()
            ->where('question_bank_id', $cbtExam->question_bank_id)
            ->get()
            ->keyBy('id');

        $orderedQuestions = [];
        foreach ($order as $qId) {
            $q = $questionsMap->get((int) $qId);
            if ($q !== null) {
                $opts = $q->options_json ?? [];
                if ($cbtExam->shuffle_options && $q->type === 'multiple_choice' && count($opts) > 1) {
                    shuffle($opts);
                }
                $orderedQuestions[] = [
                    'id' => $q->id,
                    'type' => $q->type,
                    'question_text' => $q->question_text,
                    'options' => $opts,
                    'points' => $q->points,
                ];
            }
        }

        $savedAnswers = $attempt->answers()
            ->pluck('answer_text', 'question_id')
            ->map(fn ($v): string => (string) ($v ?? ''))
            ->all();

        return Inertia::render('cbt/exams/take', [
            'exam' => [
                'id' => $cbtExam->id,
                'title' => $cbtExam->title,
                'duration_minutes' => $cbtExam->duration_minutes,
                'max_tab_switches' => $cbtExam->max_tab_switches,
            ],
            'attempt' => [
                'id' => $attempt->id,
                'remaining_seconds' => $remaining,
                'tab_switch_count' => $attempt->tab_switch_count,
            ],
            'questions' => $orderedQuestions,
            'savedAnswers' => $savedAnswers,
        ]);
    }

    public function saveAnswer(Request $request, CbtExamAttempt $attempt): JsonResponse
    {
        $studentId = Student::query()->where('user_id', $request->user()?->id)->value('id');
        if (! is_numeric($studentId) || $attempt->student_id !== (int) $studentId) {
            abort(403);
        }

        if ($attempt->status !== 'in_progress') {
            return response()->json(['ok' => false, 'message' => 'Ujian sudah diselesaikan.'], 422);
        }

        $validated = $request->validate([
            'question_id' => ['required', 'integer', 'exists:questions,id'],
            'answer_text' => ['nullable', 'string', 'max:10000'],
        ]);

        $question = Question::query()->findOrFail((int) $validated['question_id']);
        $this->examService->saveAnswer($attempt, $question, $validated['answer_text'] ?? null);

        return response()->json([
            'ok' => true,
            'remaining_seconds' => $this->examService->remainingSeconds($attempt),
        ]);
    }

    public function recordViolation(Request $request, CbtExamAttempt $attempt): JsonResponse
    {
        $studentId = Student::query()->where('user_id', $request->user()?->id)->value('id');
        if (! is_numeric($studentId) || $attempt->student_id !== (int) $studentId) {
            abort(403);
        }

        if ($attempt->status !== 'in_progress') {
            return response()->json(['ok' => true, 'tab_switch_count' => $attempt->tab_switch_count]);
        }

        $reason = trim((string) $request->input('reason', 'Pindah tab / meninggalkan layar ujian'));
        $updated = $this->examService->recordViolation($attempt, $reason);

        return response()->json([
            'ok' => true,
            'tab_switch_count' => $updated->tab_switch_count,
        ]);
    }

    public function submit(Request $request, CbtExamAttempt $attempt): RedirectResponse
    {
        $studentId = Student::query()->where('user_id', $request->user()?->id)->value('id');
        if (! is_numeric($studentId) || $attempt->student_id !== (int) $studentId) {
            abort(403);
        }

        $submitted = $this->examService->submitAttempt($attempt);
        $submitted->loadMissing('exam');

        $msg = $submitted->exam->show_result_immediately
            ? "Ujian selesai! Nilai tercatat: {$submitted->total_score}."
            : 'Jawaban ujian berhasil dikirim.';

        return redirect()->route('cbt.exams.index')->with('status', $msg);
    }

    public function results(Request $request, CbtExam $cbtExam): Response
    {
        if (! $this->canViewResults($request->user())) {
            abort(403);
        }

        $cbtExam->load(['subject:id,nama', 'schoolClass:id,nama', 'questionBank:id,title']);

        $attempts = CbtExamAttempt::query()
            ->where('cbt_exam_id', $cbtExam->id)
            ->with(['student:id,nama,nism,nisn', 'answers.question'])
            ->orderByDesc('total_score')
            ->get()
            ->map(fn (CbtExamAttempt $a): array => [
                'id' => $a->id,
                'student_name' => $a->student->nama,
                'student_identifier' => $a->student->nism ?: $a->student->nisn,
                'status' => $a->status,
                'auto_score' => $a->auto_score,
                'manual_score' => $a->manual_score,
                'total_score' => $a->total_score,
                'tab_switch_count' => $a->tab_switch_count,
                'violation_logs' => $a->violation_logs_json ?? [],
                'submitted_at' => $a->submitted_at?->format('Y-m-d H:i'),
                'essay_answers' => $a->answers
                    ->filter(fn (CbtExamAnswer $ans): bool => $ans->question->type === 'essay')
                    ->map(fn (CbtExamAnswer $ans): array => [
                        'id' => $ans->id,
                        'question_text' => $ans->question->question_text,
                        'max_points' => $ans->question->points,
                        'rubric' => $ans->question->correct_answer,
                        'answer_text' => $ans->answer_text,
                        'score_awarded' => $ans->score_awarded,
                    ])
                    ->values()
                    ->all(),
            ]);

        return Inertia::render('cbt/exams/results', [
            'exam' => [
                'id' => $cbtExam->id,
                'title' => $cbtExam->title,
                'subject_name' => $cbtExam->subject->nama,
                'class_name' => $cbtExam->schoolClass->nama ?? 'Semua Kelas',
                'max_tab_switches' => $cbtExam->max_tab_switches,
            ],
            'attempts' => $attempts,
            'canManage' => $this->canManage($request->user()),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function gradeEssay(Request $request, CbtExamAnswer $answer): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'score_awarded' => ['required', 'numeric', 'min:0', 'max:1000'],
        ]);

        $this->examService->gradeEssayAnswer($answer, (float) $validated['score_awarded']);

        return back()->with('status', 'Nilai jawaban esai berhasil diperbarui.');
    }

    public function exportResults(Request $request, CbtExam $cbtExam): BinaryFileResponse
    {
        if (! $this->canViewResults($request->user())) {
            abort(403);
        }

        $path = $this->examService->exportResultsXlsx($cbtExam);

        return response()->download($path, 'hasil-cbt-'.$cbtExam->id.'.xlsx')->deleteFileAfterSend(true);
    }

    public function destroy(Request $request, CbtExam $cbtExam): RedirectResponse
    {
        $this->ensureCanManage($request->user());
        $title = $cbtExam->title;
        $this->audit->record('delete', 'cbt', $cbtExam, ['title' => $title], null);
        $cbtExam->delete();

        return back()->with('status', "Ujian CBT \"{$title}\" telah dihapus.");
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

    private function canViewResults(?User $user): bool
    {
        return $this->canManage($user) || ($user !== null && $user->hasRole(UserRole::Headmaster));
    }

    private function ensureCanManage(?User $user): void
    {
        if (! $this->canManage($user)) {
            abort(403, 'Anda tidak memiliki izin mengelola ujian CBT.');
        }
    }
}
