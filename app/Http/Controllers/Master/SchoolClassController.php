<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\SchoolClassRequest;
use App\Models\AcademicPeriod;
use App\Models\ClassEnrollment;
use App\Models\SchoolClass;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SchoolClassController extends Controller
{
    public function index(Request $request): Response
    {
        $periods = AcademicPeriod::query()
            ->orderByDesc('is_active')
            ->orderByDesc('tahun_ajaran')
            ->get(['id', 'tahun_ajaran', 'semester', 'is_active']);

        $selectedPeriodId = $request->integer('academic_period_id')
            ?: ($periods->firstWhere('is_active', true)?->id ?? $periods->first()?->id);

        $classes = SchoolClass::query()
            ->when($selectedPeriodId, fn ($q) => $q->where('academic_period_id', $selectedPeriodId))
            ->with(['waliKelas:id,nama', 'academicPeriod:id,tahun_ajaran,semester'])
            ->withCount('enrollments')
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get()
            ->map(fn (SchoolClass $item): array => [
                'id' => $item->id,
                'academic_period_id' => $item->academic_period_id,
                'period_label' => $item->academicPeriod
                    ? "{$item->academicPeriod->tahun_ajaran} ({$item->academicPeriod->semester})"
                    : '—',
                'nama' => $item->nama,
                'tingkat' => $item->tingkat,
                'jurusan' => $item->jurusan,
                'wali_kelas_id' => $item->wali_kelas_id,
                'wali_kelas_nama' => $item->waliKelas?->nama,
                'enrollments_count' => $item->enrollments_count,
            ]);

        $teachers = Teacher::query()
            ->where('status', 'aktif')
            ->orderBy('nama')
            ->get(['id', 'nama']);

        $jenjang = SchoolProfile::current()?->jenjang ?? 'MTs';
        $tingkatOptions = match ($jenjang) {
            'RA' => ['Kelompok A', 'Kelompok B'],
            'MI' => ['Kelas 1', 'Kelas 2', 'Kelas 3', 'Kelas 4', 'Kelas 5', 'Kelas 6'],
            'MTs' => ['Kelas 7', 'Kelas 8', 'Kelas 9'],
            'MA', 'MAK' => ['Kelas 10', 'Kelas 11', 'Kelas 12'],
            default => ['Kelas 7', 'Kelas 8', 'Kelas 9'],
        };

        return Inertia::render('master/classes/index', [
            'classes' => $classes,
            'periods' => $periods,
            'selectedPeriodId' => $selectedPeriodId,
            'teachers' => $teachers,
            'jenjang' => $jenjang,
            'tingkatOptions' => $tingkatOptions,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(SchoolClassRequest $request): RedirectResponse
    {
        $class = SchoolClass::query()->create($request->validated());

        return redirect()
            ->route('master.classes.index', ['academic_period_id' => $class->academic_period_id])
            ->with('status', "Kelas {$class->nama} berhasil ditambahkan.");
    }

    public function update(SchoolClassRequest $request, SchoolClass $schoolClass): RedirectResponse
    {
        $schoolClass->update($request->validated());

        return redirect()
            ->route('master.classes.index', ['academic_period_id' => $schoolClass->academic_period_id])
            ->with('status', "Kelas {$schoolClass->nama} berhasil diperbarui.");
    }

    public function destroy(SchoolClass $schoolClass): RedirectResponse
    {
        $periodId = $schoolClass->academic_period_id;
        $schoolClass->delete();

        return redirect()
            ->route('master.classes.index', ['academic_period_id' => $periodId])
            ->with('status', 'Kelas berhasil dihapus.');
    }

    public function enrollments(Request $request, SchoolClass $schoolClass): Response
    {
        $schoolClass->load(['academicPeriod:id,tahun_ajaran,semester', 'waliKelas:id,nama']);

        $enrolled = ClassEnrollment::query()
            ->where('class_id', $schoolClass->id)
            ->with('student:id,nisn,nism,nama,jenis_kelamin,status')
            ->get()
            ->sortBy(fn (ClassEnrollment $e): string => $e->student?->nama ?? '')
            ->values()
            ->map(fn (ClassEnrollment $enrollment): array => [
                'id' => $enrollment->id,
                'student_id' => $enrollment->student_id,
                'nisn' => $enrollment->student?->nisn ?? '',
                'nism' => $enrollment->student?->nism,
                'nama' => $enrollment->student?->nama ?? '',
                'jenis_kelamin' => $enrollment->student?->jenis_kelamin ?? 'L',
            ]);

        $enrolledStudentIdsInPeriod = ClassEnrollment::query()
            ->where('academic_period_id', $schoolClass->academic_period_id)
            ->pluck('student_id');

        $availableStudents = Student::query()
            ->where('status', 'aktif')
            ->whereNotIn('id', $enrolledStudentIdsInPeriod)
            ->orderBy('nama')
            ->get(['id', 'nisn', 'nama', 'jenis_kelamin']);

        return Inertia::render('master/classes/enrollments', [
            'schoolClass' => [
                'id' => $schoolClass->id,
                'nama' => $schoolClass->nama,
                'tingkat' => $schoolClass->tingkat,
                'jurusan' => $schoolClass->jurusan,
                'period_label' => $schoolClass->academicPeriod
                    ? "{$schoolClass->academicPeriod->tahun_ajaran} ({$schoolClass->academicPeriod->semester})"
                    : '—',
                'wali_kelas_nama' => $schoolClass->waliKelas?->nama,
            ],
            'enrolled' => $enrolled,
            'availableStudents' => $availableStudents,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function storeEnrollments(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        $validated = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:students,id'],
        ], [
            'student_ids.required' => 'Pilih minimal satu siswa untuk dimasukkan ke kelas.',
        ]);

        $inserted = 0;

        DB::transaction(function () use ($schoolClass, $validated, &$inserted): void {
            foreach ($validated['student_ids'] as $studentId) {
                $existsInPeriod = ClassEnrollment::query()
                    ->where('student_id', $studentId)
                    ->where('academic_period_id', $schoolClass->academic_period_id)
                    ->exists();

                if ($existsInPeriod) {
                    continue;
                }

                ClassEnrollment::query()->create([
                    'student_id' => $studentId,
                    'class_id' => $schoolClass->id,
                    'academic_period_id' => $schoolClass->academic_period_id,
                ]);
                $inserted++;
            }
        });

        return redirect()
            ->route('master.classes.enrollments', $schoolClass)
            ->with('status', "{$inserted} siswa berhasil ditempatkan ke kelas {$schoolClass->nama}.");
    }

    public function destroyEnrollment(SchoolClass $schoolClass, ClassEnrollment $enrollment): RedirectResponse
    {
        if ($enrollment->class_id !== $schoolClass->id) {
            abort(404);
        }

        $enrollment->delete();

        return redirect()
            ->route('master.classes.enrollments', $schoolClass)
            ->with('status', 'Siswa berhasil dikeluarkan dari kelas.');
    }
}
