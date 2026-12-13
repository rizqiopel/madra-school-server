<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\SchoolClass;
use App\Services\AttendanceRecapService;
use App\Services\TeacherScopeService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AttendanceRecapController extends Controller
{
    public function __construct(
        private readonly AttendanceRecapService $recapService,
        private readonly TeacherScopeService $scope,
    ) {}

    public function index(Request $request): Response
    {
        $year = $request->integer('year') ?: (int) now()->format('Y');
        $month = max(1, min(12, $request->integer('month') ?: (int) now()->format('n')));
        $type = in_array($request->query('type'), ['students', 'teachers'], true)
            ? (string) $request->query('type')
            : 'students';

        $user = $request->user();
        $activePeriod = AcademicPeriod::active();
        $allowedClassIds = $this->scope->allowedClassIds($user, $activePeriod?->id);

        if (! $this->scope->bypasses($user) && $type === 'teachers') {
            $type = 'students';
        }

        $classes = SchoolClass::query()
            ->when($activePeriod !== null, fn ($q) => $q->where('academic_period_id', $activePeriod->id))
            ->when($allowedClassIds !== null, fn ($q) => $q->whereIn('id', $allowedClassIds))
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get(['id', 'nama', 'tingkat']);

        $classId = $request->integer('class_id') ?: null;

        if ($allowedClassIds !== null) {
            $classId = in_array($classId, $allowedClassIds, true)
                ? $classId
                : ($allowedClassIds[0] ?? -1);
        }

        $rows = $type === 'teachers'
            ? $this->recapService->teacherMonthlyRecap($year, $month)
            : $this->recapService->studentMonthlyRecap($year, $month, $classId);

        return Inertia::render('attendance/recap/index', [
            'type' => $type,
            'year' => $year,
            'month' => $month,
            'classId' => $classId,
            'classes' => $classes,
            'rows' => $rows,
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $year = $request->integer('year') ?: (int) now()->format('Y');
        $month = max(1, min(12, $request->integer('month') ?: (int) now()->format('n')));
        $type = $request->query('type') === 'teachers' ? 'teacher' : 'student';
        $classId = $request->integer('class_id') ?: null;

        $user = $request->user();
        $activePeriod = AcademicPeriod::active();
        $allowedClassIds = $this->scope->allowedClassIds($user, $activePeriod?->id);

        if ($allowedClassIds !== null) {
            if ($type === 'teacher') {
                abort(403, 'Anda tidak memiliki akses ke rekap presensi guru.');
            }

            $classId = in_array($classId, $allowedClassIds, true)
                ? $classId
                : ($allowedClassIds[0] ?? -1);
        }

        $path = $this->recapService->exportMonthlyRecapXlsx($type, $year, $month, $classId);
        $downloadName = sprintf('rekap-presensi-%s-%04d-%02d.xlsx', $type, $year, $month);

        return response()->download($path, $downloadName)->deleteFileAfterSend(true);
    }
}
