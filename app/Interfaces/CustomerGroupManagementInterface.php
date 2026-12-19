<?php

namespace App\Interfaces;

use App\Models\CustomerGroup;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CustomerGroupManagementInterface
{
    /** @param array<string, mixed> $filters */
    public function paginateCustomerGroups(array $filters, int $perPage): LengthAwarePaginator;

    public function customerGroupById(int $id, bool $withTrashed = false): ?CustomerGroup;

    public function codeExists(string $code, ?int $ignoreId = null): bool;

    public function hasCustomers(CustomerGroup $customerGroup): bool;

    /** @param array<string, mixed> $attributes */
    public function createCustomerGroup(array $attributes): CustomerGroup;

    /** @param array<string, mixed> $attributes */
    public function updateCustomerGroup(CustomerGroup $customerGroup, array $attributes): CustomerGroup;

    public function deleteCustomerGroup(CustomerGroup $customerGroup): void;

    public function restoreCustomerGroup(CustomerGroup $customerGroup): CustomerGroup;
}
