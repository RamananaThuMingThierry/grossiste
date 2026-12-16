<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    use HasEncryptedId;

    protected $fillable = [
        'product_unit_id',
        'path',
        'disk',
        'original_name',
        'mime_type',
        'size',
        'alt_text',
        'is_primary',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'product_unit_id' => 'integer',
            'is_primary' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class)->withTrashed();
    }
}
