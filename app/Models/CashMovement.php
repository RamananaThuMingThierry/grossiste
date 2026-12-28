<?php

namespace App\Models;

use App\Enums\CashMovementDirection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CashMovement extends Model
{
    use HasEncryptedId;

    protected $fillable = [
        'reference', 'cash_session_id', 'cash_movement_type_id', 'payment_method_id', 'direction', 'amount', 'currency',
        'document_reference', 'external_reference', 'description', 'reason', 'attachment', 'reversal_of_id', 'occurred_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'direction' => CashMovementDirection::class,
            'amount' => 'decimal:2',
            'occurred_at' => 'datetime',
        ];
    }

    public function cashSession(): BelongsTo
    {
        return $this->belongsTo(CashSession::class);
    }

    public function cashMovementType(): BelongsTo
    {
        return $this->belongsTo(CashMovementType::class)->withTrashed();
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class)->withTrashed();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }

    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reversal_of_id');
    }
}
