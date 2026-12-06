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
 * @property int|null $sequence_number
 * @property int|null $sequence_year
 * @property string|null $letter_number
 * @property Carbon $letter_date
 * @property int|null $classification_id
 * @property int|null $template_id
 * @property string $recipient
 * @property string $subject
 * @property string $body_html
 * @property array<string, mixed>|null $metadata_json
 * @property string $status
 * @property string|null $signed_by_name
 * @property string|null $signed_by_nip
 * @property string|null $signed_by_title
 * @property string|null $verification_token
 * @property string|null $attachment_path
 * @property string|null $attachment_name
 * @property int|null $archive_document_id
 * @property int|null $created_by
 */
#[Fillable([
    'sequence_number',
    'sequence_year',
    'letter_number',
    'letter_date',
    'classification_id',
    'template_id',
    'recipient',
    'subject',
    'body_html',
    'metadata_json',
    'status',
    'signed_by_name',
    'signed_by_nip',
    'signed_by_title',
    'verification_token',
    'attachment_path',
    'attachment_name',
    'archive_document_id',
    'created_by',
])]
class OutgoingLetter extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sequence_number' => 'integer',
            'sequence_year' => 'integer',
            'letter_date' => 'date:Y-m-d',
            'metadata_json' => 'array',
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
     * @return BelongsTo<LetterTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(LetterTemplate::class, 'template_id');
    }

    /**
     * @return BelongsTo<Document, $this>
     */
    public function archiveDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'archive_document_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<LetterRequest, $this>
     */
    public function requests(): HasMany
    {
        return $this->hasMany(LetterRequest::class, 'outgoing_letter_id');
    }

    /**
     * @return HasMany<SchoolAgenda, $this>
     */
    public function agendas(): HasMany
    {
        return $this->hasMany(SchoolAgenda::class, 'outgoing_letter_id');
    }
}
