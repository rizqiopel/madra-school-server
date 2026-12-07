<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string $type
 * @property float $opening_balance
 * @property string|null $description
 * @property bool $is_active
 */
#[Fillable([
    'code',
    'name',
    'type',
    'opening_balance',
    'description',
    'is_active',
])]
class FinanceFund extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opening_balance' => 'float',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<FinanceTransaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(FinanceTransaction::class, 'fund_id');
    }
}
