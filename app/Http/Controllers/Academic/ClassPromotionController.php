<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\ClassEnrollment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ClassPromotionController extends Controller
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        $periods = AcademicPeriod::query()
            ->orderByDesc('is_active')
            ->orderByDesc('tahun_ajaran')
            ->get(['id', 'tahun_ajaran', 'semester', 'is_active']);

        $activePeriod = AcademicPeriod::active();
        $sourcePeriodId = $request->integer('source_period_id') ?: ($activePeriod->id ?? ($periods->first()->id ?? 0));
        $targetPeriodId = $request->integer('target_period_id') ?: $sourcePeriodId;

        $sourceClasses = SchoolClass::query()
            ->when($sourcePeriodId > 0, fn ($q) => $q->where('academic_period_id', $sourcePeriodId))
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get(['id', 'nama', 'tingkat']);

        $targetClasses = SchoolClass::query()
            ->when($targetPeriodId > 0, fn ($q) => $q->where('academic_period_id', $targetPeriodId))
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get(['id', 'nama', 'tingkat']);

        $sourceClassId = $request->integer('source_class_id') ?: ($sourceClasses->first()->id ?? 0);

        $students = [];
        if ($sourceClassId > 0) {
            $ids = ClassEnrollment::query()->where('class_id', $sourceClassId)->pluck('student_id');
            $students = Student::query()
                ->where('status', 'aktif')
                ->whereIn('id', $ids)
                ->orderBy('nama')
                ->get(['id', 'nama', 'nism', 'nisn', 'jenis_kelamin'])
                ->map(fn (Student $s): array => [
                    'id' => $s->id,
                    'nama' => $s->nama,
                    'identifier' => $s->nism ?: $s->nisn,
                    'jenis_kelamin' => $s->jenis_kelamin,
                ])
                ->all();
        }

        return Inertia::render('academic/promotions/index', [
            'periods' => $periods,
            'sourcePeriodId' => $sourcePeriodId ?: null,
            'targetPeriodId' => $targetPeriodId ?: null,
            'sourceClasses' => $sourceClasses,
            'targetClasses' => $targetClasses,
            'sourceClassId' => $sourceClassId ?: null,
            'students' => $students,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function promote(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user === null || ! $user->hasAnyRole([UserRole::SuperAdmin, UserRole::Operator, UserRole::HeadOfAdministration])) {
            abort(403, 'Anda tidak memiliki izin memproses kenaikan kelas massal.');
        }

        $validated = $request->validate([
            'target_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'target_class_id' => ['required', 'integer', 'exists:classes,id'],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:students,id'],
        ], [
            'student_ids.required' => 'Pilih minimal satu siswa untuk dinaikkan kelas.',
        ]);

        $targetPeriodId = (int) $validated['target_period_id'];
        $targetClassId = (int) $validated['target_class_id'];

        $promoted = 0;
        $skipped = 0;

        DB::transaction(function () use ($validated, $targetPeriodId, $targetClassId, &$promoted, &$skipped): void {
            foreach (array_unique($validated['student_ids']) as $sid) {
                $exists = ClassEnrollment::query()
                    ->where('student_id', (int) $sid)
                    ->where('academic_period_id', $targetPeriodId)
                    ->exists();

                if ($exists) {
                    $skipped++;

                    continue;
                }

                ClassEnrollment::query()->create([
                    'student_id' => (int) $sid,
                    'class_id' => $targetClassId,
                    'academic_period_id' => $targetPeriodId,
                ]);
                $promoted++;
            }
        });

        $this->audit->record('create', 'academic', null, null, [
            'action' => 'bulk_promotion',
            'target_period_id' => $targetPeriodId,
            'target_class_id' => $targetClassId,
            'promoted' => $promoted,
            'skipped' => $skipped,
        ]);

        return back()->with('status', "Berhasil memindahkan {$promoted} siswa ke kelas tujuan (dilewati karena sudah terdaftar: {$skipped}).");
    }
}
