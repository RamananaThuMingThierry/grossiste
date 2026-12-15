<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DepositLedger extends Model
{
    use HasEncryptedId;

    protected $fillable = [
        'packaging_id',
        'previous_amount',
        'new_amount',
        'effective_at',
        'changed_by',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'previous_amount' => 'decimal:2',
            'new_amount' => 'decimal:2',
            'effective_at' => 'datetime',
        ];
    }

    public function packaging(): BelongsTo
    {
        return $this->belongsTo(Packaging::class)->withTrashed();
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by')->withTrashed();
    }
}
