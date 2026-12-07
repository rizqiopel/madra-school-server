<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $fund_id
 * @property int|null $academic_period_id
 * @property string $type
 * @property string $category
 * @property Carbon $transaction_date
 * @property float $amount
 * @property string|null $reference_number
 * @property string $description
 * @property string|null $receipt_path
 * @property string|null $receipt_name
 * @property int|null $created_by
 */
#[Fillable([
    'fund_id',
    'academic_period_id',
    'type',
    'category',
    'transaction_date',
    'amount',
    'reference_number',
    'description',
    'receipt_path',
    'receipt_name',
    'created_by',
])]
class FinanceTransaction extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'transaction_date' => 'date:Y-m-d',
            'amount' => 'float',
        ];
    }

    /**
     * @return BelongsTo<FinanceFund, $this>
     */
    public function fund(): BelongsTo
    {
        return $this->belongsTo(FinanceFund::class, 'fund_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
