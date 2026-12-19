<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerReturnItem extends Model
{
    use HasEncryptedId;

    protected $fillable = ['customer_return_id', 'delivery_note_item_id', 'customer_invoice_item_id', 'description', 'document_unit', 'document_quantity', 'document_amount', 'condition', 'reason', 'observations'];

    protected function casts(): array
    {
        return ['document_quantity' => 'decimal:6', 'document_amount' => 'decimal:2'];
    }

    public function customerReturn(): BelongsTo
    {
        return $this->belongsTo(CustomerReturn::class);
    }

    public function deliveryNoteItem(): BelongsTo
    {
        return $this->belongsTo(DeliveryNoteItem::class);
    }

    public function customerInvoiceItem(): BelongsTo
    {
        return $this->belongsTo(CustomerInvoiceItem::class);
    }
}
