<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $item_id
 * @property Carbon $maintenance_date
 * @property string $description
 * @property float $cost
 * @property string|null $vendor
 * @property string $condition_after
 * @property int|null $recorded_by
 */
#[Fillable([
    'item_id',
    'maintenance_date',
    'description',
    'cost',
    'vendor',
    'condition_after',
    'recorded_by',
])]
class InventoryMaintenance extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'maintenance_date' => 'date:Y-m-d',
            'cost' => 'float',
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
