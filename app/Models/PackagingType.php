<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PackagingType extends Model
{
    use HasEncryptedId, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'description',
        'is_reusable',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_reusable' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
