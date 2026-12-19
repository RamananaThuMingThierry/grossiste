<?php

namespace App\Models;

use App\Enums\CustomerInvoiceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerInvoice extends Model
{
    use HasEncryptedId;

    protected $fillable = ['reference', 'invoice_number', 'customer_id', 'sales_order_id', 'invoice_date', 'due_date', 'customer_name', 'customer_nif', 'customer_stat', 'billing_address', 'currency', 'subtotal', 'discount_amount', 'tax_amount', 'shipping_amount', 'total_amount', 'status', 'attachment', 'notes', 'created_by', 'validated_by', 'validated_at'];

    protected function casts(): array
    {
        return ['invoice_date' => 'date', 'due_date' => 'date', 'subtotal' => 'decimal:2', 'discount_amount' => 'decimal:2', 'tax_amount' => 'decimal:2', 'shipping_amount' => 'decimal:2', 'total_amount' => 'decimal:2', 'status' => CustomerInvoiceStatus::class, 'validated_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function validatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by')->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(CustomerInvoiceItem::class);
    }

    public function paymentAllocations(): HasMany
    {
        return $this->hasMany(CustomerPaymentAllocation::class);
    }

    public function creditNotes(): HasMany
    {
        return $this->hasMany(CustomerCreditNote::class);
    }
}
