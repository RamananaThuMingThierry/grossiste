<?php

namespace App\Repositories;

use App\Interfaces\PurchaseOrderManagementInterface;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PurchaseOrderManagementRepository implements PurchaseOrderManagementInterface
{
    public function paginatePurchaseOrders(array $filters, int $perPage): LengthAwarePaginator
    {
        return PurchaseOrder::query()
            ->with(['supplier:id,code,name', 'warehouse:id,code,name', 'createdBy:id,name'])
            ->withCount('items')
            ->when(isset($filters['status']), fn (Builder $query): Builder => $query->where('status', $filters['status']))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhere('external_reference', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn (Builder $supplierQuery): Builder => $supplierQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('warehouse', fn (Builder $warehouseQuery): Builder => $warehouseQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function purchaseOrderById(int $id): ?PurchaseOrder
    {
        return PurchaseOrder::query()
            ->with([
                'supplier:id,code,name,currency',
                'warehouse:id,code,name',
                'createdBy:id,name',
                'validatedBy:id,name',
                'items' => fn ($query) => $query->orderBy('id'),
                'items.product',
                'items.productUnit',
            ])
            ->withCount(['items', 'goodsReceipts', 'supplierInvoices'])
            ->find($id);
    }

    public function lockPurchaseOrderById(int $id): ?PurchaseOrder
    {
        return PurchaseOrder::query()->lockForUpdate()->find($id);
    }

    public function activeSupplierById(int $id): ?Supplier
    {
        return Supplier::query()->where('is_active', true)->find($id);
    }

    public function activeWarehouseById(int $id): ?Warehouse
    {
        return Warehouse::query()->where('is_active', true)->find($id);
    }

    public function activeSuppliers(): Collection
    {
        return Supplier::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'currency']);
    }

    public function activeWarehouses(): Collection
    {
        return Warehouse::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
    }

    public function searchProducts(string $search): Collection
    {
        return Product::query()
            ->where('is_active', true)
            ->where(function (Builder $query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%");
            })
            ->with([
                'productUnits' => fn ($query) => $query->where('is_active', true)->orderByDesc('is_default')->orderBy('sort_order'),
                'productUnits.unit',
                'productUnits.price',
            ])
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'code', 'name', 'reference']);
    }

    public function activeProductUnit(int $productId, int $productUnitId): ?ProductUnit
    {
        return ProductUnit::query()
            ->where('product_id', $productId)
            ->where('is_active', true)
            ->with('unit')
            ->find($productUnitId);
    }

    public function activeProductById(int $id): ?Product
    {
        return Product::query()->where('is_active', true)->find($id);
    }

    public function referenceExists(string $reference): bool
    {
        return PurchaseOrder::query()->where('reference', $reference)->exists();
    }

    public function createPurchaseOrder(array $attributes, array $items): PurchaseOrder
    {
        return DB::transaction(function () use ($attributes, $items): PurchaseOrder {
            $purchaseOrder = PurchaseOrder::query()->create($attributes);
            $purchaseOrder->items()->createMany($items);

            return $this->purchaseOrderById((int) $purchaseOrder->id)
                ?? throw (new ModelNotFoundException)->setModel(PurchaseOrder::class, $purchaseOrder->id);
        });
    }

    public function updatePurchaseOrder(PurchaseOrder $purchaseOrder, array $attributes, array $items): PurchaseOrder
    {
        foreach ($purchaseOrder->items()->get() as $item) {
            $item->delete();
        }

        $purchaseOrder->fill($attributes)->save();
        $purchaseOrder->items()->createMany($items);

        return $this->purchaseOrderById((int) $purchaseOrder->id)
            ?? throw (new ModelNotFoundException)->setModel(PurchaseOrder::class, $purchaseOrder->id);
    }

    public function updatePurchaseOrderStatus(PurchaseOrder $purchaseOrder, array $attributes): PurchaseOrder
    {
        $purchaseOrder->fill($attributes)->save();

        return $this->purchaseOrderById((int) $purchaseOrder->id)
            ?? throw (new ModelNotFoundException)->setModel(PurchaseOrder::class, $purchaseOrder->id);
    }

    public function hasReceiptsOrInvoices(PurchaseOrder $purchaseOrder): bool
    {
        return $purchaseOrder->goodsReceipts()->exists() || $purchaseOrder->supplierInvoices()->exists();
    }
}
