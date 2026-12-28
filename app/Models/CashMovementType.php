<?php

namespace App\Models;

use App\Enums\CashMovementDirection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CashMovementType extends Model
{
    use HasEncryptedId, SoftDeletes;

    protected $fillable = [
        'code', 'name', 'direction', 'description', 'requires_reason', 'requires_attachment', 'is_system', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'direction' => CashMovementDirection::class,
            'requires_reason' => 'boolean',
            'requires_attachment' => 'boolean',
            'is_system' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function movements(): HasMany
    {
        return $this->hasMany(CashMovement::class);
    }
}
