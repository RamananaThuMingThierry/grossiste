<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierReturnItem extends Model
{
    use HasEncryptedId;

    protected $fillable = [
        'supplier_return_id', 'goods_receipt_item_id', 'product_id', 'product_unit_id', 'item_reference',
        'product_name', 'description', 'document_unit', 'conversion_factor', 'document_quantity',
        'base_quantity', 'unit_cost', 'total_amount', 'reason', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'conversion_factor' => 'decimal:6',
            'document_quantity' => 'decimal:6',
            'base_quantity' => 'decimal:6',
            'unit_cost' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function supplierReturn(): BelongsTo
    {
        return $this->belongsTo(SupplierReturn::class);
    }

    public function goodsReceiptItem(): BelongsTo
    {
        return $this->belongsTo(GoodsReceiptItem::class);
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
