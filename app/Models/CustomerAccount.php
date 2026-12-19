<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerAccount extends Model
{
    use HasEncryptedId;

    protected $fillable = ['customer_id', 'currency', 'balance', 'last_movement_at', 'is_active'];

    protected function casts(): array
    {
        return ['balance' => 'decimal:2', 'last_movement_at' => 'datetime', 'is_active' => 'boolean'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(CustomerAccountMovement::class);
    }
}
