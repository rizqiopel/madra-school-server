<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $assignment_id
 * @property int $student_id
 * @property string|null $submission_text
 * @property string|null $file_path
 * @property string|null $file_name
 * @property Carbon $submitted_at
 * @property float|null $score
 * @property string|null $feedback
 * @property int|null $graded_by
 * @property Carbon|null $graded_at
 */
#[Fillable([
    'assignment_id',
    'student_id',
    'submission_text',
    'file_path',
    'file_name',
    'submitted_at',
    'score',
    'feedback',
    'graded_by',
    'graded_at',
])]
class LmsSubmission extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'score' => 'float',
            'graded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<LmsAssignment, $this>
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(LmsAssignment::class, 'assignment_id');
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}
