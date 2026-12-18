<?php

namespace App\Interfaces;

use App\Models\Supplier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface SupplierManagementInterface
{
    /** @param array<string, mixed> $filters */
    public function paginateSuppliers(array $filters, int $perPage): LengthAwarePaginator;

    public function supplierById(int $id, bool $withTrashed = false): ?Supplier;

    public function supplierDetailsById(int $id): ?Supplier;

    public function codeExists(string $code, ?int $ignoreId = null): bool;

    /** @param array<string, mixed> $attributes */
    public function createSupplier(array $attributes): Supplier;

    /** @param array<string, mixed> $attributes */
    public function updateSupplier(Supplier $supplier, array $attributes): Supplier;

    /** @param array<string, mixed> $attributes */
    public function syncPrimaryContact(Supplier $supplier, array $attributes): void;

    /** @param array<string, mixed> $attributes */
    public function syncPrimaryAddress(Supplier $supplier, array $attributes): void;

    public function deleteSupplier(Supplier $supplier): void;

    public function restoreSupplier(Supplier $supplier): Supplier;
}
