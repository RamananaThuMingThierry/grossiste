<?php

namespace App\Models;

use App\Enums\StockInventoryStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockInventory extends Model
{
    use HasEncryptedId;

    protected $fillable = [
        'reference', 'warehouse_id', 'name', 'type', 'status', 'inventory_date', 'started_at', 'created_by', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => StockInventoryStatus::class,
            'inventory_date' => 'date',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'validated_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class)->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockInventoryItem::class);
    }
}
