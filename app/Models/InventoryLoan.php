<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $item_id
 * @property int|null $borrower_user_id
 * @property string $borrower_name
 * @property int $quantity
 * @property Carbon $borrowed_at
 * @property Carbon|null $due_at
 * @property Carbon|null $returned_at
 * @property string $status
 * @property string|null $notes
 * @property int|null $recorded_by
 */
#[Fillable([
    'item_id',
    'borrower_user_id',
    'borrower_name',
    'quantity',
    'borrowed_at',
    'due_at',
    'returned_at',
    'status',
    'notes',
    'recorded_by',
])]
class InventoryLoan extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'borrowed_at' => 'date:Y-m-d',
            'due_at' => 'date:Y-m-d',
            'returned_at' => 'date:Y-m-d',
        ];
    }

    /**
     * @return BelongsTo<InventoryItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id');
    }
}
