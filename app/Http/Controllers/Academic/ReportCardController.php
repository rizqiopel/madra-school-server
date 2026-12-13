<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\ClassEnrollment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentGrade;
use App\Models\StudentReportNote;
use App\Models\User;
use App\Services\GradingAndReportService;
use App\Services\LetterheadService;
use App\Services\LetterTemplateService;
use App\Services\TeacherScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ReportCardController extends Controller
{
    public function __construct(
        private readonly GradingAndReportService $gradingService,
        private readonly LetterheadService $letterhead,
        private readonly LetterTemplateService $templateService,
        private readonly TeacherScopeService $scope,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $isStudent = $user !== null && $user->hasRole(UserRole::Siswa);
        $canManage = $this->canManage($user);
        $activePeriod = AcademicPeriod::active();
        $periodId = $request->integer('period_id') ?: ($activePeriod->id ?? 0);

        $periods = AcademicPeriod::query()
            ->orderByDesc('is_active')
            ->orderByDesc('tahun_ajaran')
            ->get(['id', 'tahun_ajaran', 'semester', 'is_active']);

        if ($isStudent) {
            $student = Student::query()->where('user_id', $user->id)->first();
            $myGrades = $student !== null && $periodId > 0
                ? StudentGrade::query()
                    ->where('academic_period_id', $periodId)
                    ->where('student_id', $student->id)
                    ->with('subject:id,kode,nama,kkm')
                    ->get()
                    ->map(fn (StudentGrade $g): array => [
                        'subject_name' => $g->subject->nama,
                        'kkm' => $g->subject->kkm,
                        'final_grade' => $g->final_grade,
                        'predicate' => $g->predicate,
                        'competency_note' => $g->competency_note,
                    ])
                : [];

            return Inertia::render('academic/report-cards/index', [
                'isStudent' => true,
                'myStudentId' => $student?->id,
                'myGrades' => $myGrades,
                'periods' => $periods,
                'selectedPeriodId' => $periodId ?: null,
                'classes' => [],
                'selectedClassId' => null,
                'students' => [],
                'canManage' => false,
                'status' => $request->session()->get('status'),
            ]);
        }

        $allowedClassIds = $this->scope->allowedClassIds($user, $periodId);

        $classes = SchoolClass::query()
            ->when($periodId > 0, fn ($q) => $q->where('academic_period_id', $periodId))
            ->when($allowedClassIds !== null, fn ($q) => $q->whereIn('id', $allowedClassIds))
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get(['id', 'nama', 'tingkat']);

        $requestedClassId = $request->integer('class_id');
        $selectedClassId = $classes->contains('id', $requestedClassId)
            ? $requestedClassId
            : (int) ($classes->first()->id ?? 0);

        $canManageNotes = $this->canManage($user)
            && ($this->scope->bypasses($user)
                || $this->scope->isHomeroomOf($user, $selectedClassId, $periodId));

        $studentRows = [];
        if ($periodId > 0 && $selectedClassId > 0) {
            $ids = ClassEnrollment::query()->where('class_id', $selectedClassId)->pluck('student_id');
            $students = Student::query()
                ->where('status', 'aktif')
                ->whereIn('id', $ids)
                ->orderBy('nama')
                ->get(['id', 'nama', 'nism', 'nisn']);

            $notes = StudentReportNote::query()
                ->where('academic_period_id', $periodId)
                ->whereIn('student_id', $students->pluck('id'))
                ->get()
                ->keyBy('student_id');

            $gradeCounts = StudentGrade::query()
                ->where('academic_period_id', $periodId)
                ->whereIn('student_id', $students->pluck('id'))
                ->selectRaw('student_id, COUNT(*) as cnt, AVG(final_grade) as avg_grade')
                ->groupBy('student_id')
                ->get()
                ->keyBy('student_id');

            foreach ($students as $s) {
                $n = $notes->get($s->id);
                $gc = $gradeCounts->get($s->id);
                $studentRows[] = [
                    'student_id' => $s->id,
                    'student_name' => $s->nama,
                    'identifier' => $s->nism ?: $s->nisn,
                    'graded_subjects' => $gc !== null ? (int) $gc->getAttribute('cnt') : 0,
                    'average_grade' => $gc !== null ? round((float) $gc->getAttribute('avg_grade'), 1) : 0.0,
                    'attitude_predicate' => $n->attitude_predicate ?? 'Baik',
                    'homeroom_note' => $n->homeroom_note ?? '',
                    'extracurricular_json' => $n->extracurricular_json ?? [],
                    'promotion_status' => $n->promotion_status ?? 'belum_ditentukan',
                ];
            }
        }

        return Inertia::render('academic/report-cards/index', [
            'isStudent' => false,
            'myStudentId' => null,
            'myGrades' => [],
            'periods' => $periods,
            'selectedPeriodId' => $periodId ?: null,
            'classes' => $classes,
            'selectedClassId' => $selectedClassId ?: null,
            'students' => $studentRows,
            'canManage' => $canManageNotes,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function saveNote(Request $request): RedirectResponse
    {
        if (! $this->canManage($request->user())) {
            abort(403, 'Anda tidak memiliki izin mengubah catatan rapor.');
        }

        $validated = $request->validate([
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'attitude_predicate' => ['required', 'string', 'max:30'],
            'homeroom_note' => ['nullable', 'string', 'max:2000'],
            'extracurricular_json' => ['nullable', 'array'],
            'promotion_status' => ['required', 'in:belum_ditentukan,naik_kelas,tinggal_kelas,lulus'],
        ]);

        $user = $request->user();
        $periodId = (int) $validated['academic_period_id'];
        $studentId = (int) $validated['student_id'];
        $classId = isset($validated['class_id']) ? (int) $validated['class_id'] : 0;

        if ($classId === 0) {
            $classId = (int) ClassEnrollment::query()
                ->where('student_id', $studentId)
                ->where('academic_period_id', $periodId)
                ->value('class_id');
        }

        if (! $this->scope->bypasses($user)) {
            if ($classId === 0 || ! $this->scope->isHomeroomOf($user, $classId, $periodId)) {
                abort(403, 'Hanya wali kelas yang dapat mengubah catatan rapor kelas tersebut.');
            }
        }

        $isEnrolled = ClassEnrollment::query()
            ->where('class_id', $classId)
            ->where('student_id', $studentId)
            ->where('academic_period_id', $periodId)
            ->exists();

        if (! $isEnrolled) {
            abort(403, 'Siswa tersebut bukan anggota kelas yang dipilih.');
        }

        $validated['class_id'] = $classId;

        StudentReportNote::query()->updateOrCreate(
            [
                'academic_period_id' => (int) $validated['academic_period_id'],
                'student_id' => (int) $validated['student_id'],
            ],
            [
                'class_id' => $validated['class_id'] ?? null,
                'attitude_predicate' => $validated['attitude_predicate'],
                'homeroom_note' => $validated['homeroom_note'] ?? null,
                'extracurricular_json' => $validated['extracurricular_json'] ?? [],
                'promotion_status' => $validated['promotion_status'],
                'recorded_by' => $request->user()?->id,
            ],
        );

        return back()->with('status', 'Catatan wali kelas & keputusan rapor berhasil disimpan.');
    }

    public function pdf(Request $request, Student $student): HttpResponse
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        $periodId = $request->integer('period_id');
        $period = $periodId > 0
            ? AcademicPeriod::query()->findOrFail($periodId)
            : (AcademicPeriod::active() ?? AcademicPeriod::query()->latest('id')->firstOrFail());

        if ($user->hasRole(UserRole::Siswa)) {
            if ((int) $student->user_id !== (int) $user->id) {
                abort(403, 'Anda hanya dapat mengunduh rapor milik Anda sendiri.');
            }
        } elseif (! $this->scope->bypasses($user)) {
            if (! $user->hasRole(UserRole::Teacher)) {
                abort(403, 'Anda tidak memiliki akses ke rapor siswa.');
            }

            $studentClassId = (int) ClassEnrollment::query()
                ->where('student_id', $student->id)
                ->where('academic_period_id', $period->id)
                ->value('class_id');

            if ($studentClassId === 0 || ! $this->scope->canAccessClass($user, $studentClassId, $period->id)) {
                abort(403, 'Anda hanya dapat mengunduh rapor siswa pada kelas yang Anda ampu.');
            }
        }

        $pdfBytes = $this->gradingService->renderReportCardPdf(
            $student,
            $period,
            $this->letterhead,
            $this->templateService,
        );

        $filename = 'rapor-'.Str::slug($student->nama.'-'.$period->tahun_ajaran.'-'.$period->semester).'.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    private function canManage(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole([
            UserRole::SuperAdmin,
            UserRole::Operator,
            UserRole::HeadOfAdministration,
            UserRole::Teacher,
        ]);
    }
}
