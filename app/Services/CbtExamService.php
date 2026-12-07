<?php

namespace App\Services;

use App\Models\CbtExam;
use App\Models\CbtExamAnswer;
use App\Models\CbtExamAttempt;
use App\Models\Question;
use App\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class CbtExamService
{
    public function startOrResumeAttempt(CbtExam $exam, Student $student): CbtExamAttempt
    {
        $existing = CbtExamAttempt::query()
            ->where('cbt_exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $questionIds = Question::query()
            ->where('question_bank_id', $exam->question_bank_id)
            ->orderBy('order_index')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($exam->shuffle_questions && count($questionIds) > 1) {
            shuffle($questionIds);
        }

        return CbtExamAttempt::query()->create([
            'cbt_exam_id' => $exam->id,
            'student_id' => $student->id,
            'started_at' => Carbon::now(),
            'question_order_json' => $questionIds,
            'status' => 'in_progress',
            'auto_score' => 0,
            'manual_score' => 0,
            'total_score' => 0,
            'tab_switch_count' => 0,
            'violation_logs_json' => [],
        ]);
    }

    public function remainingSeconds(CbtExamAttempt $attempt): int
    {
        if ($attempt->status !== 'in_progress') {
            return 0;
        }

        $attempt->loadMissing('exam');
        $deadline = $attempt->started_at->copy()->addMinutes($attempt->exam->duration_minutes);

        if ($attempt->exam->end_at !== null && $attempt->exam->end_at->lessThan($deadline)) {
            $deadline = $attempt->exam->end_at;
        }

        $diff = (int) Carbon::now()->diffInSeconds($deadline, false);

        return max(0, $diff);
    }

    public function saveAnswer(CbtExamAttempt $attempt, Question $question, ?string $answerText): CbtExamAnswer
    {
        return CbtExamAnswer::query()->updateOrCreate(
            [
                'attempt_id' => $attempt->id,
                'question_id' => $question->id,
            ],
            [
                'answer_text' => $answerText !== null ? trim($answerText) : null,
            ],
        );
    }

    public function recordViolation(CbtExamAttempt $attempt, string $reason): CbtExamAttempt
    {
        $logs = is_array($attempt->violation_logs_json) ? $attempt->violation_logs_json : [];
        $logs[] = [
            'at' => Carbon::now()->format('H:i:s'),
            'reason' => $reason,
        ];

        $attempt->update([
            'tab_switch_count' => $attempt->tab_switch_count + 1,
            'violation_logs_json' => $logs,
        ]);

        return $attempt->refresh();
    }

    public function submitAttempt(CbtExamAttempt $attempt): CbtExamAttempt
    {
        if ($attempt->status !== 'in_progress') {
            return $attempt;
        }

        return DB::transaction(function () use ($attempt): CbtExamAttempt {
            $attempt->loadMissing(['exam.questionBank.questions', 'answers']);
            $questions = $attempt->exam->questionBank->questions->keyBy('id');
            $answers = $attempt->answers->keyBy('question_id');

            $autoScore = 0.0;
            $hasEssay = false;

            foreach ($questions as $question) {
                $ans = $answers->get($question->id);
                if ($question->type === 'essay') {
                    $hasEssay = true;

                    continue;
                }

                $given = $ans !== null ? trim((string) ($ans->answer_text ?? '')) : '';
                $expected = trim((string) ($question->correct_answer ?? ''));
                $isCorrect = $given !== '' && strcasecmp($given, $expected) === 0;
                $awarded = $isCorrect ? (float) $question->points : 0.0;
                $autoScore += $awarded;

                if ($ans !== null) {
                    $ans->update([
                        'is_correct' => $isCorrect,
                        'score_awarded' => $awarded,
                    ]);
                }
            }

            $attempt->update([
                'submitted_at' => Carbon::now(),
                'status' => $hasEssay ? 'submitted' : 'graded',
                'auto_score' => $autoScore,
                'total_score' => $autoScore + $attempt->manual_score,
            ]);

            return $attempt->refresh();
        });
    }

    public function gradeEssayAnswer(CbtExamAnswer $answer, float $score): CbtExamAttempt
    {
        return DB::transaction(function () use ($answer, $score): CbtExamAttempt {
            $answer->loadMissing(['question', 'attempt.exam.questionBank.questions']);
            $maxPoints = (float) $answer->question->points;
            $clamped = max(0.0, min($maxPoints, $score));

            $answer->update([
                'score_awarded' => $clamped,
                'is_correct' => $clamped > 0,
            ]);

            $attempt = $answer->attempt;
            $essayQuestionIds = $attempt->exam->questionBank->questions
                ->where('type', 'essay')
                ->pluck('id');

            $manualScore = (float) CbtExamAnswer::query()
                ->where('attempt_id', $attempt->id)
                ->whereIn('question_id', $essayQuestionIds)
                ->sum('score_awarded');

            $gradedEssayCount = CbtExamAnswer::query()
                ->where('attempt_id', $attempt->id)
                ->whereIn('question_id', $essayQuestionIds)
                ->whereNotNull('score_awarded')
                ->count();

            $allGraded = $gradedEssayCount >= $essayQuestionIds->count();

            $attempt->update([
                'manual_score' => $manualScore,
                'total_score' => $attempt->auto_score + $manualScore,
                'status' => $allGraded ? 'graded' : $attempt->status,
            ]);

            return $attempt->refresh();
        });
    }

    public function exportResultsXlsx(CbtExam $exam): string
    {
        $dir = storage_path('app/private/exports');
        File::ensureDirectoryExists($dir);
        $path = $dir.'/hasil_cbt_'.$exam->id.'_'.uniqid().'.xlsx';

        $attempts = CbtExamAttempt::query()
            ->where('cbt_exam_id', $exam->id)
            ->with('student:id,nama,nism,nisn')
            ->orderByDesc('total_score')
            ->get();

        $writer = new Writer;
        $writer->openToFile($path);

        $writer->addRow(Row::fromValues([
            'No',
            'Nama Siswa',
            'NISM / NISN',
            'Status',
            'Pindah Tab',
            'Nilai Otomatis',
            'Nilai Esai',
            'Total Nilai',
            'Waktu Submit',
        ]));

        foreach ($attempts as $idx => $att) {
            $writer->addRow(Row::fromValues([
                $idx + 1,
                $att->student->nama,
                $att->student->nism ?: $att->student->nisn,
                $att->status,
                $att->tab_switch_count,
                $att->auto_score,
                $att->manual_score,
                $att->total_score,
                $att->submitted_at?->format('Y-m-d H:i:s') ?? '-',
            ]));
        }

        $writer->close();

        return $path;
    }
}
