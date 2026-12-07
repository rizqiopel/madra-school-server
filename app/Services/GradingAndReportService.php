<?php

namespace App\Services;

use App\Models\AcademicPeriod;
use App\Models\CbtExam;
use App\Models\CbtExamAttempt;
use App\Models\ClassEnrollment;
use App\Models\LmsAssignment;
use App\Models\LmsSubmission;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentGrade;
use App\Models\StudentReportNote;
use App\Models\SystemSetting;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Carbon;

class GradingAndReportService
{
    public const WEIGHTS_KEY = 'grading_weights';

    /**
     * @return array{formative: int, midterm: int, final: int}
     */
    public function getWeights(): array
    {
        $raw = SystemSetting::getValue(self::WEIGHTS_KEY);
        $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;

        $formative = is_array($decoded) ? (int) ($decoded['formative'] ?? 30) : 30;
        $midterm = is_array($decoded) ? (int) ($decoded['midterm'] ?? 30) : 30;
        $final = is_array($decoded) ? (int) ($decoded['final'] ?? 40) : 40;

        if (($formative + $midterm + $final) <= 0) {
            return ['formative' => 30, 'midterm' => 30, 'final' => 40];
        }

        return [
            'formative' => max(0, $formative),
            'midterm' => max(0, $midterm),
            'final' => max(0, $final),
        ];
    }

    /**
     * @return array{formative: int, midterm: int, final: int}
     */
    public function saveWeights(int $formative, int $midterm, int $final): array
    {
        $weights = [
            'formative' => max(0, min(100, $formative)),
            'midterm' => max(0, min(100, $midterm)),
            'final' => max(0, min(100, $final)),
        ];

        SystemSetting::setValue(self::WEIGHTS_KEY, json_encode($weights) ?: '{}');

        return $this->getWeights();
    }

    /**
     * @return array{final_grade: float, predicate: string}
     */
    public function calculateFinal(?float $formative, ?float $midterm, ?float $final, int $kkm = 75): array
    {
        $weights = $this->getWeights();
        $totalWeight = 0;
        $weightedSum = 0.0;

        if ($formative !== null) {
            $weightedSum += $formative * $weights['formative'];
            $totalWeight += $weights['formative'];
        }
        if ($midterm !== null) {
            $weightedSum += $midterm * $weights['midterm'];
            $totalWeight += $weights['midterm'];
        }
        if ($final !== null) {
            $weightedSum += $final * $weights['final'];
            $totalWeight += $weights['final'];
        }

        $score = $totalWeight > 0 ? round($weightedSum / $totalWeight, 2) : 0.0;

        $interval = max(1.0, (100.0 - $kkm) / 3.0);
        if ($score >= ($kkm + ($interval * 2))) {
            $predicate = 'A';
        } elseif ($score >= ($kkm + $interval)) {
            $predicate = 'B';
        } elseif ($score >= $kkm) {
            $predicate = 'C';
        } else {
            $predicate = 'D';
        }

        return [
            'final_grade' => $score,
            'predicate' => $predicate,
        ];
    }

    /**
     * Pull average LMS assignment scores (formative) and CBT exam scores (midterm/final) per student.
     *
     * @param  list<int>  $studentIds
     * @return array<int, array{lms_avg: float|null, cbt_avg: float|null}>
     */
    public function pullCbtAndLmsAverages(int $academicPeriodId, int $subjectId, array $studentIds): array
    {
        if ($studentIds === []) {
            return [];
        }

        $assignmentIds = LmsAssignment::query()
            ->where('subject_id', $subjectId)
            ->when($academicPeriodId > 0, fn ($q) => $q->where(function ($sub) use ($academicPeriodId): void {
                $sub->where('academic_period_id', $academicPeriodId)->orWhereNull('academic_period_id');
            }))
            ->pluck('id');

        $lmsScores = LmsSubmission::query()
            ->whereIn('assignment_id', $assignmentIds)
            ->whereIn('student_id', $studentIds)
            ->whereNotNull('score')
            ->get(['student_id', 'score'])
            ->groupBy('student_id');

        $examIds = CbtExam::query()
            ->where('subject_id', $subjectId)
            ->when($academicPeriodId > 0, fn ($q) => $q->where(function ($sub) use ($academicPeriodId): void {
                $sub->where('academic_period_id', $academicPeriodId)->orWhereNull('academic_period_id');
            }))
            ->pluck('id');

        $cbtScores = CbtExamAttempt::query()
            ->whereIn('cbt_exam_id', $examIds)
            ->whereIn('student_id', $studentIds)
            ->whereIn('status', ['submitted', 'graded'])
            ->get(['student_id', 'total_score'])
            ->groupBy('student_id');

        $result = [];
        foreach ($studentIds as $sid) {
            $lmsItems = $lmsScores->get($sid);
            $cbtItems = $cbtScores->get($sid);

            $result[$sid] = [
                'lms_avg' => $lmsItems !== null && $lmsItems->isNotEmpty()
                    ? round((float) $lmsItems->avg('score'), 2)
                    : null,
                'cbt_avg' => $cbtItems !== null && $cbtItems->isNotEmpty()
                    ? round((float) $cbtItems->avg('total_score'), 2)
                    : null,
            ];
        }

        return $result;
    }

    public function renderReportCardPdf(
        Student $student,
        AcademicPeriod $period,
        LetterheadService $letterheadService,
        LetterTemplateService $templateService,
    ): string {
        $school = SchoolProfile::current();
        $school?->loadMissing('headmaster');

        $enrollment = ClassEnrollment::query()
            ->where('student_id', $student->id)
            ->where('academic_period_id', $period->id)
            ->with('schoolClass.waliKelas')
            ->first();

        $schoolClass = $enrollment?->schoolClass;

        $grades = StudentGrade::query()
            ->where('academic_period_id', $period->id)
            ->where('student_id', $student->id)
            ->with('subject:id,kode,nama,kelompok,kkm')
            ->get()
            ->sortBy(fn (StudentGrade $g): string => $g->subject->nama)
            ->values();

        $note = StudentReportNote::query()
            ->where('academic_period_id', $period->id)
            ->where('student_id', $student->id)
            ->first();

        $attendanceCounts = StudentAttendance::query()
            ->where('student_id', $student->id)
            ->whereBetween('date', [
                $period->tanggal_mulai->toDateString(),
                $period->tanggal_selesai->toDateString(),
            ])
            ->get(['status']);

        $attendanceSummary = [
            'sakit' => $attendanceCounts->where('status', 'sakit')->count(),
            'izin' => $attendanceCounts->where('status', 'izin')->count(),
            'alpa' => $attendanceCounts->where('status', 'alpa')->count(),
        ];

        $html = view('pdf.report-card', [
            'school' => $school,
            'letterhead' => $letterheadService->getConfig($school),
            'student' => $student,
            'period' => $period,
            'schoolClass' => $schoolClass,
            'grades' => $grades,
            'note' => $note,
            'attendanceSummary' => $attendanceSummary,
            'printedDate' => $templateService->formatIndonesianDate(Carbon::now()),
        ])->render();

        $options = new Options;
        $options->set('defaultFont', 'Times-Roman');
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }
}
