<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerAccountMovement extends Model
{
    use HasEncryptedId;

    protected $fillable = [
        'reference', 'customer_account_id', 'type', 'debit', 'credit', 'balance_before', 'balance_after',
        'document_reference', 'description', 'notes', 'occurred_at', 'created_by',
    ];

    protected function casts(): array
    {
        return ['debit' => 'decimal:2', 'credit' => 'decimal:2', 'balance_before' => 'decimal:2', 'balance_after' => 'decimal:2', 'occurred_at' => 'datetime'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(CustomerAccount::class, 'customer_account_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
