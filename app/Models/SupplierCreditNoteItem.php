<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierCreditNoteItem extends Model
{
    use HasEncryptedId;

    protected $fillable = [
        'supplier_credit_note_id', 'supplier_invoice_item_id', 'description', 'subtotal', 'tax_amount', 'total_amount', 'reason',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function supplierCreditNote(): BelongsTo
    {
        return $this->belongsTo(SupplierCreditNote::class);
    }

    public function supplierInvoiceItem(): BelongsTo
    {
        return $this->belongsTo(SupplierInvoiceItem::class);
    }
}
