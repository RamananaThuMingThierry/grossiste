<?php

namespace App\Interfaces;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\SalesOrder;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface SalesOrderManagementInterface
{
    /** @param array<string, mixed> $filters */
    public function paginateSalesOrders(array $filters, int $perPage): LengthAwarePaginator;

    public function salesOrderById(int $id): ?SalesOrder;

    public function lockSalesOrderById(int $id): ?SalesOrder;

    public function activeCustomerById(int $id): ?Customer;

    public function activeWarehouseById(int $id): ?Warehouse;

    public function activeCustomers(): Collection;

    public function activeWarehouses(): Collection;

    public function searchActiveProducts(string $search): Collection;

    public function activeProductById(int $id): ?Product;

    public function activeProductUnit(int $productId, int $unitId): ?ProductUnit;

    public function referenceExists(string $reference): bool;

    public function hasInvoices(SalesOrder $salesOrder): bool;

    /** @param array<string, mixed> $attributes
     * @param  list<array<string, mixed>>  $items
     */
    public function createSalesOrder(array $attributes, array $items): SalesOrder;

    /** @param array<string, mixed> $attributes
     * @param  list<array<string, mixed>>  $items
     */
    public function updateSalesOrder(SalesOrder $salesOrder, array $attributes, array $items): SalesOrder;

    /** @param array<string, mixed> $attributes */
    public function updateSalesOrderStatus(SalesOrder $salesOrder, array $attributes): SalesOrder;
}
