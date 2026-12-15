<?php

namespace App\Interfaces;

use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface PackagingAlertManagementInterface
{
    /** @param array<string, int|string> $filters */
    public function paginateAlerts(array $filters, int $perPage): LengthAwarePaginator;

    /** @param array<string, int|string> $filters
     * @return array{total: int, critical: int, warning: int, info: int}
     */
    public function alertSummary(array $filters): array;

    public function activeWarehouseById(int $warehouseId): ?Warehouse;

    /** @return Collection<int, Warehouse> */
    public function activeWarehouses(): Collection;
}
