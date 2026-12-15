<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasEncryptedId, SoftDeletes;

    protected $fillable = [
        'category_id',
        'brand_id',
        'base_unit_id',
        'code',
        'name',
        'slug',
        'description',
        'reference',
        'image',
        'track_stock',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'track_stock' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function baseProductUnit(): HasOne
    {
        return $this->hasOne(ProductUnit::class)->where('is_base', true);
    }

    public function baseUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'base_unit_id')->withTrashed();
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class)->withTrashed();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class)->withTrashed();
    }
}
