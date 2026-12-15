<?php

namespace App\Models;

use App\Enums\PackagingInventoryStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PackagingInventory extends Model
{
    use HasEncryptedId;

    protected $fillable = [
        'reference',
        'warehouse_id',
        'status',
        'inventory_date',
        'started_at',
        'completed_at',
        'validated_at',
        'cancelled_at',
        'created_by',
        'validated_by',
        'cancelled_by',
        'notes',
        'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => PackagingInventoryStatus::class,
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
        return $this->hasMany(PackagingInventoryItem::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function validatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by')->withTrashed();
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by')->withTrashed();
    }
}
