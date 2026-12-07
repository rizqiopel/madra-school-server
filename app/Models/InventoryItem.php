<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string $category
 * @property int|null $location_id
 * @property int $quantity
 * @property string $unit
 * @property string $condition
 * @property int|null $acquisition_year
 * @property string|null $funding_source
 * @property float $unit_value
 * @property string|null $notes
 */
#[Fillable([
    'code',
    'name',
    'category',
    'location_id',
    'quantity',
    'unit',
    'condition',
    'acquisition_year',
    'funding_source',
    'unit_value',
    'notes',
])]
class InventoryItem extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'acquisition_year' => 'integer',
            'unit_value' => 'float',
        ];
    }

    /**
     * @return BelongsTo<InventoryLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(InventoryLocation::class, 'location_id');
    }

    /**
     * @return HasMany<InventoryLoan, $this>
     */
    public function loans(): HasMany
    {
        return $this->hasMany(InventoryLoan::class, 'item_id');
    }

    /**
     * @return HasMany<InventoryMaintenance, $this>
     */
    public function maintenances(): HasMany
    {
        return $this->hasMany(InventoryMaintenance::class, 'item_id');
    }
}
