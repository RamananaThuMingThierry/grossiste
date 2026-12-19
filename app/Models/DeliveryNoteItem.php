<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryNoteItem extends Model
{
    use HasEncryptedId;

    protected $fillable = [
        'delivery_note_id', 'sales_order_item_id', 'line_type', 'product_id', 'product_unit_id', 'item_reference',
        'product_name', 'description', 'document_unit', 'conversion_factor', 'document_quantity', 'base_quantity', 'observations',
    ];

    protected function casts(): array
    {
        return [
            'conversion_factor' => 'decimal:6',
            'document_quantity' => 'decimal:6',
            'base_quantity' => 'decimal:6',
        ];
    }

    public function deliveryNote(): BelongsTo
    {
        return $this->belongsTo(DeliveryNote::class);
    }

    public function salesOrderItem(): BelongsTo
    {
        return $this->belongsTo(SalesOrderItem::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class)->withTrashed();
    }

    public function customerReturnItems(): HasMany
    {
        return $this->hasMany(CustomerReturnItem::class);
    }
}
