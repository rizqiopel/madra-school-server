<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $request_number
 * @property int $template_id
 * @property int $requester_user_id
 * @property int|null $student_id
 * @property int|null $teacher_id
 * @property string $purpose
 * @property array<string, mixed>|null $payload_json
 * @property string $status
 * @property string|null $rejection_reason
 * @property int|null $processed_by
 * @property Carbon|null $processed_at
 * @property int|null $outgoing_letter_id
 */
#[Fillable([
    'request_number',
    'template_id',
    'requester_user_id',
    'student_id',
    'teacher_id',
    'purpose',
    'payload_json',
    'status',
    'rejection_reason',
    'processed_by',
    'processed_at',
    'outgoing_letter_id',
])]
class LetterRequest extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload_json' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<LetterTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(LetterTemplate::class, 'template_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_user_id');
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * @return BelongsTo<Teacher, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /**
     * @return BelongsTo<OutgoingLetter, $this>
     */
    public function outgoingLetter(): BelongsTo
    {
        return $this->belongsTo(OutgoingLetter::class, 'outgoing_letter_id');
    }
}
