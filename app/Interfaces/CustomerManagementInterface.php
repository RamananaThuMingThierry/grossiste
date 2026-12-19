<?php

namespace App\Interfaces;

use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\CustomerType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CustomerManagementInterface
{
    /** @param array<string, mixed> $filters */
    public function paginateCustomers(array $filters, int $perPage): LengthAwarePaginator;

    public function customerById(int $id, bool $withTrashed = false): ?Customer;

    public function customerTypeById(int $id): ?CustomerType;

    public function customerGroupById(int $id): ?CustomerGroup;

    public function codeExists(string $code, ?int $ignoreId = null): bool;

    /** @return array{types: list<array{encrypted_id: string, code: string, name: string}>, groups: list<array{encrypted_id: string, code: string, name: string}>} */
    public function options(): array;

    /** @param array<string, mixed> $attributes */
    public function createCustomer(array $attributes): Customer;

    /** @param array<string, mixed> $attributes */
    public function updateCustomer(Customer $customer, array $attributes): Customer;

    public function deleteCustomer(Customer $customer): void;

    public function restoreCustomer(Customer $customer): Customer;
}
