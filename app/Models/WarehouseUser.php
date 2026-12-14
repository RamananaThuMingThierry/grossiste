<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WarehouseUser extends Model
{
    use HasEncryptedId;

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
