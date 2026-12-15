<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackagingStock extends Model
{
    protected $fillable = [
        'warehouse_id',
        'packaging_id',
        'full_quantity',
        'empty_quantity',
        'damaged_quantity',
        'minimum_quantity',
        'last_counted_at',
    ];

    protected function casts(): array
    {
        return [
            'full_quantity' => 'integer',
            'empty_quantity' => 'integer',
            'damaged_quantity' => 'integer',
            'minimum_quantity' => 'integer',
            'last_counted_at' => 'datetime',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function packaging(): BelongsTo
    {
        return $this->belongsTo(Packaging::class);
    }
}
