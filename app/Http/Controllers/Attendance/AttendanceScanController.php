<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\StudentAttendance;
use App\Models\TeacherAttendance;
use App\Services\AttendanceQrService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceScanController extends Controller
{
    public function __construct(
        private readonly AttendanceQrService $qrService,
    ) {}

    public function index(): Response
    {
        $today = now()->toDateString();

        $studentScans = StudentAttendance::query()
            ->whereDate('date', $today)
            ->with(['student:id,nama,nism,nisn', 'schoolClass:id,nama'])
            ->orderByDesc('updated_at')
            ->limit(12)
            ->get()
            ->map(fn (StudentAttendance $a): array => [
                'id' => 'stu-'.$a->id,
                'type' => 'Siswa',
                'name' => $a->student->nama,
                'detail' => $a->schoolClass->nama ?? '—',
                'status' => $a->status,
                'check_in' => $a->check_in_at?->format('H:i'),
                'check_out' => $a->check_out_at?->format('H:i'),
                'updated_at' => $a->updated_at->timestamp ?? 0,
            ]);

        $teacherScans = TeacherAttendance::query()
            ->whereDate('date', $today)
            ->with('teacher:id,nama,jabatan')
            ->orderByDesc('updated_at')
            ->limit(12)
            ->get()
            ->map(fn (TeacherAttendance $a): array => [
                'id' => 'gtk-'.$a->id,
                'type' => 'GTK',
                'name' => $a->teacher->nama,
                'detail' => $a->teacher->jabatan ?: 'Guru / Tendik',
                'status' => $a->status,
                'check_in' => $a->check_in_at?->format('H:i'),
                'check_out' => $a->check_out_at?->format('H:i'),
                'updated_at' => $a->updated_at->timestamp ?? 0,
            ]);

        $recent = $studentScans
            ->concat($teacherScans)
            ->sortByDesc('updated_at')
            ->take(15)
            ->values();

        return Inertia::render('attendance/scanner/index', [
            'today' => $today,
            'config' => $this->qrService->getConfig(),
            'recentScans' => $recent,
            'todayCounts' => [
                'students' => StudentAttendance::query()->whereDate('date', $today)->count(),
                'teachers' => TeacherAttendance::query()->whereDate('date', $today)->count(),
            ],
        ]);
    }

    public function process(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:120'],
        ]);

        $result = $this->qrService->processScan($validated['code'], $request->user());

        return response()->json($result, $result['ok'] ? 200 : 422);
    }
}
