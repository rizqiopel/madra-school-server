<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property float $default_amount
 * @property string $frequency
 * @property int|null $default_fund_id
 * @property bool $is_active
 */
#[Fillable([
    'code',
    'name',
    'default_amount',
    'frequency',
    'default_fund_id',
    'is_active',
])]
class StudentFeeType extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_amount' => 'float',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<FinanceFund, $this>
     */
    public function defaultFund(): BelongsTo
    {
        return $this->belongsTo(FinanceFund::class, 'default_fund_id');
    }
}
