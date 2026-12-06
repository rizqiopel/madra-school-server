<?php

namespace App\Services;

use App\Models\AcademicPeriod;
use App\Models\AttendanceHoliday;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\SystemSetting;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\User;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Carbon;

class AttendanceQrService
{
    public const SETTING_KEY = 'attendance_config';

    /**
     * @return array{
     *     student_check_in: string,
     *     teacher_check_in: string,
     *     late_tolerance_minutes: int,
     *     min_check_out: string,
     *     double_scan_cooldown_minutes: int,
     *     active_days: list<int>
     * }
     */
    public function getConfig(): array
    {
        $defaults = [
            'student_check_in' => '07:00',
            'teacher_check_in' => '07:00',
            'late_tolerance_minutes' => 15,
            'min_check_out' => '12:00',
            'double_scan_cooldown_minutes' => 5,
            'active_days' => [1, 2, 3, 4, 5, 6],
        ];

        $raw = SystemSetting::getValue(self::SETTING_KEY);
        $saved = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        $merged = is_array($saved) ? array_merge($defaults, $saved) : $defaults;

        $activeDays = [];
        if (is_array($merged['active_days'] ?? null)) {
            foreach ($merged['active_days'] as $day) {
                $d = (int) $day;
                if ($d >= 1 && $d <= 6) {
                    $activeDays[] = $d;
                }
            }
        }

        return [
            'student_check_in' => (string) ($merged['student_check_in'] ?? '07:00'),
            'teacher_check_in' => (string) ($merged['teacher_check_in'] ?? '07:00'),
            'late_tolerance_minutes' => max(0, min(120, (int) ($merged['late_tolerance_minutes'] ?? 15))),
            'min_check_out' => (string) ($merged['min_check_out'] ?? '12:00'),
            'double_scan_cooldown_minutes' => max(1, min(60, (int) ($merged['double_scan_cooldown_minutes'] ?? 5))),
            'active_days' => $activeDays !== [] ? array_values(array_unique($activeDays)) : [1, 2, 3, 4, 5, 6],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function saveConfig(array $payload): array
    {
        $config = [
            'student_check_in' => (string) ($payload['student_check_in'] ?? '07:00'),
            'teacher_check_in' => (string) ($payload['teacher_check_in'] ?? '07:00'),
            'late_tolerance_minutes' => max(0, min(120, (int) ($payload['late_tolerance_minutes'] ?? 15))),
            'min_check_out' => (string) ($payload['min_check_out'] ?? '12:00'),
            'double_scan_cooldown_minutes' => max(1, min(60, (int) ($payload['double_scan_cooldown_minutes'] ?? 5))),
            'active_days' => array_values(array_map('intval', is_array($payload['active_days'] ?? null) ? $payload['active_days'] : [1, 2, 3, 4, 5, 6])),
        ];

        SystemSetting::setValue(self::SETTING_KEY, json_encode($config) ?: '{}');

        return $this->getConfig();
    }

    public function studentQrToken(Student $student): string
    {
        $sig = $this->signPayload('STU', $student->id);

        return "MADRA:STU:{$student->id}:{$sig}";
    }

    public function teacherQrToken(Teacher $teacher): string
    {
        $sig = $this->signPayload('GTK', $teacher->id);

        return "MADRA:GTK:{$teacher->id}:{$sig}";
    }

    public function renderQrSvgDataUri(string $token): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => true,
            'scale' => 5,
            'quietzoneSize' => 1,
        ]);

