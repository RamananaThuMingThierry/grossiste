<?php

namespace App\Models;

use App\Enums\CashSessionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashSession extends Model
{
    use HasEncryptedId;

    protected $fillable = [
        'reference', 'cash_register_id', 'user_id', 'currency', 'status', 'opening_amount', 'opened_at',
        'opened_by', 'opening_notes', 'total_cash_in', 'total_cash_out', 'expected_amount', 'counted_amount',
        'difference_amount', 'closing_requested_at', 'closing_requested_by', 'closed_at', 'closed_by',
        'closing_notes', 'validated_at', 'validated_by', 'cancelled_at', 'cancelled_by', 'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'opening_amount' => 'decimal:2',
            'total_cash_in' => 'decimal:2',
            'total_cash_out' => 'decimal:2',
            'expected_amount' => 'decimal:2',
            'counted_amount' => 'decimal:2',
            'difference_amount' => 'decimal:2',
            'status' => CashSessionStatus::class,
            'opened_at' => 'datetime',
            'closing_requested_at' => 'datetime',
            'closed_at' => 'datetime',
            'validated_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function cashRegister(): BelongsTo
    {
        return $this->belongsTo(CashRegister::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function openedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by')->withTrashed();
    }

    public function closingRequestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closing_requested_by')->withTrashed();
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by')->withTrashed();
    }

    public function validatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by')->withTrashed();
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by')->withTrashed();
    }

    public function movements(): HasMany
    {
        return $this->hasMany(CashMovement::class);
    }

    public function counts(): HasMany
    {
        return $this->hasMany(CashSessionCount::class);
    }

    public function paymentSummaries(): HasMany
    {
        return $this->hasMany(CashSessionPaymentSummary::class);
    }
}
