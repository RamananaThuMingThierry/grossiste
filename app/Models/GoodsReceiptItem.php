<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GoodsReceiptItem extends Model
{
    use HasEncryptedId;

    protected $fillable = [
        'goods_receipt_id', 'purchase_order_item_id', 'product_id', 'product_unit_id', 'item_reference',
        'product_name', 'description', 'document_unit', 'conversion_factor', 'ordered_quantity',
        'document_quantity', 'observed_quantity', 'damaged_quantity', 'base_quantity',
        'damaged_base_quantity', 'unit_cost', 'observations',
    ];

    protected function casts(): array
    {
        return [
            'conversion_factor' => 'decimal:6',
            'ordered_quantity' => 'decimal:6',
            'document_quantity' => 'decimal:6',
            'observed_quantity' => 'decimal:6',
            'damaged_quantity' => 'decimal:6',
            'base_quantity' => 'decimal:6',
            'damaged_base_quantity' => 'decimal:6',
            'unit_cost' => 'decimal:2',
        ];
    }

    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class);
    }

    public function purchaseOrderItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class)->withTrashed();
    }

    public function supplierReturnItems(): HasMany
    {
        return $this->hasMany(SupplierReturnItem::class);
    }
}
