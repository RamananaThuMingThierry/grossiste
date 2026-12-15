<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class WarehouseUser extends Pivot
{
    use HasEncryptedId;

    protected $table = 'warehouse_users';

    public $incrementing = true;

    protected $fillable = [
        'warehouse_id',
        'user_id',
        'is_default',
        'is_active',
        'assigned_by',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
