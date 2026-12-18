<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplierInvoiceItem extends Model
{
    use HasEncryptedId;

    protected $fillable = [
        'supplier_invoice_id', 'product_id', 'purchase_order_item_id', 'description', 'accounting_reference',
        'quantity', 'unit_price', 'subtotal', 'discount_amount', 'tax_rate', 'tax_amount', 'total_amount', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'quantity' => 'decimal:6',
            'unit_price' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function supplierInvoice(): BelongsTo
    {
        return $this->belongsTo(SupplierInvoice::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function purchaseOrderItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class);
    }

    public function creditNoteItems(): HasMany
    {
        return $this->hasMany(SupplierCreditNoteItem::class);
    }
}
