<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\SchoolClass;
use App\Services\AttendanceRecapService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AttendanceRecapController extends Controller
{
    public function __construct(
        private readonly AttendanceRecapService $recapService,
    ) {}

    public function index(Request $request): Response
    {
        $year = $request->integer('year') ?: (int) now()->format('Y');
        $month = max(1, min(12, $request->integer('month') ?: (int) now()->format('n')));
        $type = in_array($request->query('type'), ['students', 'teachers'], true)
            ? (string) $request->query('type')
            : 'students';

        $activePeriod = AcademicPeriod::active();
        $classes = SchoolClass::query()
            ->when($activePeriod !== null, fn ($q) => $q->where('academic_period_id', $activePeriod->id))
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get(['id', 'nama', 'tingkat']);

        $classId = $request->integer('class_id') ?: null;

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

        $path = $this->recapService->exportMonthlyRecapXlsx($type, $year, $month, $classId);
        $downloadName = sprintf('rekap-presensi-%s-%04d-%02d.xlsx', $type, $year, $month);

        return response()->download($path, $downloadName)->deleteFileAfterSend(true);
    }
}
