<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Packaging extends Model
{
    use HasEncryptedId, SoftDeletes;

    protected $fillable = [
        'packaging_type_id',
        'code',
        'name',
        'description',
        'size',
        'material',
        'image',
        'is_reusable',
        'is_returnable',
        'is_deposit_required',
        'deposit_amount',
        'cost_price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_reusable' => 'boolean',
            'is_returnable' => 'boolean',
            'is_deposit_required' => 'boolean',
            'deposit_amount' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function packagingType(): BelongsTo
    {
        return $this->belongsTo(PackagingType::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(PackagingStock::class);
    }

    public function depositLedgers(): HasMany
    {
        return $this->hasMany(DepositLedger::class);
    }
}
