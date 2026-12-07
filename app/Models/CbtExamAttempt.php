<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $cbt_exam_id
 * @property int $student_id
 * @property Carbon $started_at
 * @property Carbon|null $submitted_at
 * @property array<int, int>|null $question_order_json
 * @property string $status
 * @property float $auto_score
 * @property float $manual_score
 * @property float $total_score
 * @property int $tab_switch_count
 * @property array<int, array{at: string, reason: string}>|null $violation_logs_json
 */
#[Fillable([
    'cbt_exam_id',
    'student_id',
    'started_at',
    'submitted_at',
    'question_order_json',
    'status',
    'auto_score',
    'manual_score',
    'total_score',
    'tab_switch_count',
    'violation_logs_json',
])]
class CbtExamAttempt extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'question_order_json' => 'array',
            'auto_score' => 'float',
            'manual_score' => 'float',
            'total_score' => 'float',
            'tab_switch_count' => 'integer',
            'violation_logs_json' => 'array',
        ];
    }

    /**
     * @return BelongsTo<CbtExam, $this>
     */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(CbtExam::class, 'cbt_exam_id');
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * @return HasMany<CbtExamAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(CbtExamAnswer::class, 'attempt_id');
    }
}
