<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductUnit extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'unit_id',
        'is_base',
        'is_default',
    ];

    public function price(): HasOne
    {
        return $this->hasOne(ProductPrice::class);
    }
}
