<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductBarcode extends Model
{
    use HasEncryptedId, SoftDeletes;

    protected $fillable = [
        'product_unit_id',
        'barcode',
        'type',
        'is_primary',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'product_unit_id' => 'integer',
            'is_primary' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class)->withTrashed();
    }
}
