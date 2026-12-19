<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Warehouse extends Model
{
    use HasEncryptedId, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'description',
        'address',
        'city',
        'phone',
        'email',
        'is_main',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_main' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'warehouse_users')
            ->using(WarehouseUser::class)
            ->withPivot(['is_default', 'is_active', 'assigned_by'])
            ->withTimestamps();
    }

    public function packagingStocks(): HasMany
    {
        return $this->hasMany(PackagingStock::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    public function deliveryNotes(): HasMany
    {
        return $this->hasMany(DeliveryNote::class);
    }

    public function supplierReturns(): HasMany
    {
        return $this->hasMany(SupplierReturn::class);
    }
}
