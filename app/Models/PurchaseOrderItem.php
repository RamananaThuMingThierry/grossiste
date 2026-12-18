<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrderItem extends Model
{
    use HasEncryptedId;

    protected $fillable = [
        'purchase_order_id', 'line_type', 'product_id', 'product_unit_id', 'item_reference',
        'product_name', 'description', 'document_unit', 'conversion_factor', 'document_quantity',
        'base_quantity', 'document_unit_cost', 'document_amount', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'document_quantity' => 'decimal:6',
            'conversion_factor' => 'decimal:6',
            'base_quantity' => 'decimal:6',
            'document_unit_cost' => 'decimal:2',
            'document_amount' => 'decimal:2',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)
            ->withTrashed();
    }

    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class)
            ->withTrashed();
    }

    public function goodsReceiptItems(): HasMany
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }
}
