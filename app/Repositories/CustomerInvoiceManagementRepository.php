<?php

namespace App\Repositories;

use App\Enums\SalesOrderStatus;
use App\Interfaces\CustomerInvoiceManagementInterface;
use App\Models\Customer;
use App\Models\CustomerInvoice;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CustomerInvoiceManagementRepository implements CustomerInvoiceManagementInterface
{
    public function paginateInvoices(array $filters, int $perPage): LengthAwarePaginator
    {
        return CustomerInvoice::query()->with(['customer:id,code,name', 'salesOrder:id,reference', 'createdBy:id,name', 'validatedBy:id,name'])->withCount('items')
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('invoice_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('invoice_date', '<=', $date))
            ->when($filters['search'] ?? '', function (Builder $query, string $search): void {
                $query->where(fn (Builder $q): Builder => $q->where('reference', 'like', "%{$search}%")->orWhere('invoice_number', 'like', "%{$search}%")->orWhere('customer_name', 'like', "%{$search}%"));
            })
            ->orderByDesc('invoice_date')->orderByDesc('id')->paginate($perPage);
    }

    public function invoiceById(int $id): ?CustomerInvoice
    {
        return CustomerInvoice::query()->with(['customer', 'salesOrder', 'createdBy', 'validatedBy', 'items' => fn ($query) => $query->orderBy('id'), 'items.product', 'items.productUnit.unit'])->withCount('items')->find($id);
    }

    public function lockInvoiceById(int $id): ?CustomerInvoice
    {
        return CustomerInvoice::query()->lockForUpdate()->find($id);
    }

    public function activeCustomers(): Collection
    {
        return Customer::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'nif', 'stat', 'currency']);
    }

    public function validatedSalesOrders(): Collection
    {
        return SalesOrder::query()->where('status', SalesOrderStatus::Validated)->with('customer:id,code,name')->orderByDesc('order_date')->limit(100)->get(['id', 'reference', 'customer_id', 'currency', 'order_date']);
    }

    public function salesOrderItems(int $salesOrderId): Collection
    {
        return SalesOrderItem::query()->where('sales_order_id', $salesOrderId)->with(['product', 'productUnit.unit'])->orderBy('id')->get();
    }

    public function salesOrderProductItem(int $salesOrderId, int $itemId): ?SalesOrderItem
    {
        return SalesOrderItem::query()->where('sales_order_id', $salesOrderId)->with(['product', 'productUnit.unit'])->find($itemId);
    }

    public function salesOrderCustomerId(int $salesOrderId): ?int
    {
        $customerId = SalesOrder::query()->whereKey($salesOrderId)->where('status', SalesOrderStatus::Validated)->value('customer_id');

        return $customerId === null ? null : (int) $customerId;
    }

    public function searchProducts(string $search): Collection
    {
        return Product::query()->where('is_active', true)->where(fn (Builder $q): Builder => $q->where('name', 'like', "%{$search}%")->orWhere('reference', 'like', "%{$search}%"))->with(['productUnits' => fn ($q) => $q->where('is_active', true)->with(['unit', 'price'])])->limit(20)->get(['id', 'name', 'reference']);
    }

    public function customerExists(int $id): bool
    {
        return Customer::query()->where('is_active', true)->whereKey($id)->exists();
    }

    public function invoiceNumberExists(string $number, ?int $ignoreId = null): bool
    {
        return CustomerInvoice::query()->where('invoice_number', $number)->when($ignoreId, fn (Builder $q): Builder => $q->where('id', '!=', $ignoreId))->exists();
    }

    public function createInvoice(array $attributes, array $items): CustomerInvoice
    {
        return DB::transaction(function () use ($attributes, $items): CustomerInvoice {
            $invoice = CustomerInvoice::query()->create($attributes);
            $invoice->items()->createMany($items);

            return $this->invoiceById((int) $invoice->id) ?? throw (new ModelNotFoundException)->setModel(CustomerInvoice::class, $invoice->id);
        });
    }

    public function updateInvoice(CustomerInvoice $invoice, array $attributes, array $items): CustomerInvoice
    {
        foreach ($invoice->items as $item) {
            $item->delete();
        } $invoice->fill($attributes)->save();
        $invoice->items()->createMany($items);

        return $this->invoiceById((int) $invoice->id) ?? throw (new ModelNotFoundException)->setModel(CustomerInvoice::class, $invoice->id);
    }

    public function saveInvoice(CustomerInvoice $invoice): CustomerInvoice
    {
        $invoice->save();

        return $this->invoiceById((int) $invoice->id) ?? throw (new ModelNotFoundException)->setModel(CustomerInvoice::class, $invoice->id);
    }
}
