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
 * @property int $subject_id
 * @property int|null $class_id
 * @property string $instructions
 * @property Carbon|null $due_at
 * @property int $max_score
 * @property string|null $attachment_path
 * @property string|null $attachment_name
 * @property int|null $created_by
 */
#[Fillable([
    'title',
    'academic_period_id',
    'subject_id',
    'class_id',
    'instructions',
    'due_at',
    'max_score',
    'attachment_path',
    'attachment_name',
    'created_by',
])]
class LmsAssignment extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'max_score' => 'integer',
        ];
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
     * @return HasMany<LmsSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(LmsSubmission::class, 'assignment_id');
    }
}
