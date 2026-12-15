<?php

namespace App\Interfaces;

use App\Models\Warehouse;
use Illuminate\Support\Collection;

interface PackagingDashboardManagementInterface
{
    /** @return array{packagings: int, full: int, empty: int, damaged: int, low_stock: int} */
    public function summary(?int $warehouseId): array;

    /** @return Collection<int, object> */
    public function warehouseSummaries(?int $warehouseId): Collection;

    /** @return Collection<int, object> */
    public function movementTrend(?int $warehouseId): Collection;

    /** @return Collection<int, object> */
    public function recentMovements(?int $warehouseId): Collection;

    public function activeWarehouseById(int $warehouseId): ?Warehouse;

    /** @return Collection<int, Warehouse> */
    public function activeWarehouses(): Collection;
}
