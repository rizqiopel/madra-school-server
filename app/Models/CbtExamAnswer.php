<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $attempt_id
 * @property int $question_id
 * @property string|null $answer_text
 * @property bool|null $is_correct
 * @property float|null $score_awarded
 */
#[Fillable([
    'attempt_id',
    'question_id',
    'answer_text',
    'is_correct',
    'score_awarded',
])]
class CbtExamAnswer extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
            'score_awarded' => 'float',
        ];
    }

    /**
     * @return BelongsTo<CbtExamAttempt, $this>
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(CbtExamAttempt::class, 'attempt_id');
    }

    /**
     * @return BelongsTo<Question, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class, 'question_id');
    }
}
