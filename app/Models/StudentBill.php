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
 * @property string $bill_number
 * @property int $student_id
 * @property int|null $class_id
 * @property int|null $academic_period_id
 * @property int $fee_type_id
 * @property string|null $billing_month
 * @property string $title
 * @property float $amount
 * @property float $discount_amount
 * @property float $paid_amount
 * @property Carbon|null $due_date
 * @property string $status
 * @property int|null $created_by
 */
#[Fillable([
    'bill_number',
    'student_id',
    'class_id',
    'academic_period_id',
    'fee_type_id',
    'billing_month',
    'title',
    'amount',
    'discount_amount',
    'paid_amount',
    'due_date',
    'status',
    'created_by',
])]
class StudentBill extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'discount_amount' => 'float',
            'paid_amount' => 'float',
            'due_date' => 'date:Y-m-d',
        ];
    }

    public function netAmount(): float
    {
        return max(0.0, $this->amount - $this->discount_amount);
    }

    public function remainingAmount(): float
    {
        return max(0.0, $this->netAmount() - $this->paid_amount);
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    /**
     * @return BelongsTo<StudentFeeType, $this>
     */
    public function feeType(): BelongsTo
    {
        return $this->belongsTo(StudentFeeType::class, 'fee_type_id');
    }

    /**
     * @return HasMany<StudentPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(StudentPayment::class, 'bill_id');
    }
}
