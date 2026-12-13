<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * @property int $id
 * @property string $full_name
 * @property string|null $nik
 * @property string|null $phone
 * @property string|null $occupation
 * @property string|null $address
 * @property-read Pivot|null $pivot
 */
#[Fillable([
    'full_name',
    'nik',
    'phone',
    'occupation',
    'address',
])]
class Guardian extends Model
{
    /**
     * @return BelongsToMany<Student, $this>
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'student_guardians')
            ->withPivot(['relationship', 'is_primary'])
            ->withTimestamps();
    }
}
