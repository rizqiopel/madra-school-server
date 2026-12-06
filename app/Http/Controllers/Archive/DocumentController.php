<?php

namespace App\Http\Controllers\Archive;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\User;
use App\Services\AuditService;
use Database\Seeders\DocumentCategorySeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocumentController extends Controller
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        if (! DocumentCategory::query()->exists()) {
            (new DocumentCategorySeeder)->run();
        }

        $user = $request->user();
        $categoryId = $request->integer('category_id');

        $documents = Document::query()
            ->when($categoryId > 0, fn ($q) => $q->where('category_id', $categoryId))
            ->with(['category:id,name', 'uploader:id,name', 'academicPeriod:id,tahun_ajaran,semester'])
            ->orderByDesc('created_at')
            ->get()
            ->filter(fn (Document $doc): bool => $this->canAccess($user, $doc))
            ->values()
            ->map(fn (Document $doc): array => [
                'id' => $doc->id,
                'title' => $doc->title,
                'document_number' => $doc->document_number,
                'document_date' => $doc->document_date?->format('Y-m-d'),
                'category_id' => $doc->category_id,
                'category_name' => $doc->category?->name ?? '—',
                'period_label' => $doc->academicPeriod
                    ? "{$doc->academicPeriod->tahun_ajaran} ({$doc->academicPeriod->semester})"
                    : '—',
                'uploader_name' => $doc->uploader?->name ?? '—',
                'file_name' => $doc->file_name,
                'file_size_human' => $this->formatBytes($doc->file_size),
                'visibility' => $doc->visibility,
                'description' => $doc->description,
            ]);

        return Inertia::render('archive/documents/index', [
            'documents' => $documents,
            'categories' => DocumentCategory::query()->orderBy('name')->get(['id', 'name']),
            'periods' => AcademicPeriod::query()->orderByDesc('is_active')->orderByDesc('tahun_ajaran')->get(['id', 'tahun_ajaran', 'semester']),
            'selectedCategoryId' => $categoryId ?: null,
            'canManage' => $this->canManage($user),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $this->canManage($user)) {
            abort(403, 'Anda tidak memiliki izin mengunggah dokumen arsip.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category_id' => ['required', 'integer', 'exists:document_categories,id'],
            'academic_period_id' => ['nullable', 'integer', 'exists:academic_periods,id'],
            'document_number' => ['nullable', 'string', 'max:100'],
            'document_date' => ['nullable', 'date'],
            'visibility' => ['required', 'in:private,restricted,shared'],
            'description' => ['nullable', 'string', 'max:1000'],
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,webp', 'max:10240'],
        ], [
            'title.required' => 'Judul dokumen wajib diisi.',
            'category_id.required' => 'Kategori arsip wajib dipilih.',
            'file.required' => 'Pilih file dokumen terlebih dahulu.',
            'file.mimes' => 'Format file yang didukung: PDF, Word, Excel, atau gambar (PNG/JPG/WebP).',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $uploaded = $request->file('file');
        $storageDir = storage_path('app/private/uploads/documents');
        File::ensureDirectoryExists($storageDir);

        $originalName = $uploaded->getClientOriginalName();
        $mimeType = (string) ($uploaded->getClientMimeType() ?: 'application/octet-stream');
        $size = (int) $uploaded->getSize();
        $storedFilename = now()->format('Ymd_His').'_'.uniqid().'.'.$uploaded->getClientOriginalExtension();
        $uploaded->move($storageDir, $storedFilename);

        $document = Document::query()->create([
            'category_id' => $validated['category_id'],
            'uploaded_by' => $user?->id,
            'academic_period_id' => $validated['academic_period_id'] ?? null,
            'title' => $validated['title'],
            'document_number' => $validated['document_number'] ?? null,
            'document_date' => $validated['document_date'] ?? null,
            'file_path' => 'uploads/documents/'.$storedFilename,
            'file_name' => $originalName,
            'mime_type' => $mimeType,
            'file_size' => $size,
            'description' => $validated['description'] ?? null,
            'visibility' => $validated['visibility'],
        ]);

        $this->audit->record('create', 'archive', $document, null, [
            'title' => $document->title,
            'visibility' => $document->visibility,
        ]);

        return redirect()
            ->route('archive.documents.index')
            ->with('status', "Dokumen \"{$document->title}\" berhasil diarsipkan.");
    }

    public function download(Request $request, Document $document): BinaryFileResponse
    {
        if (! $this->canAccess($request->user(), $document)) {
            abort(403, 'Anda tidak memiliki izin mengunduh dokumen ini.');
        }

        $fullPath = storage_path('app/private/'.$document->file_path);
        if (! File::exists($fullPath)) {
            abort(404, 'File arsip tidak ditemukan di penyimpanan.');
        }

        $this->audit->record('download', 'archive', $document);

        return response()->download($fullPath, $document->file_name);
    }

    public function destroy(Request $request, Document $document): RedirectResponse
    {
        if (! $this->canManage($request->user())) {
            abort(403);
        }

        $this->audit->record('delete', 'archive', $document, ['title' => $document->title]);
        $document->delete();

        return redirect()
            ->route('archive.documents.index')
            ->with('status', "Dokumen \"{$document->title}\" berhasil dihapus (soft delete).");
    }

    protected function canManage(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole([
            UserRole::SuperAdmin,
            UserRole::Operator,
            UserRole::HeadOfAdministration,
            UserRole::Staff,
        ]);
    }

    protected function canAccess(?User $user, Document $document): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->hasAnyRole([UserRole::SuperAdmin, UserRole::Operator])) {
            return true;
        }

        if ($document->visibility === 'private') {
            return $document->uploaded_by === $user->id;
        }

        if ($document->visibility === 'restricted') {
            return ! $user->hasRole(UserRole::Siswa);
        }

        return true;
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return "{$bytes} B";
        }
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return number_format($bytes / 1048576, 2).' MB';
    }
}
