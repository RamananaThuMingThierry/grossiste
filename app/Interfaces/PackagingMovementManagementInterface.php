<?php

namespace App\Interfaces;

use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface PackagingMovementManagementInterface
{
    /** @param array<string, int|string> $filters */
    public function paginateMovements(array $filters, int $perPage): LengthAwarePaginator;

    public function activeWarehouseExists(int $warehouseId): bool;

    /** @return Collection<int, Warehouse> */
    public function activeWarehouses(): Collection;
}
