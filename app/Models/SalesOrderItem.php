<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesOrderItem extends Model
{
    use HasEncryptedId;

    protected $fillable = [
        'sales_order_id', 'line_type', 'product_id', 'product_unit_id', 'item_reference', 'product_name', 'description',
        'document_unit', 'conversion_factor', 'document_quantity', 'base_quantity', 'document_unit_price', 'subtotal',
        'discount_amount', 'tax_rate', 'tax_amount', 'total_amount', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'document_quantity' => 'decimal:6',
            'conversion_factor' => 'decimal:6',
            'base_quantity' => 'decimal:6',
            'document_unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class)->withTrashed();
    }

    public function deliveryNoteItems(): HasMany
    {
        return $this->hasMany(DeliveryNoteItem::class);
    }
}
