<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductPackaging extends Model
{
    use HasEncryptedId;

    protected $fillable = [
        'packaging_id',
        'quantity_per_packaging',
        'description',
        'is_primary',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'packaging_id' => 'integer',
            'quantity_per_packaging' => 'decimal:6',
            'is_primary' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function packaging(): BelongsTo
    {
        return $this->belongsTo(Packaging::class)->withTrashed();
    }
}
