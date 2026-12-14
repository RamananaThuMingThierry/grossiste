<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Unit extends Model
{
    use HasEncryptedId, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'symbol',
        'description',
        'allows_decimal',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'allows_decimal' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
