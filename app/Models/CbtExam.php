<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $title
 * @property int|null $academic_period_id
 * @property int $question_bank_id
 * @property int $subject_id
 * @property int|null $class_id
 * @property int $duration_minutes
 * @property Carbon|null $start_at
 * @property Carbon|null $end_at
 * @property string|null $token
 * @property bool $shuffle_questions
 * @property bool $shuffle_options
 * @property bool $show_result_immediately
 * @property int $max_tab_switches
 * @property string $status
 * @property int|null $created_by
 */
#[Fillable([
    'title',
    'academic_period_id',
    'question_bank_id',
    'subject_id',
    'class_id',
    'duration_minutes',
    'start_at',
    'end_at',
    'token',
    'shuffle_questions',
    'shuffle_options',
    'show_result_immediately',
    'max_tab_switches',
    'status',
    'created_by',
])]
class CbtExam extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'show_result_immediately' => 'boolean',
            'max_tab_switches' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    /**
     * @return BelongsTo<QuestionBank, $this>
     */
    public function questionBank(): BelongsTo
    {
        return $this->belongsTo(QuestionBank::class, 'question_bank_id');
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<CbtExamAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(CbtExamAttempt::class, 'cbt_exam_id');
    }
}
