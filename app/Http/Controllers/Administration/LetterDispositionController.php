<?php

namespace App\Http\Controllers\Administration;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LetterDispositionController extends Controller
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $scope = (string) $request->query('scope', $this->canMonitorAll($user) ? 'all' : 'mine');
        if (! $this->canMonitorAll($user)) {
            $scope = 'mine';
        }

        $statusFilter = trim((string) $request->query('status', ''));

        $dispositions = LetterDisposition::query()
            ->when($scope === 'mine', fn ($q) => $q->where('to_user_id', $user?->id))
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->with([
                'incomingLetter:id,agenda_number,letter_number,sender,subject,received_date,file_path',
                'sender:id,name',
                'recipient:id,name',
            ])
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'in_progress' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (LetterDisposition $disp): array => [
                'id' => $disp->id,
                'incoming_letter_id' => $disp->incoming_letter_id,
                'agenda_number' => $disp->incomingLetter->agenda_number,
                'letter_number' => $disp->incomingLetter->letter_number,
                'letter_sender' => $disp->incomingLetter->sender,
                'letter_subject' => $disp->incomingLetter->subject,
                'has_file' => $disp->incomingLetter->file_path !== null,
                'from_name' => $disp->sender->name ?? '—',
                'to_user_id' => $disp->to_user_id,
                'to_name' => $disp->recipient->name,
                'instruction' => $disp->instruction,
                'urgency' => $disp->urgency,
                'due_date' => $disp->due_date?->format('Y-m-d'),
                'status' => $disp->status,
                'completion_note' => $disp->completion_note,
                'completed_at' => $disp->completed_at?->format('Y-m-d H:i'),
                'created_at' => $disp->created_at?->format('Y-m-d H:i'),
                'can_update' => $user !== null && ($disp->to_user_id === $user->id || $this->canMonitorAll($user)),
            ]);

        return Inertia::render('administration/dispositions/index', [
            'dispositions' => $dispositions,
            'scope' => $scope,
            'statusFilter' => $statusFilter,
            'canMonitorAll' => $this->canMonitorAll($user),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(Request $request, IncomingLetter $incomingLetter): RedirectResponse
    {
        $user = $request->user();
        if (! $this->canCreate($user)) {
            abort(403, 'Anda tidak memiliki izin membuat disposisi.');
        }

        $validated = $request->validate([
            'to_user_ids' => ['required', 'array', 'min:1'],
            'to_user_ids.*' => ['integer', 'exists:users,id'],
            'instruction' => ['required', 'string', 'max:2000'],
            'urgency' => ['required', 'in:biasa,penting,segera'],
            'due_date' => ['nullable', 'date'],
        ], [
            'to_user_ids.required' => 'Pilih minimal satu penerima disposisi.',
            'instruction.required' => 'Isi instruksi disposisi wajib diisi.',
        ]);

        $createdCount = 0;
        foreach (array_unique($validated['to_user_ids']) as $recipientId) {
            $disposition = LetterDisposition::query()->create([
                'incoming_letter_id' => $incomingLetter->id,
                'from_user_id' => $user?->id,
                'to_user_id' => (int) $recipientId,
                'instruction' => trim($validated['instruction']),
                'urgency' => $validated['urgency'],
                'due_date' => $validated['due_date'] ?? null,
                'status' => 'pending',
            ]);

            $this->audit->record('create', 'administration', $disposition, null, [
                'incoming_letter_id' => $incomingLetter->id,
                'to_user_id' => $disposition->to_user_id,
                'urgency' => $disposition->urgency,
            ]);

            $createdCount++;
        }

        if ($incomingLetter->status === 'baru') {
            $incomingLetter->update(['status' => 'didisposisikan']);
        }

        return back()->with('status', "Disposisi berhasil dikirim ke {$createdCount} penerima.");
    }

    public function updateStatus(Request $request, LetterDisposition $disposition): RedirectResponse
    {
        $user = $request->user();
        if ($user === null || ($disposition->to_user_id !== $user->id && ! $this->canMonitorAll($user))) {
            abort(403, 'Anda tidak memiliki izin memperbarui disposisi ini.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:pending,in_progress,completed'],
            'completion_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $oldStatus = $disposition->status;

        $disposition->update([
            'status' => $validated['status'],
            'completion_note' => $validated['completion_note'] ?? $disposition->completion_note,
            'completed_at' => $validated['status'] === 'completed' ? now() : null,
        ]);

        $letter = $disposition->incomingLetter;
        $statuses = $letter->dispositions()->pluck('status');
        if ($statuses->isNotEmpty() && $statuses->every(fn (string $s): bool => $s === 'completed')) {
            $letter->update(['status' => 'selesai']);
        } elseif ($statuses->contains('in_progress') || $statuses->contains('completed')) {
            $letter->update(['status' => 'diproses']);
        }

        $this->audit->record('update', 'administration', $disposition, [
            'status' => $oldStatus,
        ], [
            'status' => $disposition->status,
            'completion_note' => $disposition->completion_note,
        ]);

        return back()->with('status', 'Status tindak lanjut disposisi berhasil diperbarui.');
    }

    public function destroy(Request $request, LetterDisposition $disposition): RedirectResponse
    {
        if (! $this->canCreate($request->user())) {
            abort(403, 'Anda tidak memiliki izin menghapus disposisi.');
        }

        $this->audit->record('delete', 'administration', $disposition, [
            'incoming_letter_id' => $disposition->incoming_letter_id,
            'to_user_id' => $disposition->to_user_id,
        ], null);

        $disposition->delete();

        return back()->with('status', 'Disposisi telah dihapus.');
    }

    private function canCreate(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole([
            UserRole::SuperAdmin,
            UserRole::Headmaster,
            UserRole::HeadOfAdministration,
            UserRole::Operator,
        ]);
    }

    private function canMonitorAll(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole([
            UserRole::SuperAdmin,
            UserRole::Headmaster,
            UserRole::HeadOfAdministration,
            UserRole::Operator,
            UserRole::Staff,
        ]);
    }
}
