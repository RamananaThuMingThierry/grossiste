<?php

namespace App\Models;

use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockInventoryItem extends Model
{
    protected $fillable = [
        'product_id', 'expected_quantity', 'expected_damaged_quantity', 'counted_quantity', 'damaged_quantity',
        'unit_cost', 'counted_by', 'counted_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'expected_quantity' => 'decimal:6',
            'expected_damaged_quantity' => 'decimal:6',
            'counted_quantity' => 'decimal:6',
            'damaged_quantity' => 'decimal:6',
            'unit_cost' => 'decimal:2',
            'counted_at' => 'datetime',
        ];
    }

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(StockInventory::class, 'stock_inventory_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function variance(): ?string
    {
        return $this->counted_quantity === null
            ? null
            : (string) BigDecimal::of($this->counted_quantity)->minus($this->expected_quantity);
    }

    public function damagedVariance(): ?string
    {
        return $this->damaged_quantity === null || $this->expected_damaged_quantity === null
            ? null
            : (string) BigDecimal::of($this->damaged_quantity)->minus($this->expected_damaged_quantity);
    }
}
