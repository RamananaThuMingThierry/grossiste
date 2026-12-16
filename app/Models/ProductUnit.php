<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductUnit extends Model
{
    use HasEncryptedId, SoftDeletes;

    protected $fillable = [
        'unit_id',
        'code',
        'name',
        'conversion_factor',
        'description',
        'is_base',
        'is_default',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'conversion_factor' => 'decimal:6',
            'is_base' => 'boolean',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class)->withTrashed();
    }

    public function previewImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)
            ->where('is_active', true)
            ->orderByDesc('is_primary')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(1);
    }

    public function price(): HasOne
    {
        return $this->hasOne(ProductPrice::class)
            ->where('is_active', true)
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('warehouse_id')
                ->orWhereHas('warehouse', fn (Builder $warehouse): Builder => $warehouse->withoutTrashed()->where('is_active', true)))
            ->orderByDesc(Warehouse::query()->select('is_main')->whereColumn('warehouses.id', 'product_prices.warehouse_id'))
            ->orderBy('id');
    }

    public function preferredBarcode(): HasOne
    {
        return $this->hasOne(ProductBarcode::class)
            ->where('is_active', true)
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->limit(1);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(ProductPrice::class);
    }
}
