<?php

namespace App\Interfaces;

use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface StockReportManagementInterface
{
    /** @param array<string, int|string> $filters */
    public function paginateStockRows(array $filters, int $perPage): LengthAwarePaginator;

    /** @param array<string, int|string> $filters @return array<string, int|float> */
    public function stockSummary(array $filters): array;

    /** @param array<string, int|string> $filters @return Collection<int, object> */
    public function movementTimeline(array $filters): Collection;

    /** @param array<string, int|string> $filters @return Collection<int, object> */
    public function warehouseSummary(array $filters): Collection;

    /** @param array<string, int|string> $filters @return Collection<int, object> */
    public function topProducts(array $filters, int $limit): Collection;

    /** @param array<string, int|string> $filters @return array<string, int|float> */
    public function inventorySummary(array $filters): array;

    /** @return Collection<int, Warehouse> */
    public function activeWarehouses(): Collection;
}
