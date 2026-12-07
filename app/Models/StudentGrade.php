<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $academic_period_id
 * @property int $class_id
 * @property int $subject_id
 * @property int $student_id
 * @property float|null $formative_score
 * @property float|null $midterm_score
 * @property float|null $final_score
 * @property float $final_grade
 * @property string $predicate
 * @property string|null $competency_note
 * @property int|null $recorded_by
 */
#[Fillable([
    'academic_period_id',
    'class_id',
    'subject_id',
    'student_id',
    'formative_score',
    'midterm_score',
    'final_score',
    'final_grade',
    'predicate',
    'competency_note',
    'recorded_by',
])]
class StudentGrade extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'formative_score' => 'float',
            'midterm_score' => 'float',
            'final_score' => 'float',
            'final_grade' => 'float',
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
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
