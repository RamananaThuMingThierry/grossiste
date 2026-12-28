<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CashRegister extends Model
{
    use HasEncryptedId, SoftDeletes;

    protected $fillable = [
        'warehouse_id', 'code', 'name', 'description', 'location', 'currency',
        'requires_closing_validation', 'blind_count_enabled', 'is_active', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'requires_closing_validation' => 'boolean',
            'blind_count_enabled' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(CashSession::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'cash_register_users')
            ->using(CashRegisterUser::class)
            ->withPivot(['is_active', 'assigned_by', 'assigned_at'])
            ->withTimestamps();
    }
}
