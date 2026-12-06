<?php

namespace App\Http\Controllers\Attendance;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\AttendanceHoliday;
use App\Models\ClassEnrollment;
use App\Models\SchoolClass;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\AttendanceQrService;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceSettingController extends Controller
{
    public function __construct(
        private readonly AttendanceQrService $qrService,
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $canManage = $this->canManage($user);
        $activePeriod = AcademicPeriod::active();

        $myCard = null;
        if ($user !== null) {
            $student = Student::query()->where('user_id', $user->id)->where('status', 'aktif')->first();
            if ($student !== null) {
                $token = $this->qrService->studentQrToken($student);
                $myCard = [
                    'type' => 'Siswa',
                    'name' => $student->nama,
                    'identifier' => $student->nism ?: $student->nisn,
                    'token' => $token,
                    'qr_svg' => $this->qrService->renderQrSvgDataUri($token),
                ];
            } else {
                $teacher = Teacher::query()->where('user_id', $user->id)->where('status', 'aktif')->first();
                if ($teacher !== null) {
                    $token = $this->qrService->teacherQrToken($teacher);
                    $myCard = [
                        'type' => 'GTK',
                        'name' => $teacher->nama,
                        'identifier' => $teacher->nip ?: ($teacher->nuptk ?: 'GTK-'.$teacher->id),
                        'token' => $token,
                        'qr_svg' => $this->qrService->renderQrSvgDataUri($token),
                    ];
                }
            }
        }

        return Inertia::render('attendance/settings/index', [
            'config' => $this->qrService->getConfig(),
            'holidays' => AttendanceHoliday::query()
                ->orderByDesc('date')
                ->get()
                ->map(fn (AttendanceHoliday $h): array => [
                    'id' => $h->id,
                    'date' => $h->date->format('Y-m-d'),
                    'name' => $h->name,
                    'type' => $h->type,
                    'description' => $h->description,
                ]),
            'classes' => SchoolClass::query()
                ->when($activePeriod !== null, fn ($q) => $q->where('academic_period_id', $activePeriod->id))
                ->orderBy('tingkat')
                ->orderBy('nama')
                ->get(['id', 'nama', 'tingkat']),
            'myCard' => $myCard,
            'canManage' => $canManage,
            'canPrintBatch' => $canManage || ($user !== null && $user->hasAnyRole([UserRole::Headmaster, UserRole::Teacher, UserRole::Staff])),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        if (! $this->canManage($request->user())) {
            abort(403, 'Anda tidak memiliki izin mengubah pengaturan presensi.');
        }

        $validated = $request->validate([
            'student_check_in' => ['required', 'date_format:H:i'],
            'teacher_check_in' => ['required', 'date_format:H:i'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'min_check_out' => ['required', 'date_format:H:i'],
            'double_scan_cooldown_minutes' => ['required', 'integer', 'min:1', 'max:60'],
            'active_days' => ['required', 'array', 'min:1'],
            'active_days.*' => ['integer', 'min:1', 'max:6'],
        ]);

        $this->qrService->saveConfig($validated);
        $this->audit->record('update', 'attendance', null, null, $validated);

        return back()->with('status', 'Pengaturan jam masuk & aturan presensi berhasil disimpan.');
    }

    public function storeHoliday(Request $request): RedirectResponse
    {
        if (! $this->canManage($request->user())) {
            abort(403, 'Anda tidak memiliki izin menambah hari libur.');
        }

        $validated = $request->validate([
            'date' => ['required', 'date', 'unique:attendance_holidays,date'],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:nasional,madrasah,cuti_bersama'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'date.unique' => 'Tanggal libur ini sudah terdaftar.',
        ]);

        $holiday = AttendanceHoliday::query()->create($validated);
        $this->audit->record('create', 'attendance', $holiday, null, $holiday->only(['date', 'name', 'type']));

        return back()->with('status', "Hari libur \"{$holiday->name}\" berhasil ditambahkan.");
    }

    public function destroyHoliday(Request $request, AttendanceHoliday $holiday): RedirectResponse
    {
        if (! $this->canManage($request->user())) {
            abort(403, 'Anda tidak memiliki izin menghapus hari libur.');
        }

        $name = $holiday->name;
        $holiday->delete();

        return back()->with('status', "Hari libur \"{$name}\" dihapus.");
    }

    public function qrCards(Request $request): HttpResponse
    {
        $user = $request->user();
        $type = (string) $request->query('type', 'students');
        $classId = $request->integer('class_id');

        if ($user !== null && $user->hasRole(UserRole::Siswa)) {
            $type = 'mine';
        }

        $school = SchoolProfile::current();
        $cards = [];
        $title = 'Kartu QR Presensi';

        if ($type === 'mine' && $user !== null) {
            $student = Student::query()->where('user_id', $user->id)->first();
            if ($student !== null) {
                $token = $this->qrService->studentQrToken($student);
                $cards[] = [
                    'role' => 'SISWA',
                    'name' => $student->nama,
                    'identifier' => $student->nism ?: $student->nisn,
                    'sub' => 'Peserta Didik',
                    'qr_svg' => $this->qrService->renderQrSvgDataUri($token),
                ];
            }
        } elseif ($type === 'teachers') {
            $title = 'Kartu QR Presensi — Guru & Tendik';
            $teachers = Teacher::query()->where('status', 'aktif')->orderBy('nama')->get();
            foreach ($teachers as $t) {
                $token = $this->qrService->teacherQrToken($t);
                $cards[] = [
                    'role' => 'GTK',
                    'name' => $t->nama,
                    'identifier' => $t->nip ?: ($t->nuptk ?: 'GTK-'.$t->id),
                    'sub' => $t->jabatan ?: 'Guru / Tendik',
                    'qr_svg' => $this->qrService->renderQrSvgDataUri($token),
                ];
            }
        } else {
            $className = 'Semua Siswa Aktif';
            $studentsQuery = Student::query()->where('status', 'aktif')->orderBy('nama');
            if ($classId > 0) {
                $cls = SchoolClass::query()->find($classId);
                if ($cls !== null) {
                    $className = 'Kelas '.$cls->nama;
                }
                $ids = ClassEnrollment::query()->where('class_id', $classId)->pluck('student_id');
                $studentsQuery->whereIn('id', $ids);
            }
            $title = 'Kartu QR Presensi — '.$className;
            foreach ($studentsQuery->get() as $s) {
                $token = $this->qrService->studentQrToken($s);
                $cards[] = [
                    'role' => 'SISWA',
                    'name' => $s->nama,
                    'identifier' => $s->nism ?: $s->nisn,
                    'sub' => $className,
                    'qr_svg' => $this->qrService->renderQrSvgDataUri($token),
                ];
            }
        }

        return response()->view('pdf.qr-cards', [
            'title' => $title,
            'schoolName' => $school->nama_sekolah ?? 'MADRA',
            'cards' => $cards,
        ]);
    }

    private function canManage(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole([
            UserRole::SuperAdmin,
            UserRole::Operator,
            UserRole::HeadOfAdministration,
        ]);
    }
}
