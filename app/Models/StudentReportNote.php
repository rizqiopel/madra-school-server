<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $academic_period_id
 * @property int|null $class_id
 * @property int $student_id
 * @property string $attitude_predicate
 * @property string|null $homeroom_note
 * @property array<int, array{name: string, predicate: string}>|null $extracurricular_json
 * @property string $promotion_status
 * @property int|null $recorded_by
 */
#[Fillable([
    'academic_period_id',
    'class_id',
    'student_id',
    'attitude_predicate',
    'homeroom_note',
    'extracurricular_json',
    'promotion_status',
    'recorded_by',
])]
class StudentReportNote extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'extracurricular_json' => 'array',
        ];
    }

    /**
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
