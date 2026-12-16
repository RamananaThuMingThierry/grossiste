<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductPrice extends Model
{
    use HasEncryptedId;

    protected $fillable = [
        'warehouse_id',
        'purchase_price',
        'reference_price',
        'currency',
        'effective_at',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:2',
            'reference_price' => 'decimal:2',
            'effective_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function history(): HasMany
    {
        return $this->hasMany(ProductPriceHistory::class);
    }

    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class)->withTrashed();
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class)->withTrashed();
    }
}
