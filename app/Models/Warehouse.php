<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Warehouse extends Model
{
    use HasEncryptedId, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'description',
        'address',
        'city',
        'phone',
        'email',
        'is_main',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_main' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
