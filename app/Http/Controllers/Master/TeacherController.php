<?php

namespace App\Http\Controllers\Master;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\TeacherRequest;
use App\Models\AcademicPeriod;
use App\Models\EmployeeAssignment;
use App\Models\Teacher;
use App\Services\AccountProvisioningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeacherController extends Controller
{
    public function __construct(
        private readonly AccountProvisioningService $provisioning,
    ) {}

    public function index(Request $request): Response
    {
        $statusFilter = $request->string('status')->toString();

        $teachers = Teacher::query()
            ->when($statusFilter !== '' && $statusFilter !== 'semua', fn ($q) => $q->where('status', $statusFilter))
            ->with('user:id,username,is_active')
            ->orderBy('nama')
            ->get()
            ->map(fn (Teacher $teacher): array => [
                'id' => $teacher->id,
                'nip' => $teacher->nip,
                'nuptk' => $teacher->nuptk,
                'nik' => $this->canViewNik($request) ? $teacher->nik : null,
                'nama' => $teacher->nama,
                'jenis_kelamin' => $teacher->jenis_kelamin,
                'tempat_lahir' => $teacher->tempat_lahir,
                'tanggal_lahir' => $teacher->tanggal_lahir?->format('Y-m-d'),
                'umur_tahun' => $teacher->ageYears(),
                'umur_label' => $teacher->ageLabel(),
                'tanggal_mulai_tugas' => $teacher->tanggal_mulai_tugas?->format('Y-m-d'),
                'masa_tugas_label' => $teacher->serviceDurationLabel(),
                'telepon' => $teacher->telepon,
                'email' => $teacher->email,
                'jenis_kepegawaian' => $teacher->jenis_kepegawaian,
                'kategori_gtk' => $teacher->kategori_gtk ?? 'guru',
                'jabatan' => $teacher->jabatan,
                'pendidikan' => $teacher->pendidikan,
                'alamat' => $teacher->alamat,
                'status' => $teacher->status,
                'tanggal_keluar' => $teacher->tanggal_keluar?->format('Y-m-d'),
                'keterangan_keluar' => $teacher->keterangan_keluar,
                'user_id' => $teacher->user_id,
                'username' => $teacher->user?->username,
            ]);

        return Inertia::render('master/teachers/index', [
            'teachers' => $teachers,
            'statusFilter' => $statusFilter !== '' ? $statusFilter : 'semua',
            'canViewNik' => $this->canViewNik($request),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function show(Request $request, Teacher $teacher): Response
    {
        $teacher->load([
            'user:id,username,is_active',
            'assignments.academicPeriod:id,tahun_ajaran,semester',
        ]);

        $periods = AcademicPeriod::query()
            ->orderByDesc('is_active')
            ->orderByDesc('tahun_ajaran')
            ->get(['id', 'tahun_ajaran', 'semester']);

        return Inertia::render('master/teachers/show', [
            'teacher' => [
                'id' => $teacher->id,
                'nip' => $teacher->nip,
                'nuptk' => $teacher->nuptk,
                'nik' => $this->canViewNik($request) ? $teacher->nik : null,
                'nama' => $teacher->nama,
                'jenis_kelamin' => $teacher->jenis_kelamin,
                'tempat_lahir' => $teacher->tempat_lahir,
                'tanggal_lahir' => $teacher->tanggal_lahir?->format('Y-m-d'),
                'umur_label' => $teacher->ageLabel(),
                'tanggal_mulai_tugas' => $teacher->tanggal_mulai_tugas?->format('Y-m-d'),
                'masa_tugas_label' => $teacher->serviceDurationLabel(),
                'telepon' => $teacher->telepon,
                'email' => $teacher->email,
                'jenis_kepegawaian' => $teacher->jenis_kepegawaian,
                'kategori_gtk' => $teacher->kategori_gtk ?? 'guru',
                'jabatan' => $teacher->jabatan,
                'pendidikan' => $teacher->pendidikan,
                'alamat' => $teacher->alamat,
                'status' => $teacher->status,
                'tanggal_keluar' => $teacher->tanggal_keluar?->format('Y-m-d'),
                'keterangan_keluar' => $teacher->keterangan_keluar,
                'username' => $teacher->user?->username,
            ],
            'canViewNik' => $this->canViewNik($request),
            'assignments' => $teacher->assignments
                ->sortByDesc('start_date')
                ->values()
                ->map(fn (EmployeeAssignment $a): array => [
                    'id' => $a->id,
                    'position' => $a->position,
                    'assignment_type' => $a->assignment_type,
                    'start_date' => $a->start_date->format('Y-m-d'),
                    'end_date' => $a->end_date?->format('Y-m-d'),
                    'period_label' => $a->academicPeriod
                        ? "{$a->academicPeriod->tahun_ajaran} ({$a->academicPeriod->semester})"
                        : '—',
                ]),
            'periods' => $periods,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(TeacherRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        if (! $this->canViewNik($request)) {
            unset($validated['nik']);
        }

        Teacher::query()->create($validated);

        return redirect()
            ->route('master.teachers.index')
            ->with('status', 'Data guru/pegawai berhasil ditambahkan.');
    }

    public function update(TeacherRequest $request, Teacher $teacher): RedirectResponse
    {
        $validated = $request->validated();
        if (! $this->canViewNik($request)) {
            unset($validated['nik']);
        }

        $teacher->update($validated);

        if ($teacher->user !== null) {
            $teacher->user->update([
                'name' => $validated['nama'],
                'is_active' => $validated['status'] === 'aktif',
            ]);
        }

        return redirect()
            ->route('master.teachers.index')
            ->with('status', 'Data guru/pegawai berhasil diperbarui.');
    }

    public function destroy(Teacher $teacher): RedirectResponse
    {
        $teacher->delete();

        return redirect()
            ->route('master.teachers.index')
            ->with('status', 'Data guru/pegawai berhasil diarsipkan (soft delete).');
    }

    public function storeAssignment(Request $request, Teacher $teacher): RedirectResponse
    {
        $validated = $request->validate([
            'position' => ['required', 'string', 'max:120'],
            'assignment_type' => ['required', 'in:Struktural,Fungsional'],
            'academic_period_id' => ['nullable', 'integer', 'exists:academic_periods,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ], [
            'position.required' => 'Jabatan/penugasan wajib diisi.',
            'start_date.required' => 'Tanggal mulai penugasan wajib diisi.',
        ]);

        $teacher->assignments()->create($validated);

        return redirect()
            ->route('master.teachers.show', $teacher)
            ->with('status', 'Riwayat penugasan berhasil ditambahkan.');
    }

    public function destroyAssignment(Teacher $teacher, EmployeeAssignment $assignment): RedirectResponse
    {
        if ($assignment->teacher_id !== $teacher->id) {
            abort(404);
        }

        $assignment->delete();

        return redirect()
            ->route('master.teachers.show', $teacher)
            ->with('status', 'Riwayat penugasan berhasil dihapus.');
    }

    public function generateAccount(Teacher $teacher): RedirectResponse
    {
        $result = $this->provisioning->provisionTeacher($teacher);

        $message = $result['password'] !== ''
            ? "Akun guru dibuat: username [{$result['user']->username}], kata sandi awal [{$result['password']}]."
            : "Guru ini sudah memiliki akun [{$result['user']->username}].";

        return redirect()
            ->route('master.teachers.index')
            ->with('status', $message);
    }

    public function generateAllAccounts(): RedirectResponse
    {
        $count = $this->provisioning->provisionTeachersBulk();

        return redirect()
            ->route('master.teachers.index')
            ->with('status', $count > 0
                ? "{$count} akun guru berhasil dibuat (kata sandi awal: ".AccountProvisioningService::DEFAULT_TEACHER_PASSWORD.').'
                : 'Semua guru aktif sudah memiliki akun login.');
    }

    public function resetPassword(Request $request, Teacher $teacher): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8'],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        if ($teacher->user === null) {
            $this->provisioning->provisionTeacher($teacher, $validated['password']);
        } else {
            $this->provisioning->resetPassword($teacher->user, $validated['password']);
        }

        return redirect()
            ->route('master.teachers.index')
            ->with('status', "Kata sandi untuk {$teacher->nama} berhasil diperbarui.");
    }

    protected function canViewNik(Request $request): bool
    {
        return $request->user()?->hasAnyRole([
            UserRole::SuperAdmin,
            UserRole::Operator,
            UserRole::HeadOfAdministration,
        ]) ?? false;
    }
}
