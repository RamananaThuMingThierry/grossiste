<?php

namespace App\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

interface SupplierReportManagementInterface
{
    /** @param array<string, int|string> $filters
     * @return array<string, array<string, int|float|string>>
     */
    public function summary(array $filters): array;

    /** @param array<string, int|string> $filters
     * @return Collection<int, array<string, int|float|string>>
     */
    public function monthlyTotals(array $filters): Collection;

    /** @param array<string, int|string> $filters */
    public function paginateSupplierRows(array $filters, int $perPage): LengthAwarePaginator;

    /** @param array<string, int|string> $filters
     * @return LazyCollection<int, object>
     */
    public function exportSupplierRows(array $filters): LazyCollection;

    /** @return Collection<int, object> */
    public function activeSuppliers(): Collection;

    public function activeSupplierExists(int $supplierId): bool;
}
