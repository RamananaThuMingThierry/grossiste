<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Stock extends Model
{
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:6',
            'damaged_quantity' => 'decimal:6',
            'minimum_quantity' => 'decimal:6',
            'maximum_quantity' => 'decimal:6',
            'last_counted_at' => 'datetime',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class)->withTrashed();
    }
}
