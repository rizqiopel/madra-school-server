<?php

namespace App\Http\Controllers\Hr;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\EmployeeLeave;
use App\Models\Teacher;
use App\Models\User;
use App\Services\AuditService;
use App\Services\EmployeeLeaveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EmployeeLeaveController extends Controller
{
    public function __construct(
        private readonly EmployeeLeaveService $leaveService,
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $canApprove = $this->canApprove($user);
        $statusFilter = trim((string) $request->query('status', ''));

        $myTeacherId = $user !== null ? Teacher::query()->where('user_id', $user->id)->value('id') : null;

        $leaves = EmployeeLeave::query()
            ->when(! $canApprove, function ($q) use ($user, $myTeacherId): void {
                $q->where(function ($inner) use ($user, $myTeacherId): void {
                    $inner->where('user_id', $user?->id);
                    if (is_numeric($myTeacherId)) {
                        $inner->orWhere('teacher_id', (int) $myTeacherId);
                    }
                });
            })
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->with(['teacher:id,nama,nip,jabatan', 'reviewer:id,name'])
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
            ->orderByDesc('start_date')
            ->get()
            ->map(fn (EmployeeLeave $l): array => [
                'id' => $l->id,
                'teacher_name' => $l->teacher->nama,
                'teacher_jabatan' => $l->teacher->jabatan ?: 'Guru / Tendik',
                'type' => $l->type,
                'start_date' => $l->start_date->format('Y-m-d'),
                'end_date' => $l->end_date->format('Y-m-d'),
                'days_count' => $l->days_count,
                'reason' => $l->reason,
                'has_attachment' => $l->attachment_path !== null,
                'attachment_name' => $l->attachment_name,
                'status' => $l->status,
                'reviewer_name' => $l->reviewer->name ?? null,
                'review_note' => $l->review_note,
            ]);

        return Inertia::render('hr/leaves/index', [
            'leaves' => $leaves,
            'teachers' => $canApprove
                ? Teacher::query()->where('status', 'aktif')->orderBy('nama')->get(['id', 'nama'])
                : [],
            'myTeacherId' => is_numeric($myTeacherId) ? (int) $myTeacherId : null,
            'canApprove' => $canApprove,
            'statusFilter' => $statusFilter,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user === null || $user->hasRole(UserRole::Siswa)) {
            abort(403);
        }

        $canApprove = $this->canApprove($user);

        $validated = $request->validate([
            'teacher_id' => [$canApprove ? 'nullable' : 'prohibited', 'integer', 'exists:teachers,id'],
            'type' => ['required', 'in:sakit,izin,cuti_tahunan,cuti_melahirkan,dinas_luar'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg,webp', 'max:5120'],
        ], [
            'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ]);

        $teacherId = $canApprove && isset($validated['teacher_id'])
            ? (int) $validated['teacher_id']
            : Teacher::query()->where('user_id', $user->id)->value('id');

        if (! is_numeric($teacherId)) {
            return back()->withErrors(['teacher_id' => 'Akun Anda belum tertaut dengan data GTK. Pilih GTK atau hubungi Operator.']);
        }

        $start = Carbon::parse($validated['start_date']);
        $end = Carbon::parse($validated['end_date']);
        $days = max(1, (int) $start->diffInDays($end) + 1);

        $attachmentPath = null;
        $attachmentName = null;
        $uploaded = $request->file('attachment');
        if ($uploaded !== null) {
            $dir = storage_path('app/private/uploads/leaves');
            File::ensureDirectoryExists($dir);
            $attachmentName = $uploaded->getClientOriginalName();
            $stored = now()->format('Ymd_His').'_'.uniqid().'.'.$uploaded->getClientOriginalExtension();
            $uploaded->move($dir, $stored);
            $attachmentPath = 'uploads/leaves/'.$stored;
        }

        $leave = EmployeeLeave::query()->create([
            'teacher_id' => (int) $teacherId,
            'user_id' => $user->id,
            'type' => $validated['type'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'days_count' => $days,
            'reason' => trim($validated['reason']),
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
            'status' => 'pending',
        ]);

        $this->audit->record('create', 'hr', $leave, null, $leave->only(['teacher_id', 'type', 'start_date', 'end_date']));

        return back()->with('status', 'Pengajuan cuti/izin berhasil dikirim untuk ditinjau.');
    }

    public function approve(Request $request, EmployeeLeave $leave): RedirectResponse
    {
        $user = $request->user();
        if ($user === null || ! $this->canApprove($user)) {
            abort(403, 'Anda tidak memiliki izin menyetujui cuti/izin GTK.');
        }

        $note = trim((string) $request->input('review_note', ''));
        $this->leaveService->approveAndSyncAttendance($leave, $user, $note !== '' ? $note : null);

        $this->audit->record('update', 'hr', $leave, ['status' => 'pending'], ['status' => 'approved']);

        return back()->with('status', 'Cuti/izin disetujui dan otomatis disinkronkan ke presensi GTK.');
    }

    public function reject(Request $request, EmployeeLeave $leave): RedirectResponse
    {
        $user = $request->user();
        if ($user === null || ! $this->canApprove($user)) {
            abort(403, 'Anda tidak memiliki izin menolak cuti/izin GTK.');
        }

        $validated = $request->validate([
            'review_note' => ['required', 'string', 'max:500'],
        ]);

        $leave->update([
            'status' => 'rejected',
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
            'review_note' => trim($validated['review_note']),
        ]);

        $this->audit->record('update', 'hr', $leave, ['status' => 'pending'], ['status' => 'rejected']);

        return back()->with('status', 'Pengajuan cuti/izin telah ditolak.');
    }

    public function downloadAttachment(Request $request, EmployeeLeave $leave): BinaryFileResponse
    {
        $user = $request->user();
        if (! $this->canApprove($user) && $leave->user_id !== $user?->id) {
            abort(403);
        }

        if ($leave->attachment_path === null) {
            abort(404);
        }

        $fullPath = storage_path('app/private/'.$leave->attachment_path);
        if (! is_file($fullPath)) {
            abort(404);
        }

        return response()->download($fullPath, $leave->attachment_name ?? basename($fullPath));
    }

    private function canApprove(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole([
            UserRole::SuperAdmin,
            UserRole::Headmaster,
            UserRole::HeadOfAdministration,
            UserRole::Operator,
        ]);
    }
}
