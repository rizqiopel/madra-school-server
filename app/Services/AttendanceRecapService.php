<?php

namespace App\Services;

use App\Models\ClassEnrollment;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class AttendanceRecapService
{
    /**
     * @return list<array{
     *     id: int,
     *     name: string,
     *     identifier: string,
     *     hadir: int,
     *     terlambat: int,
     *     sakit: int,
     *     izin: int,
     *     alpa: int,
     *     total: int,
     *     attendance_rate: float
     * }>
     */
    public function studentMonthlyRecap(int $year, int $month, ?int $classId = null): array
    {
        $start = Carbon::create($year, $month, 1)->startOfMonth()->toDateString();
        $end = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();

        $studentsQuery = Student::query()->where('status', 'aktif')->orderBy('nama');

        if ($classId !== null) {
            $studentIds = ClassEnrollment::query()
                ->where('class_id', $classId)
                ->pluck('student_id');
            $studentsQuery->whereIn('id', $studentIds);
        }

        $students = $studentsQuery->get(['id', 'nama', 'nism', 'nisn']);
        $studentIds = $students->pluck('id');

        $records = StudentAttendance::query()
            ->whereIn('student_id', $studentIds)
            ->whereBetween('date', [$start, $end])
            ->get(['student_id', 'status'])
            ->groupBy('student_id');

        $rows = [];
        foreach ($students as $student) {
            $items = $records->get($student->id, collect());
            $hadir = $items->where('status', 'hadir')->count();
            $terlambat = $items->where('status', 'terlambat')->count();
            $sakit = $items->where('status', 'sakit')->count();
            $izin = $items->where('status', 'izin')->count();
            $alpa = $items->where('status', 'alpa')->count();
            $total = $hadir + $terlambat + $sakit + $izin + $alpa;
            $rate = $total > 0 ? round((($hadir + $terlambat) / $total) * 100, 1) : 0.0;

            $rows[] = [
                'id' => $student->id,
                'name' => $student->nama,
                'identifier' => $student->nism ?: $student->nisn,
                'hadir' => $hadir,
                'terlambat' => $terlambat,
                'sakit' => $sakit,
                'izin' => $izin,
                'alpa' => $alpa,
                'total' => $total,
                'attendance_rate' => $rate,
            ];
        }

        return $rows;
    }

    /**
     * @return list<array{
     *     id: int,
     *     name: string,
     *     identifier: string,
     *     hadir: int,
     *     terlambat: int,
     *     sakit: int,
     *     izin: int,
     *     alpa: int,
     *     dinas_luar: int,
     *     total: int,
     *     attendance_rate: float
     * }>
     */
    public function teacherMonthlyRecap(int $year, int $month): array
    {
        $start = Carbon::create($year, $month, 1)->startOfMonth()->toDateString();
        $end = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();

        $teachers = Teacher::query()
            ->where('status', 'aktif')
            ->orderBy('nama')
            ->get(['id', 'nama', 'nip', 'nuptk']);

        $records = TeacherAttendance::query()
            ->whereIn('teacher_id', $teachers->pluck('id'))
            ->whereBetween('date', [$start, $end])
            ->get(['teacher_id', 'status'])
            ->groupBy('teacher_id');

        $rows = [];
        foreach ($teachers as $teacher) {
            $items = $records->get($teacher->id, collect());
            $hadir = $items->where('status', 'hadir')->count();
            $terlambat = $items->where('status', 'terlambat')->count();
            $sakit = $items->where('status', 'sakit')->count();
            $izin = $items->where('status', 'izin')->count();
            $alpa = $items->where('status', 'alpa')->count();
            $dinasLuar = $items->where('status', 'dinas_luar')->count();
            $total = $hadir + $terlambat + $sakit + $izin + $alpa + $dinasLuar;
            $rate = $total > 0 ? round((($hadir + $terlambat + $dinasLuar) / $total) * 100, 1) : 0.0;

            $rows[] = [
                'id' => $teacher->id,
                'name' => $teacher->nama,
                'identifier' => $teacher->nip ?: ($teacher->nuptk ?: '-'),
                'hadir' => $hadir,
                'terlambat' => $terlambat,
                'sakit' => $sakit,
                'izin' => $izin,
                'alpa' => $alpa,
                'dinas_luar' => $dinasLuar,
                'total' => $total,
                'attendance_rate' => $rate,
            ];
        }

        return $rows;
    }

    public function exportMonthlyRecapXlsx(string $type, int $year, int $month, ?int $classId = null): string
    {
        $dir = storage_path('app/private/exports');
        File::ensureDirectoryExists($dir);

        $filePath = $dir.'/rekap_presensi_'.$type.'_'.$year.'_'.str_pad((string) $month, 2, '0', STR_PAD_LEFT).'_'.uniqid().'.xlsx';

        $writer = new Writer;
        $writer->openToFile($filePath);

        if ($type === 'teacher') {
            $writer->addRow(Row::fromValues([
                'No', 'Nama GTK', 'NIP / NUPTK', 'Hadir', 'Terlambat', 'Dinas Luar', 'Sakit', 'Izin', 'Alpa', 'Total', 'Persentase (%)',
            ]));

            $rows = $this->teacherMonthlyRecap($year, $month);
            foreach ($rows as $idx => $row) {
                $writer->addRow(Row::fromValues([
                    $idx + 1,
                    $row['name'],
                    $row['identifier'],
                    $row['hadir'],
                    $row['terlambat'],
                    $row['dinas_luar'],
                    $row['sakit'],
                    $row['izin'],
                    $row['alpa'],
                    $row['total'],
                    $row['attendance_rate'],
                ]));
            }
        } else {
            $writer->addRow(Row::fromValues([
                'No', 'Nama Siswa', 'NISM / NISN', 'Hadir', 'Terlambat', 'Sakit', 'Izin', 'Alpa', 'Total', 'Persentase (%)',
            ]));

            $rows = $this->studentMonthlyRecap($year, $month, $classId);
            foreach ($rows as $idx => $row) {
                $writer->addRow(Row::fromValues([
                    $idx + 1,
                    $row['name'],
                    $row['identifier'],
                    $row['hadir'],
                    $row['terlambat'],
                    $row['sakit'],
                    $row['izin'],
                    $row['alpa'],
                    $row['total'],
                    $row['attendance_rate'],
                ]));
            }
        }

        $writer->close();

        return $filePath;
    }
}
