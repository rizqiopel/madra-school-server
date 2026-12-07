<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $receipt_number
 * @property int $bill_id
 * @property int $student_id
 * @property Carbon $payment_date
 * @property float $amount
 * @property string $method
 * @property string|null $note
 * @property int|null $finance_transaction_id
 * @property int|null $received_by
 */
#[Fillable([
    'receipt_number',
    'bill_id',
    'student_id',
    'payment_date',
    'amount',
    'method',
    'note',
    'finance_transaction_id',
    'received_by',
])]
class StudentPayment extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payment_date' => 'date:Y-m-d',
            'amount' => 'float',
        ];
    }

    /**
     * @return BelongsTo<StudentBill, $this>
     */
    public function bill(): BelongsTo
    {
        return $this->belongsTo(StudentBill::class, 'bill_id');
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
