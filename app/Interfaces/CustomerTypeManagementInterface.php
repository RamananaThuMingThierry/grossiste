<?php

namespace App\Interfaces;

use App\Models\CustomerType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CustomerTypeManagementInterface
{
    /** @param array<string, bool|int|string> $filters */
    public function paginateCustomerTypes(array $filters, int $perPage): LengthAwarePaginator;

    public function customerTypeById(int $id, bool $withTrashed = false): ?CustomerType;

    public function codeExists(string $code, ?int $ignoreId = null): bool;

    public function hasCustomers(CustomerType $customerType): bool;

    /** @param array<string, bool|int|string|null> $attributes */
    public function createCustomerType(array $attributes): CustomerType;

    /** @param array<string, bool|int|string|null> $attributes */
    public function updateCustomerType(CustomerType $customerType, array $attributes): CustomerType;

    public function deleteCustomerType(CustomerType $customerType): void;

    public function restoreCustomerType(CustomerType $customerType): CustomerType;
}
