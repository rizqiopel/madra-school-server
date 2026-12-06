<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StudentRequest;
use App\Models\Student;
use App\Services\AccountProvisioningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    public function __construct(
        private readonly AccountProvisioningService $provisioning,
    ) {}

    public function index(Request $request): Response
    {
        $students = Student::query()
            ->with('user:id,username,is_active')
            ->orderBy('nama')
            ->get()
            ->map(fn (Student $student): array => [
                'id' => $student->id,
                'nisn' => $student->nisn,
                'nis' => $student->nis,
                'nama' => $student->nama,
                'jenis_kelamin' => $student->jenis_kelamin,
                'status' => $student->status,
                'user_id' => $student->user_id,
                'username' => $student->user?->username,
            ]);

        return Inertia::render('master/students/index', [
            'students' => $students,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(StudentRequest $request): RedirectResponse
    {
        Student::query()->create($request->validated());

        return redirect()
            ->route('master.students.index')
            ->with('status', 'Data siswa berhasil ditambahkan.');
    }

    public function update(StudentRequest $request, Student $student): RedirectResponse
    {
        $validated = $request->validated();
        $student->update($validated);

        if ($student->user !== null) {
            $student->user->update([
                'name' => $validated['nama'],
                'is_active' => $validated['status'] === 'aktif',
            ]);
        }

        return redirect()
            ->route('master.students.index')
            ->with('status', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        $student->delete();

        return redirect()
            ->route('master.students.index')
            ->with('status', 'Data siswa berhasil dihapus.');
    }

    public function generateAccount(Student $student): RedirectResponse
    {
        $result = $this->provisioning->provisionStudent($student);

        $message = $result['password'] !== ''
            ? "Akun siswa dibuat: username [{$result['user']->username}], kata sandi awal [{$result['password']}]."
            : "Siswa ini sudah memiliki akun [{$result['user']->username}].";

        return redirect()
            ->route('master.students.index')
            ->with('status', $message);
    }

    public function generateAllAccounts(): RedirectResponse
    {
        $count = $this->provisioning->provisionStudentsBulk();

        return redirect()
            ->route('master.students.index')
            ->with('status', $count > 0
                ? "{$count} akun siswa berhasil dibuat (username & kata sandi awal = NISN masing-masing)."
                : 'Semua siswa aktif sudah memiliki akun login.');
    }

    public function resetPassword(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8'],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        if ($student->user === null) {
            $this->provisioning->provisionStudent($student, $validated['password']);
        } else {
            $this->provisioning->resetPassword($student->user, $validated['password']);
        }

        return redirect()
            ->route('master.students.index')
            ->with('status', "Kata sandi untuk {$student->nama} berhasil diperbarui.");
    }
}
