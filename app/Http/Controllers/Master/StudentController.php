<?php

namespace App\Http\Controllers\Master;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StudentRequest;
use App\Models\AcademicPeriod;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\AccountProvisioningService;
use App\Services\NismGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    public function __construct(
        private readonly AccountProvisioningService $provisioning,
        private readonly NismGeneratorService $nismGenerator,
    ) {}

    public function index(Request $request): Response
    {
        $statusFilter = $request->string('status')->toString();

        $students = Student::query()
            ->when($statusFilter !== '' && $statusFilter !== 'semua', fn ($q) => $q->where('status', $statusFilter))
            ->with('user:id,username,is_active')
            ->orderBy('nama')
            ->get()
            ->map(fn (Student $student): array => [
                'id' => $student->id,
                'nisn' => $student->nisn,
                'nism' => $student->nism,
                'nik' => $this->canViewNik($request) ? $student->nik : null,
                'nama' => $student->nama,
                'jenis_kelamin' => $student->jenis_kelamin,
                'tempat_lahir' => $student->tempat_lahir,
                'tanggal_lahir' => $student->tanggal_lahir?->format('Y-m-d'),
                'umur_tahun' => $student->ageYears(),
                'umur_label' => $student->ageLabel(),
                'agama' => $student->agama,
                'alamat' => $student->alamat,
                'telepon' => $student->telepon,
                'tanggal_masuk' => $student->tanggal_masuk?->format('Y-m-d'),
                'status_masuk' => $student->status_masuk,
                'status' => $student->status,
                'tanggal_keluar' => $student->tanggal_keluar?->format('Y-m-d'),
                'keterangan_keluar' => $student->keterangan_keluar,
                'user_id' => $student->user_id,
                'username' => $student->user?->username,
            ]);

        $activePeriodId = AcademicPeriod::query()->where('is_active', true)->value('id');
        $classes = SchoolClass::query()
            ->when($activePeriodId !== null, fn ($q) => $q->where('academic_period_id', $activePeriodId))
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get(['id', 'nama', 'tingkat']);

        return Inertia::render('master/students/index', [
            'students' => $students,
            'classes' => $classes,
            'statusFilter' => $statusFilter !== '' ? $statusFilter : 'semua',
            'hasValidNsm' => $this->nismGenerator->hasValidNsm(),
            'canViewNik' => $this->canViewNik($request),
            'status' => $request->session()->get('status'),
            'error' => $request->session()->get('error'),
        ]);
    }

    public function show(Request $request, Student $student): Response
    {
        $student->load([
            'user:id,username,is_active',
            'guardians',
            'enrollments.schoolClass:id,nama,tingkat,jurusan,wali_kelas_id',
            'enrollments.schoolClass.waliKelas:id,nama',
            'enrollments.academicPeriod:id,tahun_ajaran,semester,is_active',
        ]);

        $sortedEnrollments = $student->enrollments
            ->sortByDesc(fn ($e): array => [
                $e->academicPeriod?->is_active ? 1 : 0,
                (int) $e->academic_period_id,
                (int) $e->id,
            ])
            ->values();

        $mappedEnrollments = $sortedEnrollments->map(fn ($e): array => [
            'id' => $e->id,
            'period' => $e->academicPeriod
                ? "{$e->academicPeriod->tahun_ajaran} ({$e->academicPeriod->semester})"
                : '—',
            'class_name' => $e->schoolClass->nama ?? '—',
            'tingkat' => $e->schoolClass->tingkat ?? '—',
            'jurusan' => $e->schoolClass?->jurusan,
            'wali_kelas' => $e->schoolClass?->waliKelas?->nama,
            'is_active_period' => (bool) ($e->academicPeriod->is_active ?? false),
        ]);

        $activeEnrollment = $mappedEnrollments->firstWhere('is_active_period', true)
            ?? $mappedEnrollments->first();

        return Inertia::render('master/students/show', [
            'student' => [
                'id' => $student->id,
                'nisn' => $student->nisn,
                'nism' => $student->nism,
                'nik' => $this->canViewNik($request) ? $student->nik : null,
                'nama' => $student->nama,
                'jenis_kelamin' => $student->jenis_kelamin,
                'tempat_lahir' => $student->tempat_lahir,
                'tanggal_lahir' => $student->tanggal_lahir?->format('Y-m-d'),
                'umur_tahun' => $student->ageYears(),
                'umur_label' => $student->ageLabel(),
                'agama' => $student->agama,
                'alamat' => $student->alamat,
                'telepon' => $student->telepon,
                'tanggal_masuk' => $student->tanggal_masuk?->format('Y-m-d'),
                'status_masuk' => $student->status_masuk,
                'status' => $student->status,
                'tanggal_keluar' => $student->tanggal_keluar?->format('Y-m-d'),
                'keterangan_keluar' => $student->keterangan_keluar,
                'username' => $student->user?->username,
            ],
            'activeEnrollment' => $activeEnrollment,
            'guardians' => $student->guardians->map(fn (Guardian $g): array => [
                'id' => $g->id,
                'full_name' => $g->full_name,
                'nik' => $this->canViewNik($request) ? $g->nik : null,
                'phone' => $g->phone,
                'occupation' => $g->occupation,
                'address' => $g->address,
                'relationship' => (string) ($g->pivot->relationship ?? 'Wali'),
                'is_primary' => (bool) ($g->pivot->is_primary ?? false),
            ])->values(),
            'enrollments' => $mappedEnrollments,
            'hasValidNsm' => $this->nismGenerator->hasValidNsm(),
            'canViewNik' => $this->canViewNik($request),
            'status' => $request->session()->get('status'),
            'error' => $request->session()->get('error'),
        ]);
    }

    public function store(StudentRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $autoGenerateNism = (bool) ($validated['auto_generate_nism'] ?? false);
        unset($validated['auto_generate_nism']);

        $student = Student::query()->create($validated);

        if ($autoGenerateNism && empty($student->nism) && $this->nismGenerator->hasValidNsm()) {
            $this->nismGenerator->generateForStudent($student);
        }

        return redirect()
            ->route('master.students.index')
            ->with('status', 'Data siswa berhasil ditambahkan.');
    }

    public function update(StudentRequest $request, Student $student): RedirectResponse
    {
        $validated = $request->validated();
        unset($validated['auto_generate_nism']);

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
            ->with('status', 'Data siswa berhasil diarsipkan (soft delete).');
    }

    public function generateNism(Student $student): RedirectResponse
    {
        try {
            $nism = $this->nismGenerator->generateForStudent($student);

            return back()->with('status', "NISM berhasil diterbitkan untuk {$student->nama}: {$nism}");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function generateAllNism(): RedirectResponse
    {
        try {
            $count = $this->nismGenerator->generateBulk();

            return redirect()
                ->route('master.students.index')
                ->with('status', $count > 0
                    ? "{$count} NISM (18 digit) berhasil diterbitkan secara otomatis."
                    : 'Semua siswa aktif sudah memiliki NISM.');
        } catch (\Throwable $e) {
            return redirect()
                ->route('master.students.index')
                ->with('error', $e->getMessage());
        }
    }

    public function storeGuardian(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:180'],
            'relationship' => ['required', 'in:Ayah,Ibu,Wali'],
            'nik' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:32'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_primary' => ['sometimes', 'boolean'],
        ], [
            'full_name.required' => 'Nama orang tua/wali wajib diisi.',
        ]);

        DB::transaction(function () use ($student, $validated): void {
            $guardian = Guardian::query()->create([
                'full_name' => $validated['full_name'],
                'nik' => $validated['nik'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'occupation' => $validated['occupation'] ?? null,
                'address' => $validated['address'] ?? null,
            ]);

            $student->guardians()->attach($guardian->id, [
                'relationship' => $validated['relationship'],
                'is_primary' => (bool) ($validated['is_primary'] ?? false),
            ]);
        });

        return redirect()
            ->route('master.students.show', $student)
            ->with('status', 'Data orang tua/wali berhasil ditambahkan.');
    }

    public function destroyGuardian(Student $student, Guardian $guardian): RedirectResponse
    {
        $student->guardians()->detach($guardian->id);

        if (! $guardian->students()->exists()) {
            $guardian->delete();
        }

        return redirect()
            ->route('master.students.show', $student)
            ->with('status', 'Data orang tua/wali berhasil dihapus.');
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

    public function bulkGraduate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'tanggal_keluar' => ['required', 'date'],
            'keterangan_keluar' => ['nullable', 'string', 'max:255'],
        ], [
            'class_id.required' => 'Pilih rombel yang akan diluluskan.',
            'tanggal_keluar.required' => 'Tanggal kelulusan wajib diisi.',
        ]);

        $schoolClass = SchoolClass::query()->findOrFail((int) $validated['class_id']);
        $studentIds = $schoolClass->enrollments()->pluck('student_id');

        $count = 0;
        DB::transaction(function () use ($studentIds, $validated, &$count): void {
            $students = Student::query()
                ->with('user')
                ->whereIn('id', $studentIds)
                ->where('status', 'aktif')
                ->get();

            foreach ($students as $student) {
                $student->update([
                    'status' => 'lulus',
                    'tanggal_keluar' => $validated['tanggal_keluar'],
                    'keterangan_keluar' => $validated['keterangan_keluar'] ?? 'Lulus madrasah',
                ]);

                if ($student->user !== null) {
                    $student->user->update(['is_active' => false]);
                }

                $count++;
            }
        });

        return redirect()
            ->route('master.students.index')
            ->with('status', $count > 0
                ? "{$count} siswa dari {$schoolClass->nama} berhasil diluluskan."
                : "Tidak ada siswa berstatus aktif di {$schoolClass->nama}.");
    }

    protected function canViewNik(Request $request): bool
    {
        $user = $request->user();

        return $user !== null && $user->hasAnyRole([
            UserRole::SuperAdmin,
            UserRole::Operator,
            UserRole::HeadOfAdministration,
        ]);
    }
}
