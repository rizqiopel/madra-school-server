<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\TeacherRequest;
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
        $teachers = Teacher::query()
            ->with('user:id,username,is_active')
            ->orderBy('nama')
            ->get()
            ->map(fn (Teacher $teacher): array => [
                'id' => $teacher->id,
                'nip' => $teacher->nip,
                'nuptk' => $teacher->nuptk,
                'nama' => $teacher->nama,
                'telepon' => $teacher->telepon,
                'status' => $teacher->status,
                'user_id' => $teacher->user_id,
                'username' => $teacher->user?->username,
            ]);

        return Inertia::render('master/teachers/index', [
            'teachers' => $teachers,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(TeacherRequest $request): RedirectResponse
    {
        Teacher::query()->create($request->validated());

        return redirect()
            ->route('master.teachers.index')
            ->with('status', 'Data guru berhasil ditambahkan.');
    }

    public function update(TeacherRequest $request, Teacher $teacher): RedirectResponse
    {
        $validated = $request->validated();
        $teacher->update($validated);

        if ($teacher->user !== null) {
            $teacher->user->update([
                'name' => $validated['nama'],
                'is_active' => $validated['status'] === 'aktif',
            ]);
        }

        return redirect()
            ->route('master.teachers.index')
            ->with('status', 'Data guru berhasil diperbarui.');
    }

    public function destroy(Teacher $teacher): RedirectResponse
    {
        $teacher->delete();

        return redirect()
            ->route('master.teachers.index')
            ->with('status', 'Data guru berhasil dihapus.');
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
}
