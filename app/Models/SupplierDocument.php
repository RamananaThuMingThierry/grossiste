<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SupplierDocument extends Model
{
    use HasEncryptedId, SoftDeletes;

    protected $fillable = [
        'supplier_id', 'type', 'name', 'reference', 'path', 'disk', 'original_name',
        'mime_type', 'size', 'issued_at', 'expires_at', 'notes', 'uploaded_by',
    ];

    protected function casts(): array
    {
        return ['issued_at' => 'date', 'expires_at' => 'date', 'size' => 'integer'];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}
