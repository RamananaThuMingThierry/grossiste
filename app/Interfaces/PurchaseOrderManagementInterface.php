<?php

namespace App\Interfaces;

use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface PurchaseOrderManagementInterface
{
    public function paginatePurchaseOrders(array $filters, int $perPage): LengthAwarePaginator;

    public function purchaseOrderById(int $id): ?PurchaseOrder;

    public function lockPurchaseOrderById(int $id): ?PurchaseOrder;

    public function activeSupplierById(int $id): ?Supplier;

    public function activeWarehouseById(int $id): ?Warehouse;

    public function activeSuppliers(): Collection;

    public function activeWarehouses(): Collection;

    public function searchProducts(string $search): Collection;

    public function activeProductById(int $id): ?Product;

    public function activeProductUnit(int $productId, int $productUnitId): ?ProductUnit;

    public function referenceExists(string $reference): bool;

    /** @param array<string, mixed> $attributes
     * @param  list<array<string, mixed>>  $items
     */
    public function createPurchaseOrder(array $attributes, array $items): PurchaseOrder;

    /** @param array<string, mixed> $attributes
     * @param  list<array<string, mixed>>  $items
     */
    public function updatePurchaseOrder(PurchaseOrder $purchaseOrder, array $attributes, array $items): PurchaseOrder;

    /** @param array<string, mixed> $attributes */
    public function updatePurchaseOrderStatus(PurchaseOrder $purchaseOrder, array $attributes): PurchaseOrder;

    public function hasReceiptsOrInvoices(PurchaseOrder $purchaseOrder): bool;
}
