<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class CashRegisterUser extends Pivot
{
    use HasEncryptedId;

    protected $table = 'cash_register_users';

    public $incrementing = true;

    protected $fillable = ['cash_register_id', 'user_id', 'is_active', 'assigned_by', 'assigned_at'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'assigned_at' => 'datetime'];
    }
}
