<?php

namespace App\Http\Controllers\Administration;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\LetterRequest;
use App\Models\LetterTemplate;
use App\Models\OutgoingLetter;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\AuditService;
use App\Services\LetterNumberingService;
use App\Services\LetterTemplateService;
use Database\Seeders\LetterDefaultsSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class LetterRequestController extends Controller
{
    public function __construct(
        private readonly LetterNumberingService $numbering,
        private readonly LetterTemplateService $templateService,
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        if (! LetterTemplate::query()->exists()) {
            (new LetterDefaultsSeeder)->run();
        }

        $user = $request->user();
        $canProcess = $this->canProcess($user);
        $statusFilter = trim((string) $request->query('status', ''));

        $requests = LetterRequest::query()
            ->when(! $canProcess, fn ($q) => $q->where('requester_user_id', $user?->id))
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->with([
                'template:id,code,name,target_role',
                'requester:id,name',
                'student:id,nama,nism,nisn',
                'teacher:id,nama,nip',
                'processor:id,name',
                'outgoingLetter:id,letter_number,status',
            ])
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (LetterRequest $r): array => [
                'id' => $r->id,
                'request_number' => $r->request_number,
                'template_id' => $r->template_id,
                'template_name' => $r->template->name,
                'requester_name' => $r->requester->name,
                'subject_person' => $r->student->nama ?? $r->teacher->nama ?? $r->requester->name,
                'purpose' => $r->purpose,
                'status' => $r->status,
                'rejection_reason' => $r->rejection_reason,
                'processor_name' => $r->processor->name ?? null,
                'processed_at' => $r->processed_at?->format('Y-m-d H:i'),
                'outgoing_letter_id' => $r->outgoing_letter_id,
                'letter_number' => $r->outgoingLetter->letter_number ?? null,
                'created_at' => $r->created_at?->format('Y-m-d H:i'),
            ]);

        $allowedTargetRoles = $canProcess
            ? ['all', 'siswa', 'staff']
            : ($user?->hasRole(UserRole::Siswa) ? ['all', 'siswa'] : ['all', 'staff']);

        $templates = LetterTemplate::query()
            ->where('is_active', true)
            ->where('is_service_available', true)
            ->whereIn('target_role', $allowedTargetRoles)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'target_role', 'variables_json']);

        return Inertia::render('administration/letter-requests/index', [
            'requests' => $requests,
            'templates' => $templates,
            'students' => $canProcess
                ? Student::query()->where('status', 'aktif')->orderBy('nama')->get(['id', 'nama', 'nism', 'nisn'])
                : [],
            'teachers' => $canProcess
                ? Teacher::query()->where('status', 'aktif')->orderBy('nama')->get(['id', 'nama', 'nip'])
                : [],
            'canProcess' => $canProcess,
            'statusFilter' => $statusFilter,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        $canProcess = $this->canProcess($user);

        $validated = $request->validate([
            'template_id' => ['required', 'integer', 'exists:letter_templates,id'],
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'purpose' => ['required', 'string', 'max:1000'],
            'hari_tanggal' => ['nullable', 'string', 'max:120'],
            'tempat' => ['nullable', 'string', 'max:200'],
            'quick_issue' => ['boolean'],
        ], [
            'template_id.required' => 'Pilih jenis surat terlebih dahulu.',
            'purpose.required' => 'Keperluan surat wajib diisi.',
        ]);

        $template = LetterTemplate::query()->findOrFail((int) $validated['template_id']);
        if (! $template->is_service_available || ! $template->is_active) {
            abort(422, 'Template surat ini tidak tersedia untuk layanan surat.');
        }

        $studentId = $canProcess
            ? (isset($validated['student_id']) ? (int) $validated['student_id'] : null)
            : Student::query()->where('user_id', $user->id)->value('id');
        $teacherId = $canProcess
            ? (isset($validated['teacher_id']) ? (int) $validated['teacher_id'] : null)
            : Teacher::query()->where('user_id', $user->id)->value('id');

        $quickIssue = $canProcess && (bool) ($validated['quick_issue'] ?? false);

        $letterRequest = DB::transaction(function () use ($validated, $template, $user, $studentId, $teacherId, $quickIssue): LetterRequest {
            $req = LetterRequest::query()->create([
                'request_number' => $this->numbering->nextRequestNumber(),
                'template_id' => $template->id,
                'requester_user_id' => $user->id,
                'student_id' => is_numeric($studentId) ? (int) $studentId : null,
                'teacher_id' => is_numeric($teacherId) ? (int) $teacherId : null,
                'purpose' => trim($validated['purpose']),
                'payload_json' => [
                    'hari_tanggal' => $validated['hari_tanggal'] ?? null,
                    'tempat' => $validated['tempat'] ?? null,
                ],
                'status' => 'pending',
            ]);

            if ($quickIssue) {
                $this->issueLetterForRequest($req, $user);
            }

            return $req->fresh() ?? $req;
        });

        $this->audit->record('create', 'administration', $letterRequest, null, [
            'request_number' => $letterRequest->request_number,
            'template_id' => $letterRequest->template_id,
            'status' => $letterRequest->status,
        ]);

        $message = $letterRequest->status === 'approved'
            ? "Surat layanan {$letterRequest->request_number} berhasil diterbitkan dan siap diunduh (PDF)."
            : "Pengajuan surat {$letterRequest->request_number} berhasil dikirim ke Tata Usaha.";

        return back()->with('status', $message);
    }

    public function approve(Request $request, LetterRequest $letterRequest): RedirectResponse
    {
        $user = $request->user();
        if ($user === null || ! $this->canProcess($user)) {
            abort(403, 'Anda tidak memiliki izin menyetujui pengajuan surat.');
        }

        if ($letterRequest->status !== 'pending') {
            return back()->with('status', 'Pengajuan surat ini sudah diproses sebelumnya.');
        }

        DB::transaction(function () use ($letterRequest, $user): void {
            $this->issueLetterForRequest($letterRequest, $user);
        });

        $letterRequest->refresh();
        $this->audit->record('update', 'administration', $letterRequest, ['status' => 'pending'], [
            'status' => 'approved',
            'outgoing_letter_id' => $letterRequest->outgoing_letter_id,
        ]);

        return back()->with('status', "Pengajuan {$letterRequest->request_number} disetujui dan surat keluar berhasil diterbitkan.");
    }

    public function reject(Request $request, LetterRequest $letterRequest): RedirectResponse
    {
        $user = $request->user();
        if ($user === null || ! $this->canProcess($user)) {
            abort(403, 'Anda tidak memiliki izin menolak pengajuan surat.');
        }

        if ($letterRequest->status !== 'pending') {
            return back()->with('status', 'Pengajuan surat ini sudah diproses sebelumnya.');
        }

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $letterRequest->update([
            'status' => 'rejected',
            'rejection_reason' => trim($validated['rejection_reason']),
            'processed_by' => $user->id,
            'processed_at' => now(),
        ]);

        $this->audit->record('update', 'administration', $letterRequest, ['status' => 'pending'], [
            'status' => 'rejected',
            'rejection_reason' => $letterRequest->rejection_reason,
        ]);

        return back()->with('status', "Pengajuan {$letterRequest->request_number} telah ditolak.");
    }

    private function issueLetterForRequest(LetterRequest $letterRequest, User $processor): OutgoingLetter
    {
        $letterRequest->loadMissing(['template.classification', 'student', 'teacher', 'requester']);
        $template = $letterRequest->template;
        $school = SchoolProfile::current();
        $school?->loadMissing('headmaster');

        $generated = $this->numbering->nextOutgoingNumber($template->classification, now());
        $payload = is_array($letterRequest->payload_json) ? $letterRequest->payload_json : [];

        $context = $this->templateService->buildContext(
            school: $school,
            student: $letterRequest->student,
            teacher: $letterRequest->teacher,
            extra: [
                'nomor_surat' => $generated['letter_number'],
                'tanggal_surat' => $this->templateService->formatIndonesianDate(now()),
                'keperluan' => $letterRequest->purpose,
                'hari_tanggal' => is_string($payload['hari_tanggal'] ?? null) ? $payload['hari_tanggal'] : null,
                'tempat' => is_string($payload['tempat'] ?? null) ? $payload['tempat'] : null,
            ],
        );

        $recipient = $letterRequest->student->nama
            ?? $letterRequest->teacher->nama
            ?? $letterRequest->requester->name;

        $headmaster = $school?->headmaster;

        $outgoing = OutgoingLetter::query()->create([
            'sequence_number' => $generated['sequence'],
            'sequence_year' => $generated['year'],
            'letter_number' => $generated['letter_number'],
            'letter_date' => now()->toDateString(),
            'classification_id' => $template->classification_id,
            'template_id' => $template->id,
            'recipient' => $recipient,
            'subject' => $this->templateService->renderText($template->subject_template, $context),
            'body_html' => $this->templateService->renderHtml($template->body_template, $context),
            'metadata_json' => [
                'letter_request_id' => $letterRequest->id,
                'student_id' => $letterRequest->student_id,
                'teacher_id' => $letterRequest->teacher_id,
            ],
            'status' => 'final',
            'signed_by_name' => $headmaster->nama ?? $school->nama_kepala_madrasah ?? 'Kepala Madrasah',
            'signed_by_nip' => $headmaster?->nip,
            'signed_by_title' => 'Kepala Madrasah',
            'verification_token' => Str::random(32),
            'created_by' => $processor->id,
        ]);

        $letterRequest->update([
            'status' => 'approved',
            'processed_by' => $processor->id,
            'processed_at' => now(),
            'outgoing_letter_id' => $outgoing->id,
        ]);

        return $outgoing;
    }

    private function canProcess(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole([
            UserRole::SuperAdmin,
            UserRole::Headmaster,
            UserRole::Operator,
            UserRole::HeadOfAdministration,
            UserRole::Staff,
        ]);
    }
}
