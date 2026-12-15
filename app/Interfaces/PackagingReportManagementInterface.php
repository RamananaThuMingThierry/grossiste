<?php

namespace App\Interfaces;

use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

interface PackagingReportManagementInterface
{
    /** @param array<string, int|string> $filters */
    public function paginateRows(array $filters, int $perPage): LengthAwarePaginator;

    /** @param array<string, int|string> $filters
     * @return array{packagings: int, current_stock: int, inbound: int, losses: int, damaged: int, corrections: int}
     */
    public function summary(array $filters): array;

    /** @param array<string, int|string> $filters
     * @return LazyCollection<int, object>
     */
    public function exportRows(array $filters): LazyCollection;

    public function activeWarehouseById(int $warehouseId): ?Warehouse;

    /** @return Collection<int, Warehouse> */
    public function activeWarehouses(): Collection;
}
