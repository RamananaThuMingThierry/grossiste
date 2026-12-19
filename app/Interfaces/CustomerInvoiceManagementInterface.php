<?php

namespace App\Interfaces;

use App\Models\CustomerInvoice;
use App\Models\SalesOrderItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface CustomerInvoiceManagementInterface
{
    public function paginateInvoices(array $filters, int $perPage): LengthAwarePaginator;

    public function invoiceById(int $id): ?CustomerInvoice;

    public function lockInvoiceById(int $id): ?CustomerInvoice;

    public function activeCustomers(): Collection;

    public function validatedSalesOrders(): Collection;

    public function salesOrderItems(int $salesOrderId): Collection;

    public function salesOrderProductItem(int $salesOrderId, int $itemId): ?SalesOrderItem;

    public function salesOrderCustomerId(int $salesOrderId): ?int;

    public function searchProducts(string $search): Collection;

    public function customerExists(int $id): bool;

    public function invoiceNumberExists(string $number, ?int $ignoreId = null): bool;

    public function createInvoice(array $attributes, array $items): CustomerInvoice;

    public function updateInvoice(CustomerInvoice $invoice, array $attributes, array $items): CustomerInvoice;

    public function saveInvoice(CustomerInvoice $invoice): CustomerInvoice;
}
