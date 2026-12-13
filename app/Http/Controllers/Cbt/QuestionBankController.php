<?php

namespace App\Http\Controllers\Cbt;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\User;
use App\Services\AuditService;
use App\Services\QuestionExcelService;
use App\Services\TeacherScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class QuestionBankController extends Controller
{
    public function __construct(
        private readonly QuestionExcelService $excelService,
        private readonly AuditService $audit,
        private readonly TeacherScopeService $scope,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $taughtSubjectIds = $this->scope->taughtSubjectIds($user);

        $banks = QuestionBank::query()
            ->when($taughtSubjectIds !== null, function ($q) use ($taughtSubjectIds, $user): void {
                $q->where(function ($inner) use ($taughtSubjectIds, $user): void {
                    $inner->where('created_by', $user?->id)
                        ->orWhereIn('subject_id', $taughtSubjectIds);
                });
            })
            ->with(['subject:id,kode,nama', 'creator:id,name'])
            ->withCount('questions')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (QuestionBank $b): array => [
                'id' => $b->id,
                'title' => $b->title,
                'subject_id' => $b->subject_id,
                'subject_name' => $b->subject->nama,
                'grade_level' => $b->grade_level,
                'description' => $b->description,
                'questions_count' => $b->questions_count,
                'creator_name' => $b->creator->name ?? '—',
            ]);

        return Inertia::render('cbt/question-banks/index', [
            'banks' => $banks,
            'subjects' => Subject::query()
                ->when($taughtSubjectIds !== null, fn ($q) => $q->whereIn('id', $taughtSubjectIds))
                ->orderBy('nama')
                ->get(['id', 'kode', 'nama']),
            'canManage' => $this->canManage($request->user()),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'grade_level' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $user = $request->user();
        if (! $this->scope->bypasses($user)
            && ! in_array((int) $validated['subject_id'], $this->scope->taughtSubjectIds($user) ?? [], true)) {
            abort(403, 'Anda hanya dapat membuat bank soal untuk mata pelajaran yang Anda ampu.');
        }

        $bank = QuestionBank::query()->create([
            'title' => trim($validated['title']),
            'subject_id' => (int) $validated['subject_id'],
            'grade_level' => $validated['grade_level'] ?? null,
            'description' => $validated['description'] ?? null,
            'created_by' => $request->user()?->id,
        ]);

        $this->audit->record('create', 'cbt', $bank, null, $bank->only(['title', 'subject_id']));

        return redirect()
            ->route('cbt.question-banks.show', $bank)
            ->with('status', "Bank soal \"{$bank->title}\" berhasil dibuat.");
    }

    public function show(Request $request, QuestionBank $questionBank): Response
    {
        $this->ensureCanAccessBank($request->user(), $questionBank);

        $questionBank->load(['subject:id,kode,nama', 'questions']);

        return Inertia::render('cbt/question-banks/show', [
            'bank' => [
                'id' => $questionBank->id,
                'title' => $questionBank->title,
                'subject_name' => $questionBank->subject->nama,
                'grade_level' => $questionBank->grade_level,
                'description' => $questionBank->description,
            ],
            'questions' => $questionBank->questions->map(fn (Question $q): array => [
                'id' => $q->id,
                'type' => $q->type,
                'question_text' => $q->question_text,
                'options_json' => $q->options_json ?? [],
                'correct_answer' => $q->correct_answer,
                'points' => $q->points,
                'order_index' => $q->order_index,
            ])->values(),
            'canManage' => $this->canManage($request->user()),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function storeQuestion(Request $request, QuestionBank $questionBank): RedirectResponse
    {
        $this->ensureCanManage($request->user());
        $this->ensureCanAccessBank($request->user(), $questionBank);

        $validated = $request->validate([
            'type' => ['required', 'in:multiple_choice,true_false,essay'],
            'question_text' => ['required', 'string', 'max:5000'],
            'option_a' => ['nullable', 'string', 'max:1000'],
            'option_b' => ['nullable', 'string', 'max:1000'],
            'option_c' => ['nullable', 'string', 'max:1000'],
            'option_d' => ['nullable', 'string', 'max:1000'],
            'option_e' => ['nullable', 'string', 'max:1000'],
            'correct_answer' => ['nullable', 'string', 'max:2000'],
            'points' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $options = null;
        $correct = trim((string) ($validated['correct_answer'] ?? ''));

        if ($validated['type'] === 'multiple_choice') {
            $options = [];
            foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d', 'E' => 'option_e'] as $key => $field) {
                $val = trim((string) ($validated[$field] ?? ''));
                if ($val !== '') {
                    $options[] = ['key' => $key, 'text' => $val];
                }
            }
            if (count($options) < 2) {
                return back()->withErrors(['option_a' => 'Minimal isi 2 pilihan jawaban (Opsi A & B).']);
            }
            $correct = strtoupper($correct);
        } elseif ($validated['type'] === 'true_false') {
            $options = [
                ['key' => 'true', 'text' => 'Benar'],
                ['key' => 'false', 'text' => 'Salah'],
            ];
            $correct = strtolower($correct) === 'true' ? 'true' : 'false';
        }

        $nextOrder = ((int) Question::query()->where('question_bank_id', $questionBank->id)->max('order_index')) + 1;

        Question::query()->create([
            'question_bank_id' => $questionBank->id,
            'type' => $validated['type'],
            'question_text' => trim($validated['question_text']),
            'options_json' => $options,
            'correct_answer' => $correct !== '' ? $correct : null,
            'points' => (int) $validated['points'],
            'order_index' => $nextOrder,
        ]);

        return back()->with('status', 'Soal berhasil ditambahkan ke bank soal.');
    }

    public function destroyQuestion(Request $request, QuestionBank $questionBank, Question $question): RedirectResponse
    {
        $this->ensureCanManage($request->user());
        $this->ensureCanAccessBank($request->user(), $questionBank);
        if ($question->question_bank_id !== $questionBank->id) {
            abort(404);
        }

        $question->delete();

        return back()->with('status', 'Soal telah dihapus.');
    }

    public function template(): BinaryFileResponse
    {
        $path = $this->excelService->generateTemplateXlsx();

        return response()->download($path, 'template-impor-soal-cbt.xlsx')->deleteFileAfterSend(true);
    }

    public function import(Request $request, QuestionBank $questionBank): RedirectResponse
    {
        $this->ensureCanManage($request->user());
        $this->ensureCanAccessBank($request->user(), $questionBank);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:5120'],
        ], [
            'file.mimes' => 'File impor soal harus berformat Excel (.xlsx).',
        ]);

        $uploaded = $request->file('file');
        if ($uploaded === null) {
            return back()->withErrors(['file' => 'Pilih file .xlsx terlebih dahulu.']);
        }

        $result = $this->excelService->importFromXlsx($questionBank, $uploaded->getRealPath());

        return back()->with('status', "Berhasil mengimpor {$result['imported']} soal (dilewati: {$result['skipped']}).");
    }

    public function destroy(Request $request, QuestionBank $questionBank): RedirectResponse
    {
        $this->ensureCanManage($request->user());
        $this->ensureCanAccessBank($request->user(), $questionBank);
        $title = $questionBank->title;
        $this->audit->record('delete', 'cbt', $questionBank, ['title' => $title], null);
        $questionBank->delete();

        return redirect()
            ->route('cbt.question-banks.index')
            ->with('status', "Bank soal \"{$title}\" telah dihapus.");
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

    private function ensureCanManage(?User $user): void
    {
        if (! $this->canManage($user)) {
            abort(403, 'Anda tidak memiliki izin mengelola bank soal.');
        }
    }

    private function ensureCanAccessBank(?User $user, QuestionBank $questionBank): void
    {
        if ($this->scope->bypasses($user)) {
            return;
        }

        $isOwner = (int) $questionBank->created_by === (int) $user?->id;
        $isTaughtSubject = in_array((int) $questionBank->subject_id, $this->scope->taughtSubjectIds($user) ?? [], true);

        if (! $isOwner && ! $isTaughtSubject) {
            abort(403, 'Anda hanya dapat mengakses bank soal yang Anda buat atau mapel yang Anda ampu.');
        }
    }
}
