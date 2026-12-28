<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashSessionCountItem extends Model
{
    protected $fillable = ['cash_session_count_id', 'cash_denomination_id', 'denomination_name', 'denomination_value', 'quantity', 'total_amount'];

    protected function casts(): array
    {
        return ['denomination_value' => 'decimal:2', 'quantity' => 'integer', 'total_amount' => 'decimal:2'];
    }

    public function count(): BelongsTo
    {
        return $this->belongsTo(CashSessionCount::class, 'cash_session_count_id');
    }

    public function denomination(): BelongsTo
    {
        return $this->belongsTo(CashDenomination::class, 'cash_denomination_id');
    }
}
