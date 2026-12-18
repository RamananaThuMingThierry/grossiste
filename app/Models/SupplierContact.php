<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SupplierContact extends Model
{
    use HasEncryptedId, SoftDeletes;

    protected $fillable = [
        'supplier_id', 'first_name', 'last_name', 'position', 'phone', 'secondary_phone',
        'email', 'is_primary', 'is_active', 'notes',
    ];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean', 'is_active' => 'boolean'];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}