        return (string) (new QRCode($options))->render($token);
    }

    /**
     * @return array{type: 'student'|'teacher', student: Student|null, teacher: Teacher|null}|null
     */
    public function resolveScannedCode(string $rawCode): ?array
    {
        $code = trim($rawCode);
        if ($code === '') {
            return null;
        }

        if (preg_match('/^MADRA:(STU|GTK):(\d+):([a-f0-9]{8})$/i', $code, $matches) === 1) {
            $kind = strtoupper($matches[1]);
            $id = (int) $matches[2];
            $sig = strtolower($matches[3]);

            if (! hash_equals($this->signPayload($kind, $id), $sig)) {
                return null;
            }

            if ($kind === 'STU') {
                $student = Student::query()->where('status', 'aktif')->find($id);

                return $student !== null ? ['type' => 'student', 'student' => $student, 'teacher' => null] : null;
            }

            $teacher = Teacher::query()->where('status', 'aktif')->find($id);

            return $teacher !== null ? ['type' => 'teacher', 'student' => null, 'teacher' => $teacher] : null;
        }

        // Fallback: manual / USB barcode input using NISM, NISN, or NIP
        $student = Student::query()
            ->where('status', 'aktif')
            ->where(function ($q) use ($code): void {
                $q->where('nism', $code)->orWhere('nisn', $code);
            })
            ->first();

        if ($student !== null) {
            return ['type' => 'student', 'student' => $student, 'teacher' => null];
        }

        $teacher = Teacher::query()
            ->where('status', 'aktif')
            ->where(function ($q) use ($code): void {
                $q->where('nip', $code)->orWhere('nuptk', $code);
            })
            ->first();

        if ($teacher !== null) {
            return ['type' => 'teacher', 'student' => null, 'teacher' => $teacher];
        }

        return null;
    }

    /**
     * @return array{
     *     ok: bool,
     *     action: string,
     *     status: string,
     *     message: string,
     *     person: array{type: string, name: string, identifier: string, detail: string}|null,
     *     time: string
     * }
     */
    public function processScan(string $rawCode, ?User $recorder = null, ?Carbon $at = null): array
    {
        $now = $at ?? Carbon::now();
        $dateStr = $now->toDateString();
        $timeStr = $now->format('H:i');

        $holiday = AttendanceHoliday::query()->whereDate('date', $dateStr)->first();
        if ($holiday !== null) {
            return [
                'ok' => false,
                'action' => 'holiday',
                'status' => 'libur',
                'message' => "Hari ini tercatat sebagai hari libur ({$holiday->name}).",
                'person' => null,
                'time' => $timeStr,
            ];
        }

        $resolved = $this->resolveScannedCode($rawCode);
        if ($resolved === null) {
            return [
                'ok' => false,
                'action' => 'not_found',
                'status' => 'error',
                'message' => 'Kode QR / NISM / NISN / NIP tidak valid atau pengguna tidak aktif.',
                'person' => null,
                'time' => $timeStr,
            ];
        }

        $config = $this->getConfig();
        $activePeriod = AcademicPeriod::active();

        if ($resolved['type'] === 'student' && $resolved['student'] !== null) {
            return $this->recordStudentScan($resolved['student'], $now, $config, $activePeriod, $recorder);
        }

        if ($resolved['type'] === 'teacher' && $resolved['teacher'] !== null) {
            return $this->recordTeacherScan($resolved['teacher'], $now, $config, $activePeriod, $recorder);
        }

        return [
            'ok' => false,
            'action' => 'not_found',
            'status' => 'error',
            'message' => 'Data pengguna tidak ditemukan.',
            'person' => null,
            'time' => $timeStr,
        ];
    }

    /**
     * @param  array{student_check_in: string, teacher_check_in: string, late_tolerance_minutes: int, min_check_out: string, double_scan_cooldown_minutes: int, active_days: list<int>}  $config
     * @return array{ok: bool, action: string, status: string, message: string, person: array{type: string, name: string, identifier: string, detail: string}, time: string}
     */
    private function recordStudentScan(
        Student $student,
        Carbon $now,
        array $config,
        ?AcademicPeriod $activePeriod,
        ?User $recorder,
    ): array {
        $student->loadMissing(['enrollments.schoolClass']);
        $latestEnrollment = $student->enrollments->sortByDesc('id')->first();
        $classId = $latestEnrollment?->class_id;
        $className = $latestEnrollment?->schoolClass->nama ?? 'Belum ada rombel';

        $person = [
            'type' => 'Siswa',
            'name' => $student->nama,
            'identifier' => $student->nism ?: $student->nisn,
            'detail' => $className,
        ];

        $dateStr = $now->toDateString();
        $timeStr = $now->format('H:i');

        $existing = StudentAttendance::query()
            ->where('student_id', $student->id)
            ->whereDate('date', $dateStr)
            ->first();

        if ($existing === null) {
            $isLate = $this->isLate($now, $config['student_check_in'], $config['late_tolerance_minutes']);
            $status = $isLate ? 'terlambat' : 'hadir';

            StudentAttendance::query()->create([
                'student_id' => $student->id,
                'class_id' => $classId,
                'academic_period_id' => $activePeriod?->id,
                'date' => $dateStr,
                'status' => $status,
                'check_in_at' => $now,
                'method' => 'qr',
                'recorded_by' => $recorder?->id,
            ]);

            return [
                'ok' => true,
                'action' => 'check_in',
                'status' => $status,
                'message' => $isLate
                    ? "{$student->nama} tercatat MASUK (Terlambat) pukul {$timeStr}."
                    : "{$student->nama} tercatat MASUK (Hadir) pukul {$timeStr}.",
                'person' => $person,
                'time' => $timeStr,
            ];
        }

        if ($existing->check_out_at !== null) {
            return [
                'ok' => false,
                'action' => 'already_out',
                'status' => $existing->status,
                'message' => "{$student->nama} sudah presensi pulang pukul {$existing->check_out_at->format('H:i')}.",
                'person' => $person,
                'time' => $timeStr,
            ];
        }

        if ($existing->check_in_at !== null && $existing->check_in_at->diffInMinutes($now) < $config['double_scan_cooldown_minutes']) {
            return [
                'ok' => false,
                'action' => 'cooldown',
                'status' => $existing->status,
                'message' => "{$student->nama} sudah tercatat masuk pukul {$existing->check_in_at->format('H:i')}.",
                'person' => $person,
                'time' => $timeStr,
            ];
        }

        $existing->update([
            'check_out_at' => $now,
            'recorded_by' => $recorder->id ?? $existing->recorded_by,
        ]);

        return [
            'ok' => true,
            'action' => 'check_out',
            'status' => $existing->status,
            'message' => "{$student->nama} tercatat PULANG pukul {$timeStr}.",
            'person' => $person,
            'time' => $timeStr,
        ];
    }

    /**
     * @param  array{student_check_in: string, teacher_check_in: string, late_tolerance_minutes: int, min_check_out: string, double_scan_cooldown_minutes: int, active_days: list<int>}  $config
     * @return array{ok: bool, action: string, status: string, message: string, person: array{type: string, name: string, identifier: string, detail: string}, time: string}
     */
    private function recordTeacherScan(
        Teacher $teacher,
        Carbon $now,
        array $config,
        ?AcademicPeriod $activePeriod,
        ?User $recorder,
    ): array {
        $person = [
            'type' => 'GTK',
            'name' => $teacher->nama,
            'identifier' => $teacher->nip ?: ($teacher->nuptk ?: 'GTK-'.$teacher->id),
            'detail' => $teacher->jabatan ?: 'Guru / Tendik',
        ];

        $dateStr = $now->toDateString();
        $timeStr = $now->format('H:i');

        $existing = TeacherAttendance::query()
            ->where('teacher_id', $teacher->id)
            ->whereDate('date', $dateStr)
            ->first();

        if ($existing === null) {
            $isLate = $this->isLate($now, $config['teacher_check_in'], $config['late_tolerance_minutes']);
            $status = $isLate ? 'terlambat' : 'hadir';

            TeacherAttendance::query()->create([
                'teacher_id' => $teacher->id,
                'academic_period_id' => $activePeriod?->id,
                'date' => $dateStr,
                'status' => $status,
                'check_in_at' => $now,
                'method' => 'qr',
                'recorded_by' => $recorder?->id,
            ]);

            return [
                'ok' => true,
                'action' => 'check_in',
                'status' => $status,
                'message' => $isLate
                    ? "{$teacher->nama} tercatat MASUK (Terlambat) pukul {$timeStr}."
                    : "{$teacher->nama} tercatat MASUK (Hadir) pukul {$timeStr}.",
                'person' => $person,
                'time' => $timeStr,
            ];
        }

        if ($existing->check_out_at !== null) {
            return [
                'ok' => false,
                'action' => 'already_out',
                'status' => $existing->status,
                'message' => "{$teacher->nama} sudah presensi pulang pukul {$existing->check_out_at->format('H:i')}.",
                'person' => $person,
                'time' => $timeStr,
            ];
        }

        if ($existing->check_in_at !== null && $existing->check_in_at->diffInMinutes($now) < $config['double_scan_cooldown_minutes']) {
            return [
                'ok' => false,
                'action' => 'cooldown',
                'status' => $existing->status,
                'message' => "{$teacher->nama} sudah tercatat masuk pukul {$existing->check_in_at->format('H:i')}.",
                'person' => $person,
                'time' => $timeStr,
            ];
        }

        $existing->update([
            'check_out_at' => $now,
            'recorded_by' => $recorder->id ?? $existing->recorded_by,
        ]);

        return [
            'ok' => true,
            'action' => 'check_out',
            'status' => $existing->status,
            'message' => "{$teacher->nama} tercatat PULANG pukul {$timeStr}.",
            'person' => $person,
            'time' => $timeStr,
        ];
    }

    private function isLate(Carbon $now, string $targetHm, int $toleranceMinutes): bool
    {
        $parts = explode(':', $targetHm);
        $hour = (int) $parts[0];
        $minute = (int) ($parts[1] ?? 0);

        $deadline = $now->copy()->setTime($hour, $minute, 0)->addMinutes($toleranceMinutes);

        return $now->greaterThan($deadline);
    }

    private function signPayload(string $kind, int $id): string
    {
        $key = (string) config('app.key', 'madra-offline-key');

        return substr(hash_hmac('sha256', "{$kind}:{$id}", $key), 0, 8);
    }
}
