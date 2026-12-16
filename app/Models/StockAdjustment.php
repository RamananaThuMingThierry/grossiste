<?php

namespace App\Models;

use App\Enums\StockAdjustmentStatus;
use App\Enums\StockAdjustmentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockAdjustment extends Model
{
    use HasEncryptedId;

    protected $fillable = [
        'reference', 'warehouse_id', 'stock_inventory_id', 'type', 'status', 'adjustment_date', 'reason',
        'notes', 'created_by', 'validated_by', 'validated_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => StockAdjustmentType::class,
            'status' => StockAdjustmentStatus::class,
            'adjustment_date' => 'date',
            'validated_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class)->withTrashed();
    }

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(StockInventory::class, 'stock_inventory_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockAdjustmentItem::class);
    }

    public function canBeManagedFromProduct(): bool
    {
        return (int) $this->items_count === 1 && $this->stock_inventory_id === null && $this->type !== StockAdjustmentType::INVENTORY;
    }
}
