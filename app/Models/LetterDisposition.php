<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $incoming_letter_id
 * @property int|null $from_user_id
 * @property int $to_user_id
 * @property string $instruction
 * @property string $urgency
 * @property Carbon|null $due_date
 * @property string $status
 * @property string|null $completion_note
 * @property Carbon|null $completed_at
 */
#[Fillable([
    'incoming_letter_id',
    'from_user_id',
    'to_user_id',
    'instruction',
    'urgency',
    'due_date',
    'status',
    'completion_note',
    'completed_at',
])]
class LetterDisposition extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_date' => 'date:Y-m-d',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<IncomingLetter, $this>
     */
    public function incomingLetter(): BelongsTo
    {
        return $this->belongsTo(IncomingLetter::class, 'incoming_letter_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }
}
