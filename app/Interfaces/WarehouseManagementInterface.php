<?php

namespace App\Interfaces;

use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface WarehouseManagementInterface
{
    public function paginateWarehouses(
        string $search,
        ?bool $isActive,
        bool $trashed,
        string $sortBy,
        string $sortDirection,
        int $perPage,
    ): LengthAwarePaginator;

    public function codeExists(string $code, ?int $ignoreWarehouseId = null): bool;

    public function warehouseById(int $id, bool $withTrashed = false): ?Warehouse;

    /** @return Collection<int, User> */
    public function assignedUsers(Warehouse $warehouse): Collection;

    /** @param array<string, mixed> $attributes */
    public function createWarehouse(array $attributes): Warehouse;

    /** @param array<string, mixed> $attributes */
    public function updateWarehouse(Warehouse $warehouse, array $attributes): Warehouse;

    public function deleteWarehouse(Warehouse $warehouse): void;

    public function restoreWarehouse(Warehouse $warehouse): Warehouse;

    /** @return Collection<int, User> */
    public function activeUsers(): Collection;

    /** @param list<int> $userIds
     * @return Collection<int, int>
     */
    public function activeUserIds(array $userIds): Collection;

    /** @return Collection<int, int> */
    public function activeAssignedUserIds(Warehouse $warehouse): Collection;

    /** @param list<int> $userIds */
    public function syncUsers(Warehouse $warehouse, array $userIds, int $assignedBy): void;

    public function userIsAssigned(Warehouse $warehouse, int $userId): bool;

    public function removeUser(Warehouse $warehouse, int $userId): void;
}
