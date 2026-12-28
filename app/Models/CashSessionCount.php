<?php

namespace App\Models;

use App\Enums\CashCountStatus;
use App\Enums\CashCountType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashSessionCount extends Model
{
    use HasEncryptedId;

    protected $fillable = ['reference', 'cash_session_id', 'type', 'status', 'currency', 'expected_amount', 'counted_amount', 'difference_amount', 'is_blind_count', 'notes', 'counted_by', 'counted_at', 'verified_by', 'verified_at'];

    protected function casts(): array
    {
        return ['type' => CashCountType::class, 'status' => CashCountStatus::class, 'expected_amount' => 'decimal:2', 'counted_amount' => 'decimal:2', 'difference_amount' => 'decimal:2', 'is_blind_count' => 'boolean', 'counted_at' => 'datetime', 'verified_at' => 'datetime'];
    }

    public function cashSession(): BelongsTo
    {
        return $this->belongsTo(CashSession::class);
    }

    public function counter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counted_by')->withTrashed();
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by')->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(CashSessionCountItem::class);
    }
}
