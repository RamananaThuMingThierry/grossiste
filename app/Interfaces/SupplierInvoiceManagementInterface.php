<?php

namespace App\Interfaces;

use App\Models\PurchaseOrderItem;
use App\Models\SupplierInvoice;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface SupplierInvoiceManagementInterface
{
    public function paginateInvoices(array $filters, int $perPage): LengthAwarePaginator;

    public function invoiceById(int $id): ?SupplierInvoice;

    public function lockInvoiceById(int $id): ?SupplierInvoice;

    public function activeSuppliers(): Collection;

    public function validatedPurchaseOrders(): Collection;

    public function productItemsForPurchaseOrder(int $purchaseOrderId): Collection;

    public function purchaseOrderProductItem(int $purchaseOrderId, int $itemId): ?PurchaseOrderItem;

    public function supplierExists(int $id): bool;

    public function purchaseOrderSupplierId(int $id): ?int;

    public function invoiceNumberExists(int $supplierId, string $invoiceNumber, ?int $ignoreId = null): bool;

    public function createInvoice(array $attributes, array $items): SupplierInvoice;

    public function updateInvoice(SupplierInvoice $invoice, array $attributes, array $items): SupplierInvoice;

    public function saveInvoice(SupplierInvoice $invoice): SupplierInvoice;
}
