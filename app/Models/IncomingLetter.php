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
 * @property int $agenda_sequence
 * @property int $agenda_year
 * @property string $agenda_number
 * @property string $letter_number
 * @property Carbon $letter_date
 * @property Carbon $received_date
 * @property string $sender
 * @property string $subject
 * @property string|null $summary
 * @property string $urgency
 * @property int|null $classification_id
 * @property string $status
 * @property string|null $file_path
 * @property string|null $file_name
 * @property string|null $mime_type
 * @property int|null $file_size
 * @property int|null $created_by
 */
#[Fillable([
    'agenda_sequence',
    'agenda_year',
    'agenda_number',
    'letter_number',
    'letter_date',
    'received_date',
    'sender',
    'subject',
    'summary',
    'urgency',
    'classification_id',
    'status',
    'file_path',
    'file_name',
    'mime_type',
    'file_size',
    'created_by',
])]
class IncomingLetter extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'agenda_sequence' => 'integer',
            'agenda_year' => 'integer',
            'letter_date' => 'date:Y-m-d',
            'received_date' => 'date:Y-m-d',
            'file_size' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<LetterClassification, $this>
     */
    public function classification(): BelongsTo
    {
        return $this->belongsTo(LetterClassification::class, 'classification_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<LetterDisposition, $this>
     */
    public function dispositions(): HasMany
    {
        return $this->hasMany(LetterDisposition::class, 'incoming_letter_id');
    }

    /**
     * @return HasMany<SchoolAgenda, $this>
     */
    public function agendas(): HasMany
    {
        return $this->hasMany(SchoolAgenda::class, 'incoming_letter_id');
    }
}
