<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stock extends Model
{
    use HasEncryptedId;

    protected $fillable = [
        'product_id',
        'warehouse_id',
        'quantity',
        'damaged_quantity',
        'minimum_quantity',
        'maximum_quantity',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:6',
            'damaged_quantity' => 'decimal:6',
            'minimum_quantity' => 'decimal:6',
            'maximum_quantity' => 'decimal:6',
            'average_cost' => 'decimal:2',
            'last_movement_at' => 'datetime',
            'last_counted_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class)->withTrashed();
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function version(): string
    {
        return hash('sha256', json_encode($this->only([
            'id', 'quantity', 'damaged_quantity', 'minimum_quantity', 'maximum_quantity', 'updated_at',
        ]), JSON_THROW_ON_ERROR));
    }
}
