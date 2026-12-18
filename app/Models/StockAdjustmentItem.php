<?php

namespace App\Models;

use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockAdjustmentItem extends Model
{
    protected $fillable = [
        'product_id', 'stock_inventory_item_id', 'quantity_before', 'quantity_after', 'unit_cost', 'reason', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity_before' => 'decimal:6',
            'quantity_after' => 'decimal:6',
            'unit_cost' => 'decimal:2',
        ];
    }

    public function adjustment(): BelongsTo
    {
        return $this->belongsTo(StockAdjustment::class, 'stock_adjustment_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function variance(): BigDecimal
    {
        return BigDecimal::of($this->quantity_after)->minus($this->quantity_before);
    }
}
