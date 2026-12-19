<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerInvoiceItem extends Model
{
    use HasEncryptedId;

    protected $fillable = ['customer_invoice_id', 'sales_order_item_id', 'line_type', 'product_id', 'product_unit_id', 'item_reference', 'product_name', 'description', 'accounting_reference', 'document_unit', 'conversion_factor', 'document_quantity', 'base_quantity', 'document_unit_price', 'subtotal', 'discount_amount', 'tax_rate', 'tax_amount', 'total_amount', 'notes'];

    protected function casts(): array
    {
        return ['conversion_factor' => 'decimal:6', 'document_quantity' => 'decimal:6', 'base_quantity' => 'decimal:6', 'document_unit_price' => 'decimal:2', 'subtotal' => 'decimal:2', 'discount_amount' => 'decimal:2', 'tax_rate' => 'decimal:2', 'tax_amount' => 'decimal:2', 'total_amount' => 'decimal:2'];
    }

    public function customerInvoice(): BelongsTo
    {
        return $this->belongsTo(CustomerInvoice::class);
    }

    public function salesOrderItem(): BelongsTo
    {
        return $this->belongsTo(SalesOrderItem::class)->withTrashed();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class)->withTrashed();
    }
}
