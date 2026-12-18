<?php

namespace App\Repositories;

use App\Enums\PurchaseOrderLineType;
use App\Enums\PurchaseOrderStatus;
use App\Interfaces\SupplierInvoiceManagementInterface;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SupplierInvoiceManagementRepository implements SupplierInvoiceManagementInterface
{
    public function paginateInvoices(array $filters, int $perPage): LengthAwarePaginator
    {
        return SupplierInvoice::query()
            ->with(['supplier:id,code,name', 'purchaseOrder:id,reference', 'createdBy:id,name', 'validatedBy:id,name'])
            ->withCount('items')
            ->when(isset($filters['status']), fn (Builder $query): Builder => $query->where('status', $filters['status']))
            ->when($filters['supplier_id'] ?? null, fn (Builder $query, int $supplierId): Builder => $query->where('supplier_id', $supplierId))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhere('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn (Builder $supplier): Builder => $supplier->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('purchaseOrder', fn (Builder $order): Builder => $order->where('reference', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function invoiceById(int $id): ?SupplierInvoice
    {
        return SupplierInvoice::query()
            ->with([
                'supplier:id,code,name',
                'purchaseOrder:id,reference',
                'createdBy:id,name',
                'validatedBy:id,name',
                'items' => fn ($query) => $query->orderBy('id'),
                'items.product',
                'items.purchaseOrderItem',
            ])
            ->withCount('items')
            ->find($id);
    }

    public function lockInvoiceById(int $id): ?SupplierInvoice
    {
        return SupplierInvoice::query()->lockForUpdate()->find($id);
    }

    public function activeSuppliers(): Collection
    {
        return Supplier::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'currency']);
    }

    public function validatedPurchaseOrders(): Collection
    {
        return PurchaseOrder::query()
            ->where('status', PurchaseOrderStatus::VALIDATED)
            ->with('supplier:id,code,name')
            ->orderByDesc('order_date')
            ->limit(100)
            ->get(['id', 'reference', 'supplier_id', 'currency', 'order_date']);
    }

    public function productItemsForPurchaseOrder(int $purchaseOrderId): Collection
    {
        return PurchaseOrderItem::query()
            ->where('purchase_order_id', $purchaseOrderId)
            ->where('line_type', PurchaseOrderLineType::PRODUCT)
            ->with(['product', 'productUnit.unit'])
            ->orderBy('id')
            ->get();
    }

    public function purchaseOrderProductItem(int $purchaseOrderId, int $itemId): ?PurchaseOrderItem
    {
        return PurchaseOrderItem::query()
            ->where('purchase_order_id', $purchaseOrderId)
            ->where('line_type', PurchaseOrderLineType::PRODUCT)
            ->with(['product', 'productUnit.unit'])
            ->find($itemId);
    }

    public function supplierExists(int $id): bool
    {
        return Supplier::query()->where('is_active', true)->whereKey($id)->exists();
    }

    public function purchaseOrderSupplierId(int $id): ?int
    {
        $supplierId = PurchaseOrder::query()
            ->whereKey($id)
            ->where('status', PurchaseOrderStatus::VALIDATED)
            ->value('supplier_id');

        return $supplierId === null ? null : (int) $supplierId;
    }

    public function invoiceNumberExists(int $supplierId, string $invoiceNumber, ?int $ignoreId = null): bool
    {
        return SupplierInvoice::query()
            ->where('supplier_id', $supplierId)
            ->where('invoice_number', $invoiceNumber)
            ->when($ignoreId !== null, fn (Builder $query): Builder => $query->where('id', '!=', $ignoreId))
            ->exists();
    }

    public function createInvoice(array $attributes, array $items): SupplierInvoice
    {
        return DB::transaction(function () use ($attributes, $items): SupplierInvoice {
            $invoice = SupplierInvoice::query()->create($attributes);
            $invoice->items()->createMany($items);

            return $this->invoiceById((int) $invoice->id)
                ?? throw (new ModelNotFoundException)->setModel(SupplierInvoice::class, $invoice->id);
        });
    }

    public function updateInvoice(SupplierInvoice $invoice, array $attributes, array $items): SupplierInvoice
    {
        foreach ($invoice->items()->get() as $item) {
            $item->delete();
        }

        $invoice->fill($attributes)->save();
        $invoice->items()->createMany($items);

        return $this->invoiceById((int) $invoice->id)
            ?? throw (new ModelNotFoundException)->setModel(SupplierInvoice::class, $invoice->id);
    }

    public function saveInvoice(SupplierInvoice $invoice): SupplierInvoice
    {
        $invoice->save();

        return $this->invoiceById((int) $invoice->id)
            ?? throw (new ModelNotFoundException)->setModel(SupplierInvoice::class, $invoice->id);
    }
}
