<?php

namespace App\Models;

use App\Enums\PackagingCondition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackagingInventoryItem extends Model
{
    use HasEncryptedId;

    protected $fillable = [
        'packaging_inventory_id',
        'packaging_id',
        'condition',
        'expected_quantity',
        'counted_quantity',
        'unit_cost',
        'counted_by',
        'counted_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'condition' => PackagingCondition::class,
            'expected_quantity' => 'integer',
            'counted_quantity' => 'integer',
            'unit_cost' => 'decimal:2',
            'counted_at' => 'datetime',
        ];
    }

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(PackagingInventory::class, 'packaging_inventory_id');
    }

    public function packaging(): BelongsTo
    {
        return $this->belongsTo(Packaging::class)->withTrashed();
    }

    public function countedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counted_by')->withTrashed();
    }
}
