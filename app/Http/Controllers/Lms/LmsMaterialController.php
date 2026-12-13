<?php

namespace App\Http\Controllers\Lms;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\ClassEnrollment;
use App\Models\LmsMaterial;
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

class LmsMaterialController extends Controller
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
        $subjectFilter = $request->integer('subject_id');

        $studentClassId = null;
        if ($isStudent) {
            $studentId = Student::query()->where('user_id', $user->id)->value('id');
            if (is_numeric($studentId)) {
                $studentClassId = ClassEnrollment::query()
                    ->where('student_id', (int) $studentId)
                    ->orderByDesc('id')
                    ->value('class_id');
            }
        }

        $allowedClassIds = $this->scope->allowedClassIds($user, $activePeriod?->id);
        $taughtSubjectIds = $this->scope->taughtSubjectIds($user, $activePeriod?->id);

        $materials = LmsMaterial::query()
            ->when($subjectFilter > 0, fn ($q) => $q->where('subject_id', $subjectFilter))
            ->when($taughtSubjectIds !== null, fn ($q) => $q->whereIn('subject_id', $taughtSubjectIds))
            ->when($allowedClassIds !== null, function ($q) use ($allowedClassIds, $user): void {
                $q->where(function ($inner) use ($allowedClassIds, $user): void {
                    $inner->whereIn('class_id', $allowedClassIds)
                        ->orWhere('created_by', $user?->id);
                });
            })
            ->when($isStudent, function ($q) use ($studentClassId): void {
                $q->where(function ($inner) use ($studentClassId): void {
                    $inner->whereNull('class_id');
                    if (is_numeric($studentClassId)) {
                        $inner->orWhere('class_id', (int) $studentClassId);
                    }
                });
            })
            ->with(['subject:id,kode,nama', 'schoolClass:id,nama', 'creator:id,name'])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (LmsMaterial $m): array => [
                'id' => $m->id,
                'title' => $m->title,
                'subject_name' => $m->subject->nama,
                'class_name' => $m->schoolClass->nama ?? 'Semua Kelas',
                'content' => $m->content,
                'has_file' => $m->file_path !== null,
                'file_name' => $m->file_name,
                'creator_name' => $m->creator->name ?? '—',
                'created_at' => $m->created_at?->format('Y-m-d H:i'),
            ]);

        return Inertia::render('lms/materials/index', [
            'materials' => $materials,
            'subjects' => Subject::query()
                ->when($taughtSubjectIds !== null, fn ($q) => $q->whereIn('id', $taughtSubjectIds))
                ->orderBy('nama')
                ->get(['id', 'kode', 'nama']),
            'classes' => $canManage
                ? SchoolClass::query()
                    ->when($activePeriod !== null, fn ($q) => $q->where('academic_period_id', $activePeriod->id))
                    ->when($allowedClassIds !== null, fn ($q) => $q->whereIn('id', $allowedClassIds))
                    ->orderBy('tingkat')
                    ->orderBy('nama')
                    ->get(['id', 'nama'])
                : [],
            'selectedSubjectId' => $subjectFilter ?: null,
            'canManage' => $canManage,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $this->canManage($request->user())) {
            abort(403, 'Anda tidak memiliki izin mengunggah materi.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'content' => ['nullable', 'string', 'max:10000'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,png,jpg,jpeg,webp', 'max:15360'],
        ]);

        $user = $request->user();
        $classId = isset($validated['class_id']) ? (int) $validated['class_id'] : 0;
        $subjectId = (int) $validated['subject_id'];

        if (! $this->scope->bypasses($user)) {
            if ($classId === 0 || ! $this->scope->canTeach($user, $classId, $subjectId)) {
                abort(403, 'Anda hanya dapat membagikan materi pada kelas dan mapel yang Anda ampu.');
            }
        }

        $filePath = null;
        $fileName = null;
        $mimeType = null;
        $fileSize = null;

        $uploaded = $request->file('file');
        if ($uploaded !== null) {
            $dir = storage_path('app/private/uploads/lms/materials');
            File::ensureDirectoryExists($dir);
            $fileName = $uploaded->getClientOriginalName();
            $mimeType = (string) ($uploaded->getClientMimeType() ?: 'application/octet-stream');
            $fileSize = (int) $uploaded->getSize();
            $stored = now()->format('Ymd_His').'_'.uniqid().'.'.$uploaded->getClientOriginalExtension();
            $uploaded->move($dir, $stored);
            $filePath = 'uploads/lms/materials/'.$stored;
        }

        $activePeriod = AcademicPeriod::active();

        $material = LmsMaterial::query()->create([
            'title' => trim($validated['title']),
            'academic_period_id' => $activePeriod?->id,
            'subject_id' => (int) $validated['subject_id'],
            'class_id' => $validated['class_id'] ?? null,
            'content' => $validated['content'] ?? null,
            'file_path' => $filePath,
            'file_name' => $fileName,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'created_by' => $request->user()?->id,
        ]);

        $this->audit->record('create', 'lms', $material, null, $material->only(['title', 'subject_id']));

        return back()->with('status', "Materi \"{$material->title}\" berhasil dipublikasikan.");
    }

    public function download(LmsMaterial $lmsMaterial): BinaryFileResponse
    {
        $user = request()->user();

        if (! $this->scope->bypasses($user) && ! ($user !== null && $user->hasRole(UserRole::Siswa))) {
            $isOwner = (int) $lmsMaterial->created_by === (int) $user?->id;
            $classId = (int) ($lmsMaterial->class_id ?? 0);

            if (! $isOwner && $classId > 0 && ! $this->scope->canAccessClass($user, $classId, $lmsMaterial->academic_period_id)) {
                abort(403, 'Anda tidak memiliki akses ke materi tersebut.');
            }
        }

        if ($lmsMaterial->file_path === null) {
            abort(404);
        }

        $fullPath = storage_path('app/private/'.$lmsMaterial->file_path);
        if (! is_file($fullPath)) {
            abort(404);
        }

        return response()->download($fullPath, $lmsMaterial->file_name ?? basename($fullPath));
    }

    public function destroy(Request $request, LmsMaterial $lmsMaterial): RedirectResponse
    {
        if (! $this->canManage($request->user())) {
            abort(403);
        }

        if (! $this->scope->bypasses($request->user()) && (int) $lmsMaterial->created_by !== (int) $request->user()?->id) {
            abort(403, 'Anda hanya dapat menghapus materi yang Anda buat sendiri.');
        }

        $title = $lmsMaterial->title;
        $lmsMaterial->delete();

        return back()->with('status', "Materi \"{$title}\" telah dihapus.");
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
