<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property bool $is_active
 */
#[Fillable([
    'code',
    'name',
    'description',
    'is_active',
])]
class LetterClassification extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<LetterTemplate, $this>
     */
    public function templates(): HasMany
    {
        return $this->hasMany(LetterTemplate::class, 'classification_id');
    }

    /**
     * @return HasMany<IncomingLetter, $this>
     */
    public function incomingLetters(): HasMany
    {
        return $this->hasMany(IncomingLetter::class, 'classification_id');
    }

    /**
     * @return HasMany<OutgoingLetter, $this>
     */
    public function outgoingLetters(): HasMany
    {
        return $this->hasMany(OutgoingLetter::class, 'classification_id');
    }
}
