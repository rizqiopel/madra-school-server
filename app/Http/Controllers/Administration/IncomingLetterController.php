<?php

namespace App\Http\Controllers\Administration;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\IncomingLetter;
use App\Models\LetterClassification;
use App\Models\SchoolProfile;
use App\Models\User;
use App\Services\AuditService;
use App\Services\LetterheadService;
use App\Services\LetterNumberingService;
use App\Services\LetterTemplateService;
use Database\Seeders\LetterDefaultsSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class IncomingLetterController extends Controller
{
    public function __construct(
        private readonly LetterNumberingService $numbering,
        private readonly LetterheadService $letterhead,
        private readonly LetterTemplateService $templateService,
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        if (! LetterClassification::query()->exists()) {
            (new LetterDefaultsSeeder)->run();
        }

        $user = $request->user();
        $statusFilter = trim((string) $request->query('status', ''));
        $yearFilter = $request->integer('year');

        $letters = IncomingLetter::query()
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->when($yearFilter > 0, fn ($q) => $q->where('agenda_year', $yearFilter))
            ->with([
                'classification:id,code,name',
                'creator:id,name',
                'dispositions.recipient:id,name',
                'dispositions.sender:id,name',
            ])
            ->orderByDesc('received_date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (IncomingLetter $letter): array => [
                'id' => $letter->id,
                'agenda_number' => $letter->agenda_number,
                'agenda_year' => $letter->agenda_year,
                'letter_number' => $letter->letter_number,
                'letter_date' => $letter->letter_date->format('Y-m-d'),
                'received_date' => $letter->received_date->format('Y-m-d'),
                'sender' => $letter->sender,
                'subject' => $letter->subject,
                'summary' => $letter->summary,
                'urgency' => $letter->urgency,
                'classification_id' => $letter->classification_id,
                'classification_label' => $letter->classification
                    ? "{$letter->classification->code} — {$letter->classification->name}"
                    : '—',
                'status' => $letter->status,
                'has_file' => $letter->file_path !== null,
                'file_name' => $letter->file_name,
                'creator_name' => $letter->creator->name ?? '—',
                'dispositions_count' => $letter->dispositions->count(),
                'dispositions' => $letter->dispositions->map(fn ($disp): array => [
                    'id' => $disp->id,
                    'from_name' => $disp->sender->name ?? '—',
                    'to_user_id' => $disp->to_user_id,
                    'to_name' => $disp->recipient->name ?? '—',
                    'instruction' => $disp->instruction,
                    'urgency' => $disp->urgency,
                    'due_date' => $disp->due_date?->format('Y-m-d'),
                    'status' => $disp->status,
                    'completion_note' => $disp->completion_note,
                    'completed_at' => $disp->completed_at?->format('Y-m-d H:i'),
                ])->values()->all(),
            ]);

        $recipients = User::query()
            ->where('is_active', true)
            ->where('role', '!=', UserRole::Siswa->value)
            ->orderBy('name')
            ->get(['id', 'name', 'role'])
            ->map(fn (User $u): array => [
                'id' => $u->id,
                'name' => $u->name,
                'role_label' => $u->role->label(),
            ]);

        $years = IncomingLetter::query()
            ->select('agenda_year')
            ->distinct()
            ->orderByDesc('agenda_year')
            ->pluck('agenda_year')
            ->values();

        return Inertia::render('administration/incoming-letters/index', [
            'letters' => $letters,
            'classifications' => LetterClassification::query()
                ->where('is_active', true)
                ->orderBy('code')
                ->get(['id', 'code', 'name']),
            'recipients' => $recipients,
            'years' => $years,
            'filters' => [
                'status' => $statusFilter,
                'year' => $yearFilter ?: null,
            ],
            'canManage' => $this->canManage($user),
            'canDispose' => $this->canDispose($user),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $this->canManage($request->user())) {
            abort(403, 'Anda tidak memiliki izin mencatat surat masuk.');
        }

        $validated = $request->validate([
            'letter_number' => ['required', 'string', 'max:120'],
            'letter_date' => ['required', 'date'],
            'received_date' => ['required', 'date'],
            'sender' => ['required', 'string', 'max:200'],
            'subject' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'urgency' => ['required', 'in:biasa,penting,segera,rahasia'],
            'classification_id' => ['nullable', 'integer', 'exists:letter_classifications,id'],
            'status' => ['nullable', 'in:baru,didisposisikan,diproses,selesai'],
            'file' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg,webp', 'max:10240'],
        ], [
            'letter_number.required' => 'Nomor surat asal wajib diisi.',
            'sender.required' => 'Pengirim / instansi asal wajib diisi.',
            'subject.required' => 'Perihal surat wajib diisi.',
            'file.mimes' => 'Lampiran surat masuk harus berupa PDF atau gambar (PNG/JPG/WebP).',
            'file.max' => 'Ukuran lampiran maksimal 10 MB.',
        ]);

        $fileMeta = $this->storeUploadedFile($request);

        $letter = DB::transaction(function () use ($validated, $fileMeta, $request): IncomingLetter {
            $agenda = $this->numbering->nextIncomingAgenda($validated['received_date']);

            return IncomingLetter::query()->create([
                'agenda_sequence' => $agenda['sequence'],
                'agenda_year' => $agenda['year'],
                'agenda_number' => $agenda['agenda_number'],
                'letter_number' => trim($validated['letter_number']),
                'letter_date' => $validated['letter_date'],
                'received_date' => $validated['received_date'],
                'sender' => trim($validated['sender']),
                'subject' => trim($validated['subject']),
                'summary' => $validated['summary'] ?? null,
                'urgency' => $validated['urgency'],
                'classification_id' => $validated['classification_id'] ?? null,
                'status' => $validated['status'] ?? 'baru',
                'file_path' => $fileMeta['file_path'],
                'file_name' => $fileMeta['file_name'],
                'mime_type' => $fileMeta['mime_type'],
                'file_size' => $fileMeta['file_size'],
                'created_by' => $request->user()?->id,
            ]);
        });

        $this->audit->record('create', 'administration', $letter, null, [
            'agenda_number' => $letter->agenda_number,
            'letter_number' => $letter->letter_number,
            'sender' => $letter->sender,
            'subject' => $letter->subject,
        ]);

        return back()->with('status', "Surat masuk {$letter->agenda_number} berhasil dicatat.");
    }

    public function update(Request $request, IncomingLetter $incomingLetter): RedirectResponse
    {
        if (! $this->canManage($request->user())) {
            abort(403, 'Anda tidak memiliki izin mengubah surat masuk.');
        }

        $validated = $request->validate([
            'letter_number' => ['required', 'string', 'max:120'],
            'letter_date' => ['required', 'date'],
            'received_date' => ['required', 'date'],
            'sender' => ['required', 'string', 'max:200'],
            'subject' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'urgency' => ['required', 'in:biasa,penting,segera,rahasia'],
            'classification_id' => ['nullable', 'integer', 'exists:letter_classifications,id'],
            'status' => ['required', 'in:baru,didisposisikan,diproses,selesai'],
            'file' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg,webp', 'max:10240'],
        ]);

        $old = [
            'letter_number' => $incomingLetter->letter_number,
            'subject' => $incomingLetter->subject,
            'status' => $incomingLetter->status,
        ];

        $updateData = [
            'letter_number' => trim($validated['letter_number']),
            'letter_date' => $validated['letter_date'],
            'received_date' => $validated['received_date'],
            'sender' => trim($validated['sender']),
            'subject' => trim($validated['subject']),
            'summary' => $validated['summary'] ?? null,
            'urgency' => $validated['urgency'],
            'classification_id' => $validated['classification_id'] ?? null,
            'status' => $validated['status'],
        ];

        if ($request->hasFile('file')) {
            $fileMeta = $this->storeUploadedFile($request);
            $updateData = array_merge($updateData, $fileMeta);
        }

        $incomingLetter->update($updateData);

        $this->audit->record('update', 'administration', $incomingLetter, $old, [
            'letter_number' => $incomingLetter->letter_number,
            'subject' => $incomingLetter->subject,
            'status' => $incomingLetter->status,
        ]);

        return back()->with('status', "Surat masuk {$incomingLetter->agenda_number} berhasil diperbarui.");
    }

    public function destroy(Request $request, IncomingLetter $incomingLetter): RedirectResponse
    {
        if (! $this->canManage($request->user())) {
            abort(403, 'Anda tidak memiliki izin menghapus surat masuk.');
        }

        $agenda = $incomingLetter->agenda_number;
        $this->audit->record('delete', 'administration', $incomingLetter, [
            'agenda_number' => $agenda,
            'subject' => $incomingLetter->subject,
        ], null);

        $incomingLetter->delete();

        return back()->with('status', "Surat masuk {$agenda} telah dihapus.");
    }

    public function download(Request $request, IncomingLetter $incomingLetter): BinaryFileResponse
    {
        if (! $this->canViewFile($request->user(), $incomingLetter)) {
            abort(403, 'Anda tidak memiliki izin mengunduh lampiran surat ini.');
        }

        if ($incomingLetter->file_path === null) {
            abort(404, 'Surat masuk ini tidak memiliki lampiran.');
        }

        $fullPath = storage_path('app/private/'.$incomingLetter->file_path);
        if (! is_file($fullPath)) {
            abort(404, 'File lampiran tidak ditemukan di server.');
        }

        return response()->download($fullPath, $incomingLetter->file_name ?? basename($fullPath));
    }

    public function dispositionSheet(Request $request, IncomingLetter $incomingLetter): HttpResponse
    {
        if (! $this->canViewFile($request->user(), $incomingLetter)) {
            abort(403, 'Anda tidak memiliki izin melihat lembar disposisi ini.');
        }

        $incomingLetter->load(['classification', 'dispositions.recipient', 'dispositions.sender']);
        $school = SchoolProfile::current();
        $school?->loadMissing('headmaster');

        return response()->view('pdf.disposition-sheet', [
            'letter' => $incomingLetter,
            'school' => $school,
            'letterhead' => $this->letterhead->getConfig($school),
            'letterDateFormatted' => $this->templateService->formatIndonesianDate($incomingLetter->letter_date),
            'receivedDateFormatted' => $this->templateService->formatIndonesianDate($incomingLetter->received_date),
            'printedAt' => $this->templateService->formatIndonesianDate(now()),
        ]);
    }

    /**
     * @return array{file_path: string|null, file_name: string|null, mime_type: string|null, file_size: int|null}
     */
    private function storeUploadedFile(Request $request): array
    {
        $uploaded = $request->file('file');
        if ($uploaded === null) {
            return [
                'file_path' => null,
                'file_name' => null,
                'mime_type' => null,
                'file_size' => null,
            ];
        }

        $storageDir = storage_path('app/private/uploads/letters/incoming');
        File::ensureDirectoryExists($storageDir);

        $originalName = $uploaded->getClientOriginalName();
        $mimeType = (string) ($uploaded->getClientMimeType() ?: 'application/octet-stream');
        $size = (int) $uploaded->getSize();
        $storedFilename = now()->format('Ymd_His').'_'.uniqid().'.'.$uploaded->getClientOriginalExtension();
        $uploaded->move($storageDir, $storedFilename);

        return [
            'file_path' => 'uploads/letters/incoming/'.$storedFilename,
            'file_name' => $originalName,
            'mime_type' => $mimeType,
            'file_size' => $size,
        ];
    }

    private function canManage(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole([
            UserRole::SuperAdmin,
            UserRole::Operator,
            UserRole::HeadOfAdministration,
            UserRole::Staff,
        ]);
    }

    private function canDispose(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole([
            UserRole::SuperAdmin,
            UserRole::Headmaster,
            UserRole::HeadOfAdministration,
            UserRole::Operator,
        ]);
    }

    private function canViewFile(?User $user, IncomingLetter $letter): bool
    {
        if ($user === null) {
            return false;
        }

        if ($this->canManage($user) || $user->hasRole(UserRole::Headmaster)) {
            return true;
        }

        return $letter->dispositions()->where('to_user_id', $user->id)->exists();
    }
}
