<?php

namespace App\Interfaces;

use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface PackagingStockManagementInterface
{
    /** @param array{search?: string, warehouse_id?: int} $filters */
    public function paginateStocks(array $filters, int $perPage): LengthAwarePaginator;

    public function activeWarehouseExists(int $warehouseId): bool;

    /** @return Collection<int, Warehouse> */
    public function activeWarehouses(): Collection;

    /** @return array{full: int, empty: int, damaged: int, low_stock: int} */
    public function stockSummary(?int $warehouseId): array;
}
