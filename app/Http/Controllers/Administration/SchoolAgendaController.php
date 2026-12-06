<?php

namespace App\Http\Controllers\Administration;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\IncomingLetter;
use App\Models\OutgoingLetter;
use App\Models\SchoolAgenda;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SchoolAgendaController extends Controller
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $canManage = $this->canManage($user);
        $allowedVisibilities = $this->allowedVisibilities($user);
        $categoryFilter = trim((string) $request->query('category', ''));

        $agendas = SchoolAgenda::query()
            ->whereIn('visibility', $allowedVisibilities)
            ->when($categoryFilter !== '', fn ($q) => $q->where('category', $categoryFilter))
            ->with([
                'pic:id,name',
                'incomingLetter:id,agenda_number,subject',
                'outgoingLetter:id,letter_number,subject',
            ])
            ->orderBy('start_at')
            ->get()
            ->map(fn (SchoolAgenda $a): array => [
                'id' => $a->id,
                'title' => $a->title,
                'category' => $a->category,
                'start_at' => $a->start_at->format('Y-m-d\TH:i'),
                'start_display' => $a->start_at->format('d/m/Y H:i'),
                'end_at' => $a->end_at?->format('Y-m-d\TH:i'),
                'end_display' => $a->end_at?->format('d/m/Y H:i'),
                'location' => $a->location,
                'pic_user_id' => $a->pic_user_id,
                'pic_name' => $a->pic->name ?? '—',
                'description' => $a->description,
                'visibility' => $a->visibility,
                'incoming_letter_id' => $a->incoming_letter_id,
                'incoming_letter_label' => $a->incomingLetter
                    ? "{$a->incomingLetter->agenda_number} — {$a->incomingLetter->subject}"
                    : null,
                'outgoing_letter_id' => $a->outgoing_letter_id,
                'outgoing_letter_label' => $a->outgoingLetter
                    ? ($a->outgoingLetter->letter_number ?? 'Draft')." — {$a->outgoingLetter->subject}"
                    : null,
            ]);

        return Inertia::render('administration/agendas/index', [
            'agendas' => $agendas,
            'pics' => $canManage
                ? User::query()
                    ->where('is_active', true)
                    ->where('role', '!=', UserRole::Siswa->value)
                    ->orderBy('name')
                    ->get(['id', 'name'])
                : [],
            'incomingLetters' => $canManage
                ? IncomingLetter::query()->orderByDesc('received_date')->limit(30)->get(['id', 'agenda_number', 'subject'])
                : [],
            'outgoingLetters' => $canManage
                ? OutgoingLetter::query()->orderByDesc('letter_date')->limit(30)->get(['id', 'letter_number', 'subject'])
                : [],
            'categoryFilter' => $categoryFilter,
            'canManage' => $canManage,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $this->canManage($request->user())) {
            abort(403, 'Anda tidak memiliki izin menambah agenda kegiatan.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'in:rapat,akademik,kegiatan_madrasah,libur,eksternal'],
            'start_at' => ['required', 'date'],
            'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
            'location' => ['nullable', 'string', 'max:200'],
            'pic_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'visibility' => ['required', 'in:all,staff_only,leaders_only'],
            'incoming_letter_id' => ['nullable', 'integer', 'exists:incoming_letters,id'],
            'outgoing_letter_id' => ['nullable', 'integer', 'exists:outgoing_letters,id'],
        ], [
            'title.required' => 'Judul agenda wajib diisi.',
            'start_at.required' => 'Waktu mulai kegiatan wajib diisi.',
            'end_at.after_or_equal' => 'Waktu selesai harus sama atau setelah waktu mulai.',
        ]);

        $agenda = SchoolAgenda::query()->create([
            'title' => trim($validated['title']),
            'category' => $validated['category'],
            'start_at' => $validated['start_at'],
            'end_at' => $validated['end_at'] ?? null,
            'location' => $validated['location'] ?? null,
            'pic_user_id' => $validated['pic_user_id'] ?? null,
            'description' => $validated['description'] ?? null,
            'visibility' => $validated['visibility'],
            'incoming_letter_id' => $validated['incoming_letter_id'] ?? null,
            'outgoing_letter_id' => $validated['outgoing_letter_id'] ?? null,
            'created_by' => $request->user()?->id,
        ]);

        $this->audit->record('create', 'administration', $agenda, null, $agenda->only(['title', 'start_at', 'visibility']));

        return back()->with('status', "Agenda \"{$agenda->title}\" berhasil ditambahkan.");
    }

    public function update(Request $request, SchoolAgenda $schoolAgenda): RedirectResponse
    {
        if (! $this->canManage($request->user())) {
            abort(403, 'Anda tidak memiliki izin mengubah agenda kegiatan.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'in:rapat,akademik,kegiatan_madrasah,libur,eksternal'],
            'start_at' => ['required', 'date'],
            'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
            'location' => ['nullable', 'string', 'max:200'],
            'pic_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'visibility' => ['required', 'in:all,staff_only,leaders_only'],
            'incoming_letter_id' => ['nullable', 'integer', 'exists:incoming_letters,id'],
            'outgoing_letter_id' => ['nullable', 'integer', 'exists:outgoing_letters,id'],
        ]);

        $schoolAgenda->update([
            'title' => trim($validated['title']),
            'category' => $validated['category'],
            'start_at' => $validated['start_at'],
            'end_at' => $validated['end_at'] ?? null,
            'location' => $validated['location'] ?? null,
            'pic_user_id' => $validated['pic_user_id'] ?? null,
            'description' => $validated['description'] ?? null,
            'visibility' => $validated['visibility'],
            'incoming_letter_id' => $validated['incoming_letter_id'] ?? null,
            'outgoing_letter_id' => $validated['outgoing_letter_id'] ?? null,
        ]);

        $this->audit->record('update', 'administration', $schoolAgenda, null, $schoolAgenda->only(['title', 'start_at', 'visibility']));

        return back()->with('status', "Agenda \"{$schoolAgenda->title}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, SchoolAgenda $schoolAgenda): RedirectResponse
    {
        if (! $this->canManage($request->user())) {
            abort(403, 'Anda tidak memiliki izin menghapus agenda kegiatan.');
        }

        $title = $schoolAgenda->title;
        $this->audit->record('delete', 'administration', $schoolAgenda, ['title' => $title], null);
        $schoolAgenda->delete();

        return back()->with('status', "Agenda \"{$title}\" telah dihapus.");
    }

    private function canManage(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole([
            UserRole::SuperAdmin,
            UserRole::Headmaster,
            UserRole::Operator,
            UserRole::HeadOfAdministration,
            UserRole::Staff,
        ]);
    }

    /**
     * @return list<string>
     */
    private function allowedVisibilities(?User $user): array
    {
        if ($user === null || $user->hasRole(UserRole::Siswa)) {
            return ['all'];
        }

        if ($this->canManage($user)) {
            return ['all', 'staff_only', 'leaders_only'];
        }

        return ['all', 'staff_only'];
    }
}
