<?php

namespace App\Repositories;

use App\Interfaces\SalesOrderManagementInterface;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\SalesOrder;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SalesOrderManagementRepository implements SalesOrderManagementInterface
{
    public function paginateSalesOrders(array $filters, int $perPage): LengthAwarePaginator
    {
        return SalesOrder::query()
            ->with(['customer:id,code,name', 'warehouse:id,code,name', 'createdBy:id,name'])
            ->withCount('items')
            ->when(isset($filters['status']), fn (Builder $query): Builder => $query->where('status', $filters['status']))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhere('external_reference', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn (Builder $customerQuery): Builder => $customerQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('warehouse', fn (Builder $warehouseQuery): Builder => $warehouseQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function salesOrderById(int $id): ?SalesOrder
    {
        return SalesOrder::query()
            ->with(['customer:id,code,name,currency', 'warehouse:id,code,name', 'createdBy:id,name', 'validatedBy:id,name', 'cancelledBy:id,name', 'items' => fn ($query) => $query->orderBy('id'), 'items.product.productUnits.unit', 'items.product.productUnits.price', 'items.productUnit.unit'])
            ->withCount('items')
            ->find($id);
    }

    public function lockSalesOrderById(int $id): ?SalesOrder
    {
        return SalesOrder::query()->lockForUpdate()->find($id);
    }

    public function activeCustomerById(int $id): ?Customer
    {
        return Customer::query()->where('is_active', true)->find($id);
    }

    public function activeWarehouseById(int $id): ?Warehouse
    {
        return Warehouse::query()->where('is_active', true)->find($id);
    }

    public function activeCustomers(): Collection
    {
        return Customer::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'currency']);
    }

    public function activeWarehouses(): Collection
    {
        return Warehouse::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
    }

    public function searchActiveProducts(string $search): Collection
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

    public function activeProductById(int $id): ?Product
    {
        return Product::query()->where('is_active', true)->find($id);
    }

    public function activeProductUnit(int $productId, int $unitId): ?ProductUnit
    {
        return ProductUnit::query()
            ->where('product_id', $productId)
            ->where('is_active', true)
            ->with('unit')
            ->find($unitId);
    }

    public function referenceExists(string $reference): bool
    {
        return SalesOrder::query()->where('reference', $reference)->exists();
    }

    public function hasInvoices(SalesOrder $salesOrder): bool
    {
        return $salesOrder->invoices()->exists();
    }

    public function createSalesOrder(array $attributes, array $items): SalesOrder
    {
        return DB::transaction(function () use ($attributes, $items): SalesOrder {
            $salesOrder = SalesOrder::query()->create($attributes);
            $salesOrder->items()->createMany($items);

            return $this->salesOrderById((int) $salesOrder->id)
                ?? throw (new ModelNotFoundException)->setModel(SalesOrder::class, $salesOrder->id);
        });
    }

    public function updateSalesOrder(SalesOrder $salesOrder, array $attributes, array $items): SalesOrder
    {
        foreach ($salesOrder->items()->get() as $item) {
            $item->delete();
        }

        $salesOrder->fill($attributes)->save();
        $salesOrder->items()->createMany($items);

        return $this->salesOrderById((int) $salesOrder->id)
            ?? throw (new ModelNotFoundException)->setModel(SalesOrder::class, $salesOrder->id);
    }

    public function updateSalesOrderStatus(SalesOrder $salesOrder, array $attributes): SalesOrder
    {
        $salesOrder->fill($attributes)->save();

        return $this->salesOrderById((int) $salesOrder->id)
            ?? throw (new ModelNotFoundException)->setModel(SalesOrder::class, $salesOrder->id);
    }
}
