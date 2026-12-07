<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $title
 * @property int $subject_id
 * @property string|null $grade_level
 * @property string|null $description
 * @property int|null $created_by
 */
#[Fillable([
    'title',
    'subject_id',
    'grade_level',
    'description',
    'created_by',
])]
class QuestionBank extends Model
{
    use SoftDeletes;

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<Question, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'question_bank_id')->orderBy('order_index')->orderBy('id');
    }

    /**
     * @return HasMany<CbtExam, $this>
     */
    public function exams(): HasMany
    {
        return $this->hasMany(CbtExam::class, 'question_bank_id');
    }
}
