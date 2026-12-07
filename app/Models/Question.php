<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $question_bank_id
 * @property string $type
 * @property string $question_text
 * @property array<int, array{key: string, text: string}>|null $options_json
 * @property string|null $correct_answer
 * @property int $points
 * @property int $order_index
 */
#[Fillable([
    'question_bank_id',
    'type',
    'question_text',
    'options_json',
    'correct_answer',
    'points',
    'order_index',
])]
class Question extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'options_json' => 'array',
            'points' => 'integer',
            'order_index' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<QuestionBank, $this>
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(QuestionBank::class, 'question_bank_id');
    }
}
