<?php

namespace App\Services;

use App\Models\AcademicPeriod;
use App\Models\ClassEnrollment;
use App\Models\ClassJournal;
use App\Models\SchoolClass;
use App\Models\SchoolProfile;
use App\Models\StudentAttendance;
use App\Models\StudentGrade;
use App\Models\TeachingAssignment;
use App\Models\TeachingJournal;
use Carbon\CarbonInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class JournalPdfService
{
    public const TEACHER_SECTIONS = ['cover', 'grades', 'attendance', 'journal', 'bundle'];

    public const CLASS_SECTIONS = ['class_journal', 'class_attendance', 'class_bundle'];

    public function renderTeacherPdf(TeachingAssignment $assignment, string $section = 'bundle'): string
    {
        if (! in_array($section, self::TEACHER_SECTIONS, true)) {
            $section = 'bundle';
        }

        $assignment->loadMissing([
            'academicPeriod',
            'schoolClass.waliKelas',
            'subject',
            'teacher',
        ]);

        $school = SchoolProfile::current();
        $school?->loadMissing('headmaster');

        $students = ClassEnrollment::query()
            ->where('class_id', $assignment->class_id)
            ->where('academic_period_id', $assignment->academic_period_id)
            ->with('student:id,nisn,nism,nama,jenis_kelamin')
            ->get()
            ->map(fn (ClassEnrollment $e) => $e->student)
            ->filter()
            ->sortBy('nama')
            ->values();

        $gradesByStudent = StudentGrade::query()
            ->where('academic_period_id', $assignment->academic_period_id)
            ->where('class_id', $assignment->class_id)
            ->where('subject_id', $assignment->subject_id)
            ->get()
            ->keyBy('student_id');

        $journals = TeachingJournal::query()
            ->where('academic_period_id', $assignment->academic_period_id)
            ->where('class_id', $assignment->class_id)
            ->where('subject_id', $assignment->subject_id)
            ->where('teacher_id', $assignment->teacher_id)
            ->orderBy('journal_date')
            ->orderBy('id')
            ->get();

        $html = view('pdf.journals.teacher-document', [
            'section' => $section,
            'school' => $school,
            'logoDataUri' => $this->resolveLogoDataUri($school),
            'assignment' => $assignment,
            'students' => $students,
            'gradesByStudent' => $gradesByStudent,
            'journals' => $journals,
            'printedDate' => $this->formatIndonesianDate(now()),
        ])->render();

        $orientation = in_array($section, ['attendance', 'journal'], true) ? 'landscape' : 'portrait';

        return $this->renderDompdf($html, $orientation);
    }

    public function renderClassPdf(
        SchoolClass $schoolClass,
        AcademicPeriod $period,
        string $section = 'class_bundle',
        ?string $month = null,
    ): string {
        if (! in_array($section, self::CLASS_SECTIONS, true)) {
            $section = 'class_bundle';
        }

        $schoolClass->loadMissing('waliKelas');
        $school = SchoolProfile::current();
        $school?->loadMissing('headmaster');

        $targetMonth = $month !== null && preg_match('/^\d{4}-\d{2}$/', $month) === 1
            ? Carbon::createFromFormat('Y-m', $month)->startOfMonth()
            : now()->startOfMonth();

        $daysInMonth = $targetMonth->daysInMonth;

        $students = ClassEnrollment::query()
            ->where('class_id', $schoolClass->id)
            ->where('academic_period_id', $period->id)
            ->with('student:id,nisn,nism,nama,jenis_kelamin')
            ->get()
            ->map(fn (ClassEnrollment $e) => $e->student)
            ->filter()
            ->sortBy('nama')
            ->values();

        $studentIds = $students->pluck('id')->all();

        $attendanceMap = [];
        $summaryMap = [];
        if ($studentIds !== []) {
            $records = StudentAttendance::query()
                ->where('class_id', $schoolClass->id)
                ->whereIn('student_id', $studentIds)
                ->whereBetween('date', [
                    $targetMonth->toDateString(),
                    $targetMonth->copy()->endOfMonth()->toDateString(),
                ])
                ->get(['student_id', 'date', 'status']);

            foreach ($records as $rec) {
                $sid = (int) $rec->student_id;
                $day = (int) $rec->date->day;
                $code = match ($rec->status) {
                    'hadir' => 'H',
                    'terlambat' => 'T',
                    'sakit' => 'S',
                    'izin' => 'I',
                    'alpa' => 'A',
                    default => '',
                };
                $attendanceMap[$sid][$day] = $code;
                $summaryMap[$sid][$code] = ($summaryMap[$sid][$code] ?? 0) + 1;
            }
        }

        $journals = ClassJournal::query()
            ->where('academic_period_id', $period->id)
            ->where('class_id', $schoolClass->id)
            ->with(['subject:id,nama', 'teacher:id,nama'])
            ->orderBy('journal_date')
            ->orderBy('id')
            ->get();

        $html = view('pdf.journals.class-document', [
            'section' => $section,
            'school' => $school,
            'logoDataUri' => $this->resolveLogoDataUri($school),
            'schoolClass' => $schoolClass,
            'period' => $period,
            'students' => $students,
            'journals' => $journals,
            'monthLabel' => $this->formatIndonesianMonth($targetMonth),
            'daysInMonth' => $daysInMonth,
            'attendanceMap' => $attendanceMap,
            'summaryMap' => $summaryMap,
            'printedDate' => $this->formatIndonesianDate(now()),
        ])->render();

        return $this->renderDompdf($html, 'landscape');
    }

    protected function renderDompdf(string $html, string $orientation = 'portrait'): string
    {
        $options = new Options;
        $options->set('defaultFont', 'Helvetica');
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', $orientation);
        $dompdf->render();

        return (string) $dompdf->output();
    }

    protected function resolveLogoDataUri(?SchoolProfile $school): ?string
    {
        $logoPath = $school?->logo_path;
        if (! is_string($logoPath) || $logoPath === '') {
            return null;
        }

        foreach (['public', 'local'] as $disk) {
            if (Storage::disk($disk)->exists($logoPath)) {
                $content = Storage::disk($disk)->get($logoPath);
                if (is_string($content) && $content !== '') {
                    $ext = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
                    $mime = match ($ext) {
                        'jpg', 'jpeg' => 'image/jpeg',
                        'webp' => 'image/webp',
                        default => 'image/png',
                    };

                    return 'data:'.$mime.';base64,'.base64_encode($content);
                }
            }
        }

        return null;
    }

    protected function formatIndonesianDate(CarbonInterface $date): string
    {
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return sprintf('%d %s %d', $date->day, $months[$date->month] ?? '', $date->year);
    }

    protected function formatIndonesianMonth(CarbonInterface $date): string
    {
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return sprintf('%s %d', $months[$date->month] ?? '', $date->year);
    }
}
