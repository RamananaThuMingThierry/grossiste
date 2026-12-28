<?php

namespace App\Models;

use App\Enums\CashDenominationType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashDenomination extends Model
{
    use HasEncryptedId;

    protected $fillable = ['currency', 'name', 'value', 'type', 'image', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['value' => 'decimal:2', 'type' => CashDenominationType::class, 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function countItems(): HasMany
    {
        return $this->hasMany(CashSessionCountItem::class);
    }
}
