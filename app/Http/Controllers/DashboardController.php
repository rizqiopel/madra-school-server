<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AcademicPeriod;
use App\Models\SchoolClass;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\LanServerService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, LanServerService $lanServer): Response
    {
        $school = SchoolProfile::current();
        $activePeriod = AcademicPeriod::active();
        $user = $request->user();

        $classesCount = $activePeriod
            ? SchoolClass::query()->where('academic_period_id', $activePeriod->id)->count()
            : SchoolClass::query()->count();

        $lanInfo = null;
        if ($user && $user->hasAnyRole([UserRole::SuperAdmin, UserRole::Operator])) {
            $ip = $lanServer->detectLanIp();
            $port = $lanServer->getPort();
            $lanInfo = [
                'running' => $lanServer->isRunning($port),
                'binary_available' => $lanServer->hasBinary(),
                'url' => $lanServer->serverUrl($ip, $port),
                'port' => $port,
            ];
        }

        return Inertia::render('dashboard', [
            'school' => $school ? [
                'nama_sekolah' => $school->nama_sekolah,
                'npsn' => $school->npsn,
                'jenjang' => $school->jenjang,
                'akreditasi' => $school->akreditasi,
                'timezone' => $school->timezone,
            ] : null,
            'activePeriod' => $activePeriod ? [
                'tahun_ajaran' => $activePeriod->tahun_ajaran,
                'semester' => $activePeriod->semester,
                'tanggal_mulai' => $activePeriod->tanggal_mulai->format('Y-m-d'),
                'tanggal_selesai' => $activePeriod->tanggal_selesai->format('Y-m-d'),
            ] : null,
            'stats' => [
                'teachers' => Teacher::query()->where('status', 'aktif')->count(),
                'students' => Student::query()->where('status', 'aktif')->count(),
                'classes' => $classesCount,
                'subjects' => Subject::query()->count(),
                'active_users' => User::query()->where('is_active', true)->count(),
            ],
            'lan' => $lanInfo,
            'status' => $request->session()->get('status'),
        ]);
    }
}
