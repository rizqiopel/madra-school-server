<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string $category
 * @property int|null $classification_id
 * @property string $subject_template
 * @property string $body_template
 * @property array<int, string>|null $variables_json
 * @property bool $is_service_available
 * @property string $target_role
 * @property bool $is_active
 */
#[Fillable([
    'code',
    'name',
    'category',
    'classification_id',
    'subject_template',
    'body_template',
    'variables_json',
    'is_service_available',
    'target_role',
    'is_active',
])]
class LetterTemplate extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'variables_json' => 'array',
            'is_service_available' => 'boolean',
            'is_active' => 'boolean',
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
     * @return HasMany<OutgoingLetter, $this>
     */
    public function outgoingLetters(): HasMany
    {
        return $this->hasMany(OutgoingLetter::class, 'template_id');
    }

    /**
     * @return HasMany<LetterRequest, $this>
     */
    public function requests(): HasMany
    {
        return $this->hasMany(LetterRequest::class, 'template_id');
    }
}
